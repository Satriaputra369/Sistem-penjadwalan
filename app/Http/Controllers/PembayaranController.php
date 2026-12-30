<?php

namespace App\Http\Controllers;

use App\Exports\PaymentTermsExport;
use App\Exports\PaymentWorkbookExport;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\TerminPembayaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query();
        $hasProgramId = array_key_exists('program_id', $query);
        $requestedProgramId = $request->query('program_id');
        $requestedProgramId = is_string($requestedProgramId)
            && ctype_digit($requestedProgramId)
            && (int) $requestedProgramId > 0
            ? (int) $requestedProgramId
            : null;
        $showProgramList = ! $hasProgramId;
        $program = $requestedProgramId
            ? Program::with(['mitra', 'pembayaran.termin', 'petugas'])->find($requestedProgramId)
            : null;
        $programNotFound = $hasProgramId && ! $program;

        if ($programNotFound) {
            $latestProgramId = Program::query()->orderByDesc('tanggal_mulai')->orderByDesc('id')->value('id');
            $program = $latestProgramId
                ? Program::with(['mitra', 'pembayaran.termin', 'petugas'])->find($latestProgramId)
                : null;
        }

        $filters = $this->normalizedFilters($request);
        $programPage = $showProgramList ? $this->programListQuery($filters)->paginate(15)->withQueryString() : null;

        return view('pembayaran.index', [
            'programs' => $programPage,
            'mitras' => Mitra::query()->orderBy('nama')->get(['id', 'nama']),
            'filters' => [
                'q' => $filters['q'],
                'mitra_id' => $filters['mitra_id'] ? (string) $filters['mitra_id'] : '',
                'status' => $filters['status'],
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
            ],
            'paymentStatusLabels' => [
                'belum_ada_termin' => 'Belum ada termin',
                'belum_lunas' => 'Belum lunas',
                'lunas' => 'Lunas',
                'ada_tunggakan' => 'Ada tunggakan',
            ],
            'showProgramList' => $showProgramList,
            'hasAnyPrograms' => $showProgramList ? Program::query()->exists() : false,
            'program' => $program,
            'programNotFound' => $programNotFound,
            'pembayaran' => $program?->pembayaran,
            'termin' => old('termin', ($program?->pembayaran?->termin ?? collect())->map(fn ($term): array => [
                'nama' => $term->nama,
                'id' => $term->id,
                'jatuh_tempo' => $term->jatuh_tempo?->format('Y-m-d'),
                'tanggal_dibayar' => $term->tanggal_dibayar?->format('Y-m-d'),
                'nominal' => (float) $term->nominal > 0 ? $term->nominal : '',
                'status' => $term->status,
            ])->all()),
            'petugas' => $program?->petugas ?? collect(),
            'skema' => [1 => 'DP di awal, pelunasan setelah kegiatan', 2 => 'Lunas di awal', 3 => 'Lunas di akhir'],
        ]);
    }

    private function validDateQuery(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return null;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $value : null;
    }

    /**
     * @return array{q: string, mitra_id: ?int, status: string, dari: ?string, sampai: ?string}
     */
    private function normalizedFilters(Request $request): array
    {
        $search = $request->query('q');
        $partnerId = $request->query('mitra_id');
        $status = $request->query('status');

        return [
            'q' => is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            'mitra_id' => is_string($partnerId) && ctype_digit($partnerId) && (int) $partnerId > 0 ? (int) $partnerId : null,
            'status' => is_string($status) && in_array($status, ['belum_ada_termin', 'belum_lunas', 'lunas', 'ada_tunggakan'], true) ? $status : '',
            'dari' => $this->validDateQuery($request->query('dari')),
            'sampai' => $this->validDateQuery($request->query('sampai')),
        ];
    }

    /**
     * @param  array{q: string, mitra_id: ?int, status: string, dari: ?string, sampai: ?string}  $filters
     */
    private function programListQuery(array $filters): Builder
    {
        $paymentTotals = DB::table('pembayarans')
            ->leftJoin('termin_pembayarans', 'termin_pembayarans.pembayaran_id', '=', 'pembayarans.id')
            ->select('pembayarans.program_id')
            ->selectRaw('MAX(pembayarans.nilai_kontrak) as contract_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN termin_pembayarans.status = ? THEN termin_pembayarans.nominal ELSE 0 END), 0) as received_total', ['lunas'])
            ->selectRaw('COUNT(termin_pembayarans.id) as term_count')
            ->selectRaw('COALESCE(MAX(CASE WHEN termin_pembayarans.status = ? AND termin_pembayarans.jatuh_tempo < ? THEN 1 ELSE 0 END), 0) as has_overdue', ['belum', today()->toDateString()])
            ->groupBy('pembayarans.program_id');

        return Program::query()
            ->leftJoinSub($paymentTotals, 'payment_summary', function ($join): void {
                $join->on('payment_summary.program_id', '=', 'programs.id');
            })
            ->with('mitra')
            ->select('programs.*', 'payment_summary.contract_total', 'payment_summary.received_total', 'payment_summary.term_count', 'payment_summary.has_overdue')
            ->selectRaw("CASE
                WHEN COALESCE(payment_summary.term_count, 0) = 0 THEN 'belum_ada_termin'
                WHEN payment_summary.has_overdue = 1 THEN 'ada_tunggakan'
                WHEN payment_summary.received_total >= payment_summary.contract_total THEN 'lunas'
                ELSE 'belum_lunas'
            END as payment_status")
            ->selectRaw('CASE WHEN COALESCE(payment_summary.contract_total, 0) > COALESCE(payment_summary.received_total, 0) THEN payment_summary.contract_total - payment_summary.received_total ELSE 0 END as remaining_total')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $search = $filters['q'];
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('programs.nama', 'like', '%'.$search.'%')
                        ->orWhereHas('mitra', fn ($mitraQuery) => $mitraQuery->where('nama', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['mitra_id'] !== null, fn ($query) => $query->where('programs.mitra_id', $filters['mitra_id']))
            ->when($filters['dari'] !== null, fn ($query) => $query->whereDate('programs.tanggal_selesai', '>=', $filters['dari']))
            ->when($filters['sampai'] !== null, fn ($query) => $query->whereDate('programs.tanggal_mulai', '<=', $filters['sampai']))
            ->when($filters['status'] !== '', function ($query) use ($filters): void {
                match ($filters['status']) {
                    'belum_ada_termin' => $query->whereRaw('COALESCE(payment_summary.term_count, 0) = 0'),
                    'ada_tunggakan' => $query->whereRaw('COALESCE(payment_summary.term_count, 0) > 0 AND payment_summary.has_overdue = 1'),
                    'lunas' => $query->whereRaw('COALESCE(payment_summary.term_count, 0) > 0 AND payment_summary.has_overdue = 0 AND payment_summary.received_total >= payment_summary.contract_total'),
                    default => $query->whereRaw('COALESCE(payment_summary.term_count, 0) > 0 AND payment_summary.has_overdue = 0 AND payment_summary.received_total < payment_summary.contract_total'),
                };
            })
            ->orderByDesc('programs.tanggal_mulai')
            ->orderByDesc('programs.id');
    }

    public function exportProgram(Request $request, Program $program): BinaryFileResponse
    {
        $query = $this->programListQuery($this->emptyFilters())->where('programs.id', $program->id);

        return $this->downloadTerms($request, $query, 'program_'.$program->nama);
    }

    public function exportPartner(Request $request, Mitra $mitra): BinaryFileResponse
    {
        $query = $this->programListQuery($this->emptyFilters())->where('programs.mitra_id', $mitra->id);

        return $this->downloadTerms($request, $query, 'mitra_'.$mitra->nama);
    }

    public function exportFiltered(Request $request): BinaryFileResponse
    {
        return $this->downloadTerms($request, $this->programListQuery($this->normalizedFilters($request)), 'hasil_filter');
    }

    public function invoice(TerminPembayaran $termin): View
    {
        $termin->loadMissing('pembayaran.program.mitra');
        $program = $termin->pembayaran?->program;

        abort_unless($program instanceof Program, 404);

        return view('pembayaran.invoice', [
            'termin' => $termin,
            'program' => $program,
            'mitra' => $program->mitra,
            'invoiceNumber' => sprintf(
                'INV-%s-%06d',
                $termin->created_at?->format('Y') ?? now()->format('Y'),
                $termin->id,
            ),
        ]);
    }

    public function uploadProof(Request $request, TerminPembayaran $termin): RedirectResponse
    {
        $data = $request->validate([
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'bukti_transfer.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau PDF.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);
        $file = $data['bukti_transfer'];
        abort_unless($file instanceof UploadedFile, 422);

        $termin->loadMissing('pembayaran');
        $programId = $termin->pembayaran?->program_id;
        abort_unless($programId, 404);

        $path = $file->store('payment-proofs/'.$termin->id, 'local');
        if (! is_string($path)) {
            throw new RuntimeException('Bukti transfer gagal disimpan.');
        }

        $oldPath = $termin->bukti_transfer_path;
        $termin->bukti_transfer_path = $path;
        $termin->bukti_transfer_name = $this->uploadedProofName($file);
        $termin->saveOrFail();

        if ($oldPath && $oldPath !== $path) {
            $this->deletePaymentProof($oldPath, $termin->id);
        }

        return redirect()->route('pembayaran.index', ['program_id' => $programId])
            ->with('info', 'Bukti transfer berhasil diunggah.');
    }

    public function downloadProof(TerminPembayaran $termin): StreamedResponse
    {
        $path = $this->paymentProofPath($termin);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $path,
            'bukti-transfer-termin-'.$termin->id.($extension !== '' ? '.'.$extension : ''),
        );
    }

    public function viewProof(TerminPembayaran $termin): StreamedResponse
    {
        $path = $this->paymentProofPath($termin);

        return $this->streamProof($path, 'bukti-transfer-termin-'.$termin->id);
    }

    public function deleteProof(TerminPembayaran $termin): RedirectResponse
    {
        $programId = DB::transaction(function () use ($termin): int {
            $lockedTerm = TerminPembayaran::query()
                ->with('pembayaran')
                ->whereKey($termin->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $programId = $lockedTerm->pembayaran?->program_id;
            abort_unless($programId, 404);

            $path = $lockedTerm->bukti_transfer_path;
            abort_unless(
                is_string($path) && str_starts_with($path, 'payment-proofs/'.$lockedTerm->id.'/'),
                404,
            );

            $disk = Storage::disk('local');
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('Bukti transfer termin tidak dapat dihapus.');
            }

            $lockedTerm->bukti_transfer_path = null;
            $lockedTerm->bukti_transfer_name = null;
            $lockedTerm->saveOrFail();

            return (int) $programId;
        });

        return redirect()->route('pembayaran.index', ['program_id' => $programId])
            ->with('info', 'Bukti transfer berhasil dihapus.');
    }

    public function uploadHonorProof(Request $request, Program $program, Petugas $petugas): RedirectResponse
    {
        $data = $request->validate([
            'bukti_honor' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'bukti_honor.required' => 'Pilih file bukti honor terlebih dahulu.',
            'bukti_honor.mimes' => 'Format bukti honor harus JPG, JPEG, PNG, atau PDF.',
            'bukti_honor.max' => 'Ukuran bukti honor maksimal 5 MB.',
        ]);
        $file = $data['bukti_honor'];
        abort_unless($file instanceof UploadedFile, 422);

        $assignment = DB::table('program_petugas')
            ->where('program_id', $program->id)
            ->where('petugas_id', $petugas->id)
            ->first();
        abort_unless($assignment, 404);

        $directory = 'payment-proofs/honor/'.$program->id.'/'.$petugas->id;
        $path = $file->store($directory, 'local');
        if (! is_string($path)) {
            throw new RuntimeException('Bukti transfer honor gagal disimpan.');
        }

        try {
            $updated = DB::table('program_petugas')
                ->where('program_id', $program->id)
                ->where('petugas_id', $petugas->id)
                ->update([
                    'honor_bukti_transfer_path' => $path,
                    'honor_bukti_transfer_name' => $this->uploadedProofName($file),
                    'updated_at' => now(),
                ]);
        } catch (QueryException $exception) {
            $this->deleteHonorProof($path, $program->id, $petugas->id);
            throw $exception;
        }

        if ($updated !== 1) {
            $this->deleteHonorProof($path, $program->id, $petugas->id);
            abort(404);
        }

        $oldPath = $assignment->honor_bukti_transfer_path;
        if (is_string($oldPath) && $oldPath !== $path) {
            $this->deleteHonorProof($oldPath, $program->id, $petugas->id);
        }

        return redirect()->route('pembayaran.index', ['program_id' => $program->id])
            ->with('info', 'Bukti transfer honor berhasil diunggah.');
    }

    public function viewHonorProof(Program $program, Petugas $petugas): StreamedResponse
    {
        $path = $this->honorProofPath($program, $petugas);

        return $this->streamProof($path, 'bukti-transfer-honor-'.$program->id.'-'.$petugas->id);
    }

    public function destroyHonorProof(Program $program, Petugas $petugas): RedirectResponse
    {
        DB::transaction(function () use ($program, $petugas): void {
            $assignment = DB::table('program_petugas')
                ->where('program_id', $program->id)
                ->where('petugas_id', $petugas->id)
                ->lockForUpdate()
                ->first();
            abort_unless($assignment, 404);

            $path = $assignment->honor_bukti_transfer_path;
            $expectedDirectory = 'payment-proofs/honor/'.$program->id.'/'.$petugas->id.'/';
            abort_unless(is_string($path) && str_starts_with($path, $expectedDirectory), 404);

            $disk = Storage::disk('local');
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('Bukti honor tidak dapat dihapus.');
            }

            $updated = DB::table('program_petugas')
                ->where('program_id', $program->id)
                ->where('petugas_id', $petugas->id)
                ->where('honor_bukti_transfer_path', $path)
                ->update([
                    'honor_bukti_transfer_path' => null,
                    'honor_bukti_transfer_name' => null,
                    'updated_at' => now(),
                ]);
            abort_unless($updated === 1, 404);
        });

        return redirect()->route('pembayaran.index', ['program_id' => $program->id])
            ->with('info', 'Bukti honor berhasil dihapus.');
    }

    public function downloadHonorProof(Program $program, Petugas $petugas): StreamedResponse
    {
        $path = $this->honorProofPath($program, $petugas);

        return Storage::disk('local')->download(
            $path,
            'bukti-transfer-honor-'.$program->id.'-'.$petugas->id.$this->proofExtension($path),
        );
    }

    private function paymentProofPath(TerminPembayaran $termin): string
    {
        $path = $termin->bukti_transfer_path;
        $expectedDirectory = 'payment-proofs/'.$termin->id.'/';
        abort_unless(
            is_string($path)
                && str_starts_with($path, $expectedDirectory)
                && Storage::disk('local')->exists($path),
            404,
        );

        return $path;
    }

    private function honorProofPath(Program $program, Petugas $petugas): string
    {
        $path = DB::table('program_petugas')
            ->where('program_id', $program->id)
            ->where('petugas_id', $petugas->id)
            ->value('honor_bukti_transfer_path');
        $expectedDirectory = 'payment-proofs/honor/'.$program->id.'/'.$petugas->id.'/';
        abort_unless(
            is_string($path)
                && str_starts_with($path, $expectedDirectory)
                && Storage::disk('local')->exists($path),
            404,
        );

        return $path;
    }

    private function streamProof(string $path, string $fileName): StreamedResponse
    {
        $disk = Storage::disk('local');
        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException('Bukti transfer tidak dapat dibaca.');
        }

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$fileName.$this->proofExtension($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function uploadedProofName(UploadedFile $file): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $file->getClientOriginalName()) ?? '';
        $name = trim($name);

        return mb_substr($name !== '' ? $name : 'bukti-transfer.'.$file->guessExtension(), 0, 255);
    }

    private function proofExtension(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'pdf'], true) ? '.'.$extension : '';
    }

    private function deletePaymentProof(string $path, int $terminId): void
    {
        if (! str_starts_with($path, 'payment-proofs/'.$terminId.'/')) {
            Log::warning('Stored payment proof has an unexpected path.', ['termin_id' => $terminId]);

            return;
        }

        if (! Storage::disk('local')->delete($path)) {
            Log::warning('Stored payment proof could not be deleted.', ['termin_id' => $terminId]);
        }
    }

    private function deleteHonorProof(string $path, int $programId, int $petugasId): void
    {
        $expectedDirectory = 'payment-proofs/honor/'.$programId.'/'.$petugasId.'/';
        if (! str_starts_with($path, $expectedDirectory)) {
            Log::warning('Stored honor proof has an unexpected path.', [
                'program_id' => $programId,
                'petugas_id' => $petugasId,
            ]);

            return;
        }

        if (! Storage::disk('local')->delete($path)) {
            Log::warning('Stored honor proof could not be deleted.', [
                'program_id' => $programId,
                'petugas_id' => $petugasId,
            ]);
        }
    }

    /**
     * @return array{q: string, mitra_id: null, status: string, dari: null, sampai: null}
     */
    private function emptyFilters(): array
    {
        return ['q' => '', 'mitra_id' => null, 'status' => '', 'dari' => null, 'sampai' => null];
    }

    private function downloadTerms(Request $request, Builder $programQuery, string $scope): BinaryFileResponse
    {
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';
        $filename = 'termin_'.Str::slug($scope).'_'.today()->toDateString().'.'.$format;

        $export = $format === 'csv'
            ? new PaymentTermsExport($programQuery, true)
            : new PaymentWorkbookExport($programQuery);

        return Excel::download($export, $filename);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'skema' => ['required', 'integer', 'in:1,2,3'],
            'pembayaran_version' => ['nullable', 'integer', 'min:0'],
            'termin_present' => ['sometimes', 'accepted'],
            'nilai_kontrak' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'nominal_dp' => ['nullable', 'required_if:skema,1', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'termin' => ['nullable', 'array'],
            'termin.*' => ['array:id,nama,jatuh_tempo,tanggal_dibayar,nominal,status'],
            'termin.*.id' => ['nullable', 'integer', 'exists:termin_pembayarans,id'],
            'termin.*.nama' => ['nullable', 'string', 'max:50'],
            'termin.*.jatuh_tempo' => ['nullable', 'date'],
            'termin.*.tanggal_dibayar' => ['nullable', 'date'],
            'termin.*.nominal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'termin.*.status' => ['nullable', 'in:belum,lunas'],
            'honor' => ['nullable', 'array'],
            'honor.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'status_honor' => ['nullable', 'array'],
            'status_honor.*' => ['nullable', 'in:belum,terbayar'],
            'honor_tanggal_dibayar' => ['nullable', 'array'],
            'honor_tanggal_dibayar.*' => ['nullable', 'date'],
        ]);

        foreach ($data['termin'] ?? [] as $index => $term) {
            $hasDetails = filled($term['jatuh_tempo'] ?? null)
                || filled($term['tanggal_dibayar'] ?? null)
                || filled($term['nominal'] ?? null)
                || ($term['status'] ?? 'belum') === 'lunas';

            if (($hasDetails || filled($term['id'] ?? null)) && blank($term['nama'] ?? null)) {
                throw ValidationException::withMessages([
                    "termin.{$index}.nama" => 'Isi nama termin jika baris ini memiliki nominal, tanggal, atau status lunas.',
                ]);
            }

            if (($term['status'] ?? 'belum') === 'lunas' && blank($term['tanggal_dibayar'] ?? null)) {
                throw ValidationException::withMessages([
                    "termin.{$index}.tanggal_dibayar" => 'Tanggal pembayaran wajib diisi untuk termin yang lunas.',
                ]);
            }
        }

        if ((float) ($data['nominal_dp'] ?? 0) > (float) $data['nilai_kontrak']) {
            throw ValidationException::withMessages([
                'nominal_dp' => 'Nominal DP tidak boleh melebihi nilai kontrak.',
            ]);
        }

        foreach ($data['status_honor'] ?? [] as $petugasId => $status) {
            if ($status === 'terbayar' && blank($data['honor_tanggal_dibayar'][$petugasId] ?? null)) {
                throw ValidationException::withMessages([
                    "honor_tanggal_dibayar.{$petugasId}" => 'Tanggal pembayaran wajib diisi untuk honor yang sudah terbayar.',
                ]);
            }
        }

        $concurrentConflict = false;
        $proofFilesToDelete = [];
        DB::transaction(function () use ($data, &$concurrentConflict, &$proofFilesToDelete): void {
            $program = Program::query()->whereKey($data['program_id'])->lockForUpdate()->firstOrFail();
            $pembayaran = Pembayaran::query()->where('program_id', $data['program_id'])->lockForUpdate()->first();
            $expectedVersion = $data['pembayaran_version'] ?? null;

            if ($pembayaran && ($expectedVersion === null || (int) $expectedVersion !== $pembayaran->version)) {
                $concurrentConflict = true;

                return;
            }

            if (! $pembayaran && $expectedVersion !== null && (int) $expectedVersion !== 0) {
                $concurrentConflict = true;

                return;
            }

            $nominalDp = $data['nominal_dp'] ?? $pembayaran?->nominal_dp ?? 0;
            if ($pembayaran) {
                $pembayaran->update([
                    'skema' => $data['skema'],
                    'nilai_kontrak' => $data['nilai_kontrak'],
                    'nominal_dp' => $nominalDp,
                    'version' => $pembayaran->version + 1,
                ]);
            } else {
                $pembayaran = Pembayaran::create([
                    'program_id' => $data['program_id'],
                    'skema' => $data['skema'],
                    'nilai_kontrak' => $data['nilai_kontrak'],
                    'nominal_dp' => $nominalDp,
                    'version' => 1,
                ]);
            }

            $terms = $pembayaran->termin()->lockForUpdate()->get()->keyBy('id');
            foreach ($data['termin'] ?? [] as $termData) {
                $termId = (int) ($termData['id'] ?? 0);
                $term = $termId ? $terms->get($termId) : null;

                if ($termId && ! $term) {
                    throw ValidationException::withMessages([
                        'termin' => 'Salah satu termin tidak lagi terkait dengan pembayaran ini. Muat ulang halaman lalu coba lagi.',
                    ]);
                }

                if (blank($termData['nama'] ?? null)) {
                    continue;
                }

                $termStatus = $termData['status'] ?? 'belum';
                $paidDate = $termStatus === 'lunas' ? ($termData['tanggal_dibayar'] ?? null) : null;

                $attributes = [
                    'nama' => $termData['nama'],
                    'jatuh_tempo' => $termData['jatuh_tempo'] ?? null,
                    'tanggal_dibayar' => $paidDate,
                    'nominal' => $termData['nominal'] ?? 0,
                    'status' => $termStatus,
                ];

                if ($term) {
                    $term->update($attributes);
                } else {
                    $pembayaran->termin()->create($attributes);
                }
            }

            if (isset($data['termin_present'])) {
                $submittedIds = collect($data['termin'] ?? [])->pluck('id')->filter()->map(fn ($id): int => (int) $id)->all();
                $removedTerms = $terms->reject(fn (TerminPembayaran $term): bool => in_array((int) $term->id, $submittedIds, true));
                $proofFilesToDelete = $removedTerms
                    ->filter(fn (TerminPembayaran $term): bool => filled($term->bukti_transfer_path))
                    ->map(fn (TerminPembayaran $term): array => [
                        'termin_id' => $term->id,
                        'path' => $term->bukti_transfer_path,
                    ])
                    ->values()
                    ->all();

                if ($submittedIds === []) {
                    $pembayaran->termin()->whereIn('id', $terms->modelKeys())->delete();
                } else {
                    $pembayaran->termin()->whereIn('id', $terms->modelKeys())->whereNotIn('id', $submittedIds)->delete();
                }
            }

            $programPetugas = $program->petugas()->lockForUpdate()->get()->keyBy('id');
            foreach ($data['honor'] ?? [] as $petugasId => $honor) {
                $assignment = $programPetugas->get((int) $petugasId);
                if (! $assignment) {
                    continue;
                }

                $statusHonor = $data['status_honor'][$petugasId] ?? 'belum';
                $tanggalDibayar = $statusHonor === 'terbayar'
                    ? ($data['honor_tanggal_dibayar'][$petugasId] ?? null)
                    : null;

                $existingPaidDate = $assignment->pivot->honor_tanggal_dibayar;
                $hasPaidHonorHistory = $assignment->pivot->status_honor === 'terbayar' || $existingPaidDate !== null;
                if ($hasPaidHonorHistory) {
                    $existingPaidDate = $existingPaidDate ? Carbon::parse($existingPaidDate)->toDateString() : null;
                    $submittedPaidDate = $data['honor_tanggal_dibayar'][$petugasId] ?? null;

                    if ($statusHonor !== 'terbayar'
                        || (float) ($honor ?? 0) !== (float) $assignment->pivot->honor
                        || $submittedPaidDate !== $existingPaidDate) {
                        throw ValidationException::withMessages([
                            "honor.{$petugasId}" => 'Honor yang sudah dibayar tidak dapat dihapus atau diubah agar riwayat pembayaran tetap utuh.',
                        ]);
                    }
                }

                $program->petugas()->updateExistingPivot($petugasId, [
                    'honor' => $honor ?? 0,
                    'status_honor' => $statusHonor,
                    'honor_tanggal_dibayar' => $tanggalDibayar,
                ]);
            }
        });

        if ($concurrentConflict) {
            return redirect()->route('pembayaran.index', ['program_id' => $data['program_id']])
                ->with('info', 'Data pembayaran sudah diubah oleh pengguna lain. Periksa data terbaru sebelum menyimpan kembali.');
        }

        foreach ($proofFilesToDelete as $proofFile) {
            $this->deletePaymentProof($proofFile['path'], $proofFile['termin_id']);
        }

        return redirect()->route('pembayaran.index', ['program_id' => $data['program_id']])->with('info', 'Pembayaran, termin, dan honor berhasil disimpan.');
    }

    public function destroy(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $programId = $pembayaran->program_id;
        $data = $request->validate([
            'pembayaran_version' => ['required', 'integer', 'min:0'],
        ]);
        $concurrentConflict = false;
        $proofFiles = [];

        DB::transaction(function () use ($pembayaran, $data, &$concurrentConflict, &$proofFiles): void {
            $lockedPayment = Pembayaran::query()->whereKey($pembayaran->getKey())->lockForUpdate()->firstOrFail();
            if ((int) $data['pembayaran_version'] !== $lockedPayment->version) {
                $concurrentConflict = true;

                return;
            }

            $proofFiles = $lockedPayment->termin()
                ->whereNotNull('bukti_transfer_path')
                ->get(['id', 'bukti_transfer_path'])
                ->map(fn (TerminPembayaran $term): array => [
                    'termin_id' => $term->id,
                    'path' => $term->bukti_transfer_path,
                ])
                ->all();
            $lockedPayment->delete();
        });

        foreach ($proofFiles as $proofFile) {
            $this->deletePaymentProof($proofFile['path'], $proofFile['termin_id']);
        }

        if ($concurrentConflict) {
            return redirect()->route('pembayaran.index', ['program_id' => $programId])
                ->with('info', 'Data pembayaran sudah diubah oleh pengguna lain. Periksa data terbaru sebelum menyimpan kembali.');
        }

        return redirect()->route('pembayaran.index', ['program_id' => $programId])->with('info', 'Data pembayaran berhasil dihapus.');
    }
}
