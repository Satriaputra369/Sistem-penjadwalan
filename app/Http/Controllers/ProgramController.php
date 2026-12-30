<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\Program;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $detailId = $request->integer('detail');
        if ($detailId === 0 && $request->query('buka') === 'detail') {
            $detailId = $request->integer('program');
        }
        $view = in_array($request->query('view'), ['kalender', 'status', 'board'], true) ? $request->query('view') : 'kalender';
        $skala = in_array($request->query('skala'), ['minggu', 'bulan'], true) ? $request->query('skala') : 'bulan';
        $bulanQuery = (string) $request->query('bulan', '');
        if ($bulanQuery === '' && $request->query('buka') === 'detail' && $detailId > 0) {
            $tanggalProgram = Program::query()->whereKey($detailId)->value('tanggal_mulai');
            $bulanQuery = $tanggalProgram ? Carbon::parse($tanggalProgram)->format('Y-m') : '';
        }
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanQuery) && (int) substr($bulanQuery, 0, 4) > 0
            ? $bulanQuery
            : now()->format('Y-m');
        $awal = Carbon::parse($bulan.'-01')->locale('id');
        $tanggalQuery = (string) $request->query('tanggal', '');
        $fokusTanggal = $this->isValidDateString($tanggalQuery)
            ? Carbon::parse($tanggalQuery)->locale('id')
            : ($skala === 'bulan' && ! $awal->isCurrentMonth() ? $awal->copy() : now()->locale('id'));
        $awalMinggu = $fokusTanggal->copy()->startOfWeek(Carbon::MONDAY);
        $akhirMinggu = $awalMinggu->copy()->addDays(6);
        $query = Program::with(['mitra', 'petugas', 'pembayaran.termin'])->orderBy('tanggal_mulai');
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        if ($search !== '') {
            $query->where('nama', 'like', '%'.$search.'%');
        }
        if ($request->filled('mitra')) {
            $query->where('mitra_id', $request->integer('mitra'));
        }
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->query('jenis'));
        }
        if ($request->filled('petugas')) {
            $query->whereHas('petugas', fn ($q) => $q->whereKey($request->integer('petugas')));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['direncanakan', 'berjalan', 'menunggu_sertifikat', 'selesai'], true)) {
            $status = $request->query('status');
            $query->when($status === 'berjalan', fn ($statusQuery) => $statusQuery->where(function ($statusQuery): void {
                $statusQuery->where('status', 'berjalan')
                    ->orWhere(fn ($plannedQuery) => $plannedQuery->where('status', 'direncanakan')->whereDate('tanggal_mulai', '<=', today()));
            }))->when($status === 'direncanakan', fn ($statusQuery) => $statusQuery->where('status', 'direncanakan')->whereDate('tanggal_mulai', '>', today()))
                ->when(! in_array($status, ['berjalan', 'direncanakan'], true), fn ($statusQuery) => $statusQuery->where('status', $status));
        }
        $all = Program::with(['mitra', 'petugas', 'pembayaran.termin'])->get()->keyBy('id');
        $sorotQuery = $request->query('sorot', '');
        $sorotIds = collect(is_string($sorotQuery) ? explode(',', $sorotQuery) : [])
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->unique()
            ->filter(fn (int $id): bool => $all->has($id))
            ->take(3)
            ->values()
            ->all();
        $daftarSorot = $all->sortBy('nama')->map(fn (Program $program): array => [
            'id' => $program->id,
            'nama' => $program->nama,
        ])->values();
        $sorotPrograms = collect($sorotIds)
            ->map(fn (int $id): Program => $all[$id])
            ->sortBy('nama')
            ->map(fn (Program $program): array => ['id' => $program->id, 'nama' => $program->nama])
            ->values();
        $programs = $query->get()->map(fn ($program) => $this->present($program))->all();
        $calendarStart = $skala === 'minggu' ? $awalMinggu : $awal->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $skala === 'minggu' ? $akhirMinggu : $awal->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $coloredPrograms = collect($programs)->filter(fn (array $program): bool => $program['warna'] !== null
            && $program['mulai'] <= $calendarEnd->toDateString()
            && $program['selesai'] >= $calendarStart->toDateString())->sortBy('nama')->values();
        $tanggalMulaiAwal = $this->calendarDraftDate($request, 'tanggal_mulai');
        $tanggalSelesaiAwal = $this->calendarDraftDate($request, 'tanggal_selesai');

        return view('program.index', [
            'view' => $view, 'programs' => $programs, 'search' => $search,
            'coloredPrograms' => $coloredPrograms,
            'sorotIds' => $sorotIds, 'daftarSorot' => $daftarSorot, 'sorotPrograms' => $sorotPrograms,
            'activeFilterCount' => collect([$search, $request->query('mitra'), $request->query('petugas'), $request->query('jenis'), $request->query('status')])->filter(fn ($value): bool => filled($value))->count(),
            'minggu' => $view === 'kalender' ? $this->calendar($programs, $skala === 'minggu' ? $awalMinggu : $awal, $skala === 'minggu') : [],
            'skala' => $skala, 'fokusTanggal' => $fokusTanggal->toDateString(),
            'periodeLabel' => $skala === 'minggu'
                ? $awalMinggu->format('j').'-'.$akhirMinggu->translatedFormat('j M Y')
                : $awal->translatedFormat('F Y'),
            'periodeSebelumnya' => $skala === 'minggu'
                ? $awalMinggu->copy()->subWeek()->toDateString()
                : $awal->copy()->subMonth()->format('Y-m'),
            'periodeBerikutnya' => $skala === 'minggu'
                ? $awalMinggu->copy()->addWeek()->toDateString()
                : $awal->copy()->addMonth()->format('Y-m'),
            'bulanPrev' => $awal->copy()->subMonth()->format('Y-m'),
            'bulanNext' => $awal->copy()->addMonth()->format('Y-m'),
            'detail' => $detailId && $all->has($detailId) ? $this->present($all[$detailId]) : null,
            'editing' => $request->integer('edit') && $all->has($request->integer('edit')) ? $this->present($all[$request->integer('edit')]) : null,
            'tambah' => $request->boolean('tambah'), 'tanggalMulaiAwal' => $tanggalMulaiAwal,
            'tanggalSelesaiAwal' => $tanggalSelesaiAwal, 'daftarMitra' => Mitra::orderBy('nama')->get(),
            'daftarPetugas' => Petugas::orderBy('nama')->get(),
            'daftarStatus' => ['direncanakan' => 'Direncanakan', 'berjalan' => 'Berjalan', 'menunggu_sertifikat' => 'Menunggu sertifikat', 'selesai' => 'Selesai'],
            'daftarSkema' => [1 => 'DP lalu pelunasan', 2 => 'Lunas di awal', 3 => 'Lunas di akhir'],
        ]);
    }

    public function updateHighlightColor(Request $request, Program $program): RedirectResponse
    {
        $data = $request->validate([
            'highlight_color' => ['present', 'nullable', 'integer', 'between:0,15'],
        ]);
        $program->update($data);

        return back()->with('info', 'Warna program berhasil diperbarui.');
    }

    public function store(Request $request, WhatsAppNotificationService $whatsAppNotifications): RedirectResponse
    {
        $data = $this->validated($request, includeBiaya: true);
        $data['status'] ??= 'direncanakan';
        $biaya = [
            'skema' => (int) $data['skema'], 'nilai_kontrak' => $data['nilai_kontrak'],
            'nominal_dp' => $data['nominal_dp'] ?? 0,
        ];
        unset($data['skema'], $data['nilai_kontrak'], $data['nominal_dp']);

        $program = DB::transaction(function () use ($data, $biaya): Program {
            $ids = array_values(array_unique(array_map('intval', array_filter($data['petugas_ids'] ?? []))));
            sort($ids);
            $honor = $data['honor'] ?? [];
            unset($data['petugas_ids'], $data['honor']);

            if ($ids) {
                $lockedStaff = Petugas::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                $this->ensurePetugasRoles($lockedStaff, $data['jenis']);
                $this->ensureNoScheduleConflict($data, $ids);
            }

            $program = Program::create($data);
            $assignments = collect($ids)->mapWithKeys(fn ($petugasId): array => [
                $petugasId => ['honor' => $honor[$petugasId] ?? 0, 'status_honor' => 'belum'],
            ])->all();
            $program->petugas()->sync($assignments);
            $pembayaran = $program->pembayaran()->create($biaya);

            $nilaiKontrakCents = (int) round((float) $biaya['nilai_kontrak'] * 100);
            $nominalDpCents = (int) round((float) $biaya['nominal_dp'] * 100);
            $tanggalMulai = $program->tanggal_mulai->toDateString();
            $tanggalSelesai = $program->tanggal_selesai->toDateString();

            if ($biaya['skema'] === 1) {
                $pembayaran->termin()->createMany([
                    [
                        'nama' => 'DP',
                        'jatuh_tempo' => $tanggalMulai,
                        'tanggal_dibayar' => $tanggalMulai,
                        'nominal' => $nominalDpCents / 100,
                        'status' => 'lunas',
                    ],
                    [
                        'nama' => 'Pelunasan',
                        'jatuh_tempo' => $tanggalSelesai,
                        'nominal' => ($nilaiKontrakCents - $nominalDpCents) / 100,
                        'status' => 'belum',
                    ],
                ]);
            } elseif ($biaya['skema'] === 2) {
                $pembayaran->termin()->create([
                    'nama' => 'Pelunasan',
                    'jatuh_tempo' => $tanggalMulai,
                    'tanggal_dibayar' => $tanggalMulai,
                    'nominal' => $nilaiKontrakCents / 100,
                    'status' => 'lunas',
                ]);
            } else {
                $pembayaran->termin()->create([
                    'nama' => 'Pelunasan',
                    'jatuh_tempo' => $tanggalSelesai,
                    'nominal' => $nilaiKontrakCents / 100,
                    'status' => 'belum',
                ]);
            }

            return $program;
        });

        $program->load(['mitra', 'petugas']);
        $whatsAppNotifications->notifyProgramCreated($program);

        return redirect()->route('program.index', $this->calendarReturnParams($request))->with('info', 'Program berhasil disimpan.');
    }

    public function update(Request $request, Program $program, WhatsAppNotificationService $whatsAppNotifications): RedirectResponse
    {
        $data = $this->validated($request);
        $program->loadMissing('mitra');
        $previousProgram = clone $program;
        $previousPetugas = $program->petugas()->get();
        $honorProofsToDelete = [];
        DB::transaction(function () use ($data, $program, &$honorProofsToDelete): void {
            $ids = array_values(array_unique(array_map('intval', array_filter($data['petugas_ids'] ?? []))));
            sort($ids);
            $currentIds = $program->petugas()->pluck('petugas.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $currentAssignments = DB::table('program_petugas')
                ->where('program_id', $program->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('petugas_id');
            $removedIds = array_values(array_diff($currentIds, $ids));

            if ($removedIds) {
                $removedAssignments = $currentAssignments->whereIn('petugas_id', $removedIds);

                if ($removedAssignments->contains(fn ($assignment): bool => (float) $assignment->honor > 0
                    || $assignment->status_honor === 'terbayar'
                    || $assignment->honor_tanggal_dibayar !== null)) {
                    throw ValidationException::withMessages([
                        'petugas_ids' => 'Petugas yang masih memiliki catatan honor tidak dapat dilepas. Kosongkan honor yang belum dibayar atau pertahankan penugasan agar riwayat keuangan tetap tersimpan.',
                    ]);
                }

                $honorProofsToDelete = $removedAssignments
                    ->filter(fn ($assignment): bool => filled($assignment->honor_bukti_transfer_path))
                    ->map(fn ($assignment): array => [
                        'petugas_id' => (int) $assignment->petugas_id,
                        'path' => $assignment->honor_bukti_transfer_path,
                    ])
                    ->values()
                    ->all();
            }

            $honor = $data['honor'] ?? [];
            foreach ($ids as $petugasId) {
                $assignment = $currentAssignments->get($petugasId);
                if (! $assignment || ! array_key_exists($petugasId, $honor)) {
                    continue;
                }

                $hasPaidHonorHistory = $assignment->status_honor === 'terbayar'
                    || $assignment->honor_tanggal_dibayar !== null;
                if ($hasPaidHonorHistory && (float) ($honor[$petugasId] ?? 0) !== (float) $assignment->honor) {
                    throw ValidationException::withMessages([
                        "honor.{$petugasId}" => 'Honor yang sudah dibayar tidak dapat diubah agar riwayat pembayaran tetap utuh.',
                    ]);
                }
            }

            $scheduleChanged = $program->tanggal_mulai->toDateString() !== $data['tanggal_mulai']
                || $program->tanggal_selesai->toDateString() !== $data['tanggal_selesai']
                || $program->jam !== $data['jam']
                || $program->jenis !== $data['jenis']
                || array_values(array_unique($currentIds)) !== $ids;

            if ($ids && $scheduleChanged) {
                $lockedStaff = Petugas::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                $this->ensurePetugasRoles($lockedStaff, $data['jenis']);
                $this->ensureNoScheduleConflict($data, $ids, $program);
            }

            unset($data['petugas_ids'], $data['honor']);
            $program->update($data);
            $program->petugas()->sync($ids);

            foreach ($ids as $petugasId) {
                if (! array_key_exists($petugasId, $honor)) {
                    continue;
                }

                $assignment = $currentAssignments->get($petugasId);
                $hasPaidHonorHistory = $assignment && ($assignment->status_honor === 'terbayar'
                    || $assignment->honor_tanggal_dibayar !== null);
                if (! $hasPaidHonorHistory) {
                    $program->petugas()->updateExistingPivot($petugasId, [
                        'honor' => $honor[$petugasId] ?? 0,
                    ]);
                }
            }
        });

        foreach ($honorProofsToDelete as $proof) {
            $this->deleteHonorProof($proof['path'], $program->id, $proof['petugas_id']);
        }

        $program->refresh()->load(['mitra', 'petugas']);
        $whatsAppNotifications->notifyProgramUpdated($program, $previousProgram, $previousPetugas);

        return redirect()->route('program.index', $this->calendarReturnParams($request))->with('info', 'Program berhasil diperbarui.');
    }

    public function scheduleConflicts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['nullable', 'date_format:H:i', 'required_with:jam_selesai'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'required_with:jam_mulai'],
            'petugas_ids' => ['required', 'array', 'list', 'min:1'],
            'petugas_ids.*' => ['required', 'integer', 'distinct', 'exists:petugas,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
        ]);

        if (isset($data['jam_mulai'], $data['jam_selesai']) && $data['jam_selesai'] <= $data['jam_mulai']) {
            throw ValidationException::withMessages(['jam_selesai' => 'Jam selesai harus setelah jam mulai.']);
        }

        $data['jam'] = isset($data['jam_mulai'], $data['jam_selesai'])
            ? $data['jam_mulai'].'–'.$data['jam_selesai']
            : null;
        $petugasIds = array_map('intval', $data['petugas_ids']);
        $program = isset($data['program_id']) ? Program::find($data['program_id']) : null;
        $conflicts = $this->findScheduleConflicts($data, $petugasIds, $program);

        return response()->json([
            'conflicts' => $conflicts->map(fn (Program $conflict): array => [
                'nama' => $conflict->nama,
                'mitra' => $conflict->mitra?->nama ?? 'Mitra',
                'mulai' => $conflict->tanggal_mulai->locale('id')->translatedFormat('j M Y'),
                'selesai' => $conflict->tanggal_selesai->locale('id')->translatedFormat('j M Y'),
                'jam' => $conflict->jam ?? 'Jam belum ditentukan',
                'petugas' => $conflict->petugas->whereIn('id', $petugasIds)->pluck('nama')->values(),
            ])->values(),
        ]);
    }

    public function destroy(Program $program, WhatsAppNotificationService $whatsAppNotifications): RedirectResponse
    {
        $program->load(['mitra', 'petugas']);
        $blockReason = null;
        $honorProofsToDelete = [];
        try {
            $blockReason = DB::transaction(function () use ($program, &$honorProofsToDelete): ?string {
                $lockedProgram = Program::query()->whereKey($program->id)->lockForUpdate()->firstOrFail();
                $pembayaran = $lockedProgram->pembayaran()->lockForUpdate()->first();

                if ($pembayaran?->termin()->where('status', 'lunas')->exists()) {
                    return 'paid_termin';
                }

                $hasPaidHonorHistory = DB::table('program_petugas')
                    ->where('program_id', $lockedProgram->id)
                    ->where(function ($query): void {
                        $query->where('status_honor', 'terbayar')
                            ->orWhereNotNull('honor_tanggal_dibayar');
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($hasPaidHonorHistory) {
                    return 'paid_honor';
                }

                $honorProofsToDelete = DB::table('program_petugas')
                    ->where('program_id', $lockedProgram->id)
                    ->whereNotNull('honor_bukti_transfer_path')
                    ->get(['petugas_id', 'honor_bukti_transfer_path'])
                    ->map(fn ($assignment): array => [
                        'petugas_id' => (int) $assignment->petugas_id,
                        'path' => $assignment->honor_bukti_transfer_path,
                    ])
                    ->all();

                $pembayaran?->delete();
                $lockedProgram->petugas()->detach();
                $lockedProgram->deleteOrFail();

                return null;
            });
        } catch (QueryException) {
            return back()->with('info', 'Program masih terhubung dengan data lain dan belum dapat dihapus.');
        }

        if ($blockReason === 'paid_termin') {
            return back()->with('info', 'Program belum dapat dihapus karena memiliki termin yang sudah lunas.');
        }

        if ($blockReason === 'paid_honor') {
            return back()->with('info', 'Program belum dapat dihapus karena memiliki honor yang sudah dibayar.');
        }

        foreach ($honorProofsToDelete as $proof) {
            $this->deleteHonorProof($proof['path'], $program->id, $proof['petugas_id']);
        }

        $whatsAppNotifications->notifyProgramDeleted($program);

        return redirect()->route('program.index')->with('info', 'Program berhasil dihapus.');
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

    private function validated(Request $request, bool $includeBiaya = false): array
    {
        $rules = [
            'mitra_id' => ['required', 'exists:mitras,id'], 'jenis' => ['required', 'in:pelatihan,ujk'],
            'nama' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['nullable', 'date_format:H:i', 'required_with:jam_selesai'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'required_with:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:200'],
            'patokan' => ['nullable', 'string', 'max:200'],
            'google_place_id' => config('services.google_maps.provider') === 'google'
                ? ['nullable', 'string', 'max:255']
                : ['prohibited'],
            'latitude' => ['nullable', 'required_without:google_place_id', 'numeric', 'decimal:0,7', 'between:-90,90'],
            'longitude' => ['nullable', 'required_without:google_place_id', 'numeric', 'decimal:0,7', 'between:-180,180'],
            'status' => $includeBiaya
                ? ['nullable', 'in:direncanakan,berjalan,menunggu_sertifikat,selesai']
                : ['required', 'in:direncanakan,berjalan,menunggu_sertifikat,selesai'],
            'sertifikat_tanggal' => ['nullable', 'date', 'after_or_equal:tanggal_selesai'], 'petugas_ids' => ['nullable', 'array', 'list'],
            'petugas_ids.*' => ['nullable', 'integer', 'distinct', 'exists:petugas,id'],
            'honor' => ['nullable', 'array'], 'honor.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ];
        if ($includeBiaya) {
            $rules += [
                'skema' => ['required', 'integer', 'in:1,2,3'],
                'nilai_kontrak' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
                'nominal_dp' => ['nullable', 'required_if:skema,1', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            ];
        }
        foreach (['jam_mulai', 'jam_selesai'] as $timeField) {
            if (preg_match('/^(\d{1,2})[.,:](\d{2})$/', (string) $request->input($timeField), $timeParts)) {
                $request->merge([$timeField => sprintf('%02d:%02d', $timeParts[1], $timeParts[2])]);
            }
        }

        $data = $request->validate($rules, [
            'lokasi.required' => 'Alamat lokasi wajib diisi.',
            'lokasi.max' => 'Alamat lokasi maksimal 200 karakter.',
            'latitude.required' => 'Pilih lokasi di peta dulu.',
            'latitude.required_without' => 'Pilih lokasi di peta dulu.',
            'latitude.numeric' => 'Pilih lokasi di peta dulu.',
            'latitude.decimal' => 'Pilih lokasi di peta dulu.',
            'latitude.between' => 'Pilih lokasi di peta dulu.',
            'longitude.required' => 'Pilih lokasi di peta dulu.',
            'longitude.required_without' => 'Pilih lokasi di peta dulu.',
            'longitude.numeric' => 'Pilih lokasi di peta dulu.',
            'longitude.decimal' => 'Pilih lokasi di peta dulu.',
            'longitude.between' => 'Pilih lokasi di peta dulu.',
        ]);

        if (filled($data['google_place_id'] ?? null)) {
            $data['latitude'] = null;
            $data['longitude'] = null;
        }

        if ($includeBiaya && (float) ($data['nominal_dp'] ?? 0) > (float) $data['nilai_kontrak']) {
            throw ValidationException::withMessages([
                'nominal_dp' => 'Nominal DP tidak boleh melebihi nilai kontrak.',
            ]);
        }

        if (isset($data['jam_mulai'], $data['jam_selesai']) && strcmp($data['jam_selesai'], $data['jam_mulai']) <= 0) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Jam selesai harus setelah jam mulai.',
            ]);
        }

        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = Carbon::parse($data['tanggal_selesai']);
        $data['tanggal_mulai'] = $mulai->toDateString();
        $data['tanggal_selesai'] = $selesai->toDateString();
        $data['jam'] = ($data['jam_mulai'] ?? null) && ($data['jam_selesai'] ?? null)
            ? $data['jam_mulai'].'–'.$data['jam_selesai']
            : null;
        unset($data['jam_mulai'], $data['jam_selesai']);

        return $data;
    }

    /**
     * @param  Collection<int, Petugas>  $petugas
     */
    private function ensurePetugasRoles(Collection $petugas, string $jenis): void
    {
        $requiredRole = $jenis === 'ujk' ? 'asesor' : 'instruktur';
        $invalid = $petugas->filter(fn (Petugas $staff): bool => ! in_array($requiredRole, $staff->peranList(), true));

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'petugas_ids' => 'Pilih petugas dengan peran '.($requiredRole === 'asesor' ? 'asesor' : 'instruktur').' untuk jenis program ini.',
            ]);
        }
    }

    private function calendarReturnParams(Request $request): array
    {
        return array_filter([
            'view' => $request->input('return_view'), 'skala' => $request->input('return_skala'),
            'bulan' => $request->input('return_bulan'), 'tanggal' => $request->input('return_tanggal'),
            'sorot' => $request->input('return_sorot'),
            'mitra' => $request->input('return_mitra'), 'jenis' => $request->input('return_jenis'),
            'status' => $request->input('return_status'), 'petugas' => $request->input('return_petugas'), 'q' => $request->input('return_q'),
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $petugasIds
     */
    private function ensureNoScheduleConflict(array $data, array $petugasIds, ?Program $program = null): void
    {
        $conflicts = $this->findScheduleConflicts($data, $petugasIds, $program);

        if ($conflicts->isNotEmpty()) {
            $programDetails = $conflicts->map(function (Program $conflict): string {
                return '“'.$conflict->nama.'” ('.$conflict->tanggal_mulai->format('d/m/Y').'–'.$conflict->tanggal_selesai->format('d/m/Y').', '.($conflict->jam ?? 'jam belum ditentukan').')';
            })->join(', ');
            throw ValidationException::withMessages([
                'petugas_ids' => 'Petugas yang dipilih bertabrakan dengan jadwal '.$programDetails.'. Ubah tanggal atau jam penugasan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $petugasIds
     * @return Collection<int, Program>
     */
    private function findScheduleConflicts(array $data, array $petugasIds, ?Program $program = null): Collection
    {
        $conflictingPrograms = Program::query()
            ->with(['mitra', 'petugas'])
            ->where('tanggal_mulai', '<=', $data['tanggal_selesai'])
            ->where('tanggal_selesai', '>=', $data['tanggal_mulai'])
            ->when($program, fn ($query) => $query->where('programs.id', '!=', $program->id))
            ->whereHas('petugas', fn ($query) => $query->whereIn('petugas.id', $petugasIds))
            ->get();
        $newTime = $this->timeRange($data['jam'] ?? null);
        $conflicts = $conflictingPrograms->filter(function (Program $otherProgram) use ($newTime, $petugasIds): bool {
            $otherTime = $this->timeRange($otherProgram->jam);

            if ($newTime === null || $otherTime === null) {
                return true;
            }

            if ($newTime[0] >= $otherTime[1] || $otherTime[0] >= $newTime[1]) {
                return false;
            }

            return $otherProgram->petugas->contains(fn (Petugas $petugas): bool => in_array($petugas->id, $petugasIds, true));
        });

        return $conflicts->values();
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function timeRange(?string $time): ?array
    {
        if (! $time || ! preg_match('/^(\d{2}:\d{2})[–-](\d{2}:\d{2})$/u', $time, $matches)) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    private function present(Program $program): array
    {
        $terms = $program->pembayaran?->termin ?? collect();
        $totalTerbayar = (float) $terms->where('status', 'lunas')->sum('nominal');
        $nilaiKontrak = $program->pembayaran ? (float) $program->pembayaran->nilai_kontrak : null;
        $nominalDp = (float) ($program->pembayaran?->nominal_dp ?? 0);
        $pembayaranLunas = $nilaiKontrak !== null
            && $totalTerbayar > 0
            && $totalTerbayar >= $nilaiKontrak;
        $pembayaranStatus = match (true) {
            $nilaiKontrak === null => 'Belum diatur',
            $pembayaranLunas => 'Lunas',
            $totalTerbayar <= 0 => 'Belum dibayar',
            (int) $program->pembayaran->skema === 1 && $nominalDp > 0 && $totalTerbayar >= $nominalDp => 'Baru DP',
            default => 'Dibayar sebagian',
        };
        $status = $program->status === 'direncanakan' && $program->tanggal_mulai->lte(today())
            ? 'berjalan'
            : $program->status;
        $petugasHonor = $program->petugas
            ->filter(fn (Petugas $petugas): bool => (float) $petugas->pivot->honor > 0
                || $petugas->pivot->status_honor === 'terbayar'
                || $petugas->pivot->honor_tanggal_dibayar !== null)
            ->map(fn (Petugas $petugas): array => [
                'id' => $petugas->id, 'nama' => $petugas->nama, 'peran' => $petugas->peranList(),
                'honor' => (float) $petugas->pivot->honor, 'status_honor' => $petugas->pivot->status_honor,
            ])->all();
        $honorByPetugas = $program->petugas
            ->mapWithKeys(fn (Petugas $petugas): array => [$petugas->id => (float) $petugas->pivot->honor])
            ->all();
        $petugasHonorLockedIds = $program->petugas
            ->filter(fn (Petugas $petugas): bool => $petugas->pivot->status_honor === 'terbayar'
                || $petugas->pivot->honor_tanggal_dibayar !== null)
            ->modelKeys();

        return [
            'id' => $program->id, 'mitra_id' => $program->mitra_id, 'mitra' => $program->mitra?->nama ?? 'Mitra',
            'jenis' => $program->jenis, 'nama' => $program->nama,
            'warna' => $program->highlight_color,
            'mulai' => $program->tanggal_mulai->toDateString(),
            'selesai' => $program->tanggal_selesai->toDateString(), 'jam' => $program->jam ?? '—', 'lokasi' => $program->lokasi ?? '—',
            'patokan' => $program->patokan,
            'latitude' => $program->latitude, 'longitude' => $program->longitude,
            'google_place_id' => $program->google_place_id,
            'status' => $status, 'petugas' => $program->petugas->pluck('nama')->all(),
            'petugas_honor' => $petugasHonor, 'jumlah_petugas' => $program->petugas->count(),
            'total_honor' => array_sum(array_column($petugasHonor, 'honor')),
            'petugas_ids' => $program->petugas->modelKeys(),
            'honor_by_petugas' => $honorByPetugas,
            'petugas_honor_locked_ids' => $petugasHonorLockedIds,
            'nilai_kontrak' => $nilaiKontrak,
            'total_terbayar' => $totalTerbayar,
            'sisa_pembayaran' => $nilaiKontrak === null ? null : max(0, $nilaiKontrak - $totalTerbayar),
            'pembayaran_status' => $pembayaranStatus,
            'bayar' => $pembayaranLunas ? 'Lunas' : ($program->pembayaran ? 'Belum lunas' : 'Belum diatur'),
            'sertifikat' => $program->sertifikat_tanggal?->toDateString(),
        ];
    }

    private function calendar(array $programs, Carbon $anchor, bool $weekly = false): array
    {
        $items = [];
        foreach ($programs as $program) {
            $items[] = [
                'id' => $program['id'], 'source' => 'program',
                'kelas' => $program['warna'] === null
                    ? ($program['jenis'] === 'ujk' ? 'uj' : 'pl')
                    : 'program-color-'.$program['warna'],
                'jenis' => $program['jenis'], 'nama' => $program['nama'], 'mitra' => $program['mitra'], 'jam' => $program['jam'],
                'lokasi' => $program['lokasi'], 'petugas' => $program['petugas'], 'status' => $program['status'],
                'mulai' => Carbon::parse($program['mulai']), 'selesai' => Carbon::parse($program['selesai']),
            ];

            if ($program['sertifikat']) {
                $date = Carbon::parse($program['sertifikat']);
                $items[] = [
                    'id' => $program['id'], 'source' => 'certificate', 'kelas' => 'ok', 'nama' => 'Sertifikat keluar',
                    'program_induk' => $program['nama'], 'jenis' => null, 'mitra' => $program['mitra'],
                    'petugas' => $program['petugas'], 'status' => 'Milestone sertifikat',
                    'jam' => $program['jam'], 'lokasi' => $program['lokasi'], 'mulai' => $date, 'selesai' => $date,
                ];
            }
        }

        usort($items, function (array $a, array $b): int {
            $start = $a['mulai']->getTimestamp() <=> $b['mulai']->getTimestamp();

            return $start !== 0 ? $start : ($b['mulai']->diffInDays($b['selesai']) <=> $a['mulai']->diffInDays($a['selesai']));
        });

        $start = $weekly ? $anchor->copy()->startOfWeek(Carbon::MONDAY) : $anchor->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $weekly ? $start->copy()->addDays(6) : $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $weeks = [];

        for ($week = $start->copy(); $week->lte($end); $week->addWeek()) {
            $weekEnd = $week->copy()->addDays(6);
            $days = $bars = $lanes = [];

            for ($day = 0; $day < 7; $day++) {
                $date = $week->copy()->addDays($day);
                $days[] = ['tgl' => $date, 'lain' => ! $weekly && $date->month !== $anchor->month, 'hariIni' => $date->isToday()];
            }

            foreach ($items as $item) {
                if ($item['selesai']->lt($week) || $item['mulai']->gt($weekEnd)) {
                    continue;
                }

                $firstDate = $item['mulai']->lt($week) ? $week : $item['mulai'];
                $first = (int) $week->diffInDays($firstDate) + 1;
                $lastDate = $item['selesai']->gt($weekEnd) ? $weekEnd : $item['selesai'];
                $last = (int) $week->diffInDays($lastDate) + 1;
                $lane = 0;

                while (collect($lanes[$lane] ?? [])->contains(fn (array $range): bool => ! ($last < $range[0] || $first > $range[1]))) {
                    $lane++;
                }

                $lanes[$lane][] = [$first, $last];
                $bars[] = [
                    'id' => $item['id'], 'source' => $item['source'], 'kelas' => $item['kelas'], 'jenis' => $item['jenis'] ?? null, 'nama' => $item['nama'],
                    'program_induk' => $item['program_induk'] ?? null,
                    'mitra' => $item['mitra'] ?? '', 'jam' => $item['jam'] ?? null, 'lokasi' => $item['lokasi'] ?? null,
                    'petugas' => $item['petugas'] ?? [], 'status' => $item['status'] ?? '—',
                    'periode_mulai' => $item['mulai']->toDateString(), 'periode_selesai' => $item['selesai']->toDateString(),
                    'mulai' => $firstDate->toDateString(), 'selesai' => $lastDate->toDateString(),
                    'col' => $first, 'span' => $last - $first + 1, 'lane' => $lane, 'row' => $lane + 2,
                ];
            }

            $jumlahLane = $lanes ? max(array_keys($lanes)) + 1 : 0;
            $weeks[] = ['hari' => $days, 'bar' => $bars, 'jalur' => $jumlahLane];
        }

        return $weeks;
    }

    private function calendarDraftDate(Request $request, string $field): ?string
    {
        $date = (string) $request->query($field, '');

        return $this->isValidDateString($date) ? $date : null;
    }

    private function isValidDateString(string $date): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}
