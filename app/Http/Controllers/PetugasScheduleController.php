<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PetugasScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user?->role === 'petugas' && $user->petugas, 403);

        $view = in_array($request->query('view'), ['kalender', 'board', 'status'], true)
            ? $request->query('view')
            : 'kalender';
        $skala = in_array($request->query('skala'), ['minggu', 'bulan'], true)
            ? $request->query('skala')
            : 'bulan';
        $bulan = $this->validMonth($request->query('bulan')) ?? now()->format('Y-m');
        $fokusTanggal = $this->validDate($request->query('tanggal')) ?? now()->toDateString();
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->locale('id');
        $fokus = Carbon::createFromFormat('Y-m-d', $fokusTanggal)->locale('id');
        if ($view === 'kalender' && $skala === 'bulan' && ! $request->filled('bulan')) {
            $fokus = $awal->copy();
        }
        $awalPeriode = $skala === 'minggu'
            ? $fokus->copy()->startOfWeek(Carbon::MONDAY)
            : $awal->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $akhirPeriode = $skala === 'minggu'
            ? $awalPeriode->copy()->addDays(6)
            : $awal->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $allPrograms = $user->petugas->programs()
            ->with(['mitra', 'petugas'])
            ->orderBy('tanggal_mulai')
            ->get()
            ->map(fn ($program): array => [
                'id' => $program->id,
                'nama' => $program->nama,
                'jenis' => $program->jenis,
                'mitra' => $program->mitra?->nama ?? 'Mitra',
                'jam' => $program->jam ?? 'Jadwal belum ditentukan',
                'lokasi' => $program->lokasi ?? 'Lokasi belum ditentukan',
                'mulai' => $program->tanggal_mulai->toDateString(),
                'selesai' => $program->tanggal_selesai->toDateString(),
                'status' => $program->status === 'direncanakan' && $program->tanggal_mulai->lte(today())
                    ? 'berjalan'
                    : $program->status,
                'warna' => $program->pivot->highlight_color,
                'warna_personal' => $program->pivot->highlight_color,
                'petugas' => $program->petugas->pluck('nama')->all(),
                'honor' => (float) $program->pivot->honor,
                'status_honor' => $program->pivot->status_honor,
                'honor_tanggal_dibayar' => $program->pivot->honor_tanggal_dibayar,
                'sertifikat_tanggal' => $program->sertifikat_tanggal?->toDateString(),
            ])
            ->all();
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $jenis = in_array($request->query('jenis'), ['pelatihan', 'ujk'], true) ? $request->query('jenis') : '';
        $status = in_array($request->query('status'), ['direncanakan', 'berjalan', 'menunggu_sertifikat', 'selesai'], true) ? $request->query('status') : '';
        $filteredPrograms = array_values(array_filter($allPrograms, fn (array $program): bool => ($search === '' || mb_stripos($program['nama'].' '.$program['mitra'].' '.$program['lokasi'], $search) !== false)
            && ($jenis === '' || $program['jenis'] === $jenis)
            && ($status === '' || $program['status'] === $status)
        ));
        $programs = $view === 'kalender'
            ? array_values(array_filter($filteredPrograms, fn (array $program): bool => $program['mulai'] <= $akhirPeriode->toDateString() && $program['selesai'] >= $awalPeriode->toDateString()))
            : $filteredPrograms;
        $assignments = collect($allPrograms);
        $today = today()->toDateString();

        return view('petugas.jadwal', [
            'petugas' => $user->petugas,
            'search' => $search,
            'jenis' => $jenis,
            'status' => $status,
            'summary' => [
                'total' => $assignments->count(),
                'upcoming' => $assignments->where('mulai', '>', $today)->where('status', '!=', 'selesai')->count(),
                'paid' => $assignments->where('status_honor', 'terbayar')->sum('honor'),
                'unpaid' => $assignments->where('status_honor', '!=', 'terbayar')->sum('honor'),
            ],
            'nextProgram' => $assignments->first(fn (array $program): bool => $program['selesai'] >= $today && in_array($program['status'], ['direncanakan', 'berjalan'], true)),
            'programs' => $programs,
            'agendaProgramSource' => $filteredPrograms,
            'view' => $view,
            'skala' => $skala,
            'bulan' => $bulan,
            'fokusTanggal' => $fokusTanggal,
            'periodeLabel' => $skala === 'minggu'
                ? $awalPeriode->format('j').'–'.$akhirPeriode->translatedFormat('j M Y')
                : $awal->translatedFormat('F Y'),
            'periodeSebelumnya' => $skala === 'minggu'
                ? $awalPeriode->copy()->subWeek()->toDateString()
                : $awal->copy()->subMonth()->format('Y-m'),
            'periodeBerikutnya' => $skala === 'minggu'
                ? $awalPeriode->copy()->addWeek()->toDateString()
                : $awal->copy()->addMonth()->format('Y-m'),
            'minggu' => $view === 'kalender'
                ? $this->calendarWeeks($programs, $awalPeriode, $akhirPeriode, $skala === 'minggu', $awal)
                : [],
        ]);
    }

    public function history(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user?->role === 'petugas' && $user->petugas, 403);

        $petugas = $user->petugas;
        $baseQuery = $petugas->programs()
            ->where(fn (Builder $query) => $query
                ->where('status', 'selesai')
                ->orWhereDate('tanggal_selesai', '<', today()->toDateString()));
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $periodMonths = ['1_bulan' => 1, '3_bulan' => 3, '6_bulan' => 6, '1_tahun' => 12];
        $period = $request->query('periode', '1_tahun');
        $period = is_string($period) && isset($periodMonths[$period]) ? $period : '1_tahun';
        $jenis = in_array($request->query('jenis'), ['pelatihan', 'ujk'], true) ? $request->query('jenis') : '';
        $statusHonor = in_array($request->query('status'), ['terbayar', 'belum'], true) ? $request->query('status') : '';

        $periodStart = today()->subMonths($periodMonths[$period])->toDateString();
        $filteredQuery = (clone $baseQuery)
            ->with('mitra')
            ->whereDate('tanggal_selesai', '>=', $periodStart)
            ->whereDate('tanggal_selesai', '<=', today()->toDateString());
        if ($search !== '') {
            $filteredQuery->where(fn (Builder $query) => $query
                ->where('nama', 'like', '%'.$search.'%')
                ->orWhereHas('mitra', fn (Builder $mitraQuery) => $mitraQuery->where('nama', 'like', '%'.$search.'%')));
        }
        if ($jenis !== '') {
            $filteredQuery->where('jenis', $jenis);
        }
        if ($statusHonor !== '') {
            $filteredQuery->where('program_petugas.status_honor', $statusHonor);
        }

        $summaryPrograms = (clone $filteredQuery)->get(['programs.id']);
        $historyPrograms = (clone $filteredQuery)
            ->with('petugas')
            ->orderByDesc('tanggal_mulai')
            ->paginate(12)
            ->withQueryString();

        return view('petugas.history', [
            'petugas' => $petugas,
            'historyPrograms' => $historyPrograms,
            'search' => $search,
            'period' => $period,
            'jenis' => $jenis,
            'statusHonor' => $statusHonor,
            'summary' => [
                'total' => $summaryPrograms->count(),
                'paid' => $summaryPrograms->where('pivot.status_honor', 'terbayar')->sum(fn (Program $program): float => (float) $program->pivot->honor),
                'unpaid' => $summaryPrograms->where('pivot.status_honor', '!=', 'terbayar')->sum(fn (Program $program): float => (float) $program->pivot->honor),
            ],
        ]);
    }

    public function detail(Request $request, Program $program): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->role === 'petugas' && $user->petugas, 403);

        $petugas = $user->petugas;
        $assignment = $petugas->programs()
            ->whereKey($program->getKey())
            ->with(['mitra', 'petugas'])
            ->firstOrFail();
        $fromHistory = $request->query('from') === 'riwayat';

        if (! $request->ajax() && ! $fromHistory) {
            $scheduleQuery = collect(['view', 'skala', 'bulan', 'tanggal', 'q', 'jenis', 'status'])
                ->mapWithKeys(fn (string $key): array => [$key => $request->query($key)])
                ->filter(fn (mixed $value): bool => is_string($value) && $value !== '')
                ->all();

            return redirect()->route('petugas.jadwal', $scheduleQuery);
        }

        $month = $this->validMonth($request->query('bulan')) ?? $assignment->tanggal_mulai->format('Y-m');
        $selectedDate = $this->validDate($request->query('tanggal')) ?? $assignment->tanggal_mulai->toDateString();
        $assignedColleagues = $assignment->petugas
            ->reject(fn ($assignedPetugas): bool => $assignedPetugas->is($petugas))
            ->map(fn ($assignedPetugas): array => [
                'nama' => $assignedPetugas->nama,
                'peran' => $assignment->jenis === 'ujk' ? 'Asesor' : 'Instruktur',
            ])
            ->values();

        return view('petugas.program-show', [
            'program' => $assignment,
            'petugas' => $petugas,
            'rekanTugas' => $assignedColleagues,
            'bulan' => $month,
            'tanggal' => $selectedDate,
            'kembaliKeHalaman' => $fromHistory
                ? route('petugas.riwayat')
                : route('petugas.jadwal', ['view' => 'kalender', 'bulan' => $month, 'tanggal' => $selectedDate]),
            'adminEmail' => User::query()->where('role', 'admin')->orderBy('id')->value('email'),
        ]);
    }

    public function updateHighlightColor(Request $request, Program $program): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user?->role === 'petugas' && $user->petugas, 403);

        $data = $request->validate([
            'highlight_color' => ['present', 'nullable', 'integer', 'between:0,15'],
        ]);
        $petugas = $user->petugas;
        abort_unless($petugas->programs()->whereKey($program->getKey())->exists(), 404);

        $petugas->programs()->updateExistingPivot($program->id, [
            'highlight_color' => $data['highlight_color'],
        ]);
        $warna = $data['highlight_color'];

        return response()->json([
            'highlight_color' => $warna,
            'has_highlight' => $warna !== null,
            'class' => $warna === null
                ? ($program->jenis === 'ujk' ? 'uj' : 'pl')
                : 'program-color-'.$warna,
        ]);
    }

    private function calendarWeeks(array $programs, Carbon $start, Carbon $end, bool $weekly, Carbon $monthAnchor): array
    {
        $weeks = [];

        for ($week = $start->copy(); $week->lte($end); $week->addWeek()) {
            $weekEnd = $week->copy()->addDays(6);
            $days = $bars = $lanes = [];

            for ($day = 0; $day < 7; $day++) {
                $date = $week->copy()->addDays($day);
                $days[] = [
                    'tgl' => $date,
                    'lain' => ! $weekly && $date->format('Y-m') !== $monthAnchor->format('Y-m'),
                    'hariIni' => $date->isToday(),
                ];
            }

            foreach ($programs as $program) {
                $programStart = Carbon::parse($program['mulai']);
                $programEnd = Carbon::parse($program['selesai']);
                if ($programEnd->lt($week) || $programStart->gt($weekEnd)) {
                    continue;
                }

                $firstDate = $programStart->lt($week) ? $week : $programStart;
                $first = (int) $week->diffInDays($firstDate) + 1;
                $lastDate = $programEnd->gt($weekEnd) ? $weekEnd : $programEnd;
                $last = (int) $week->diffInDays($lastDate) + 1;
                $lane = 0;

                while (collect($lanes[$lane] ?? [])->contains(fn (array $range): bool => ! ($last < $range[0] || $first > $range[1]))) {
                    $lane++;
                }

                $lanes[$lane][] = [$first, $last];
                $bars[] = [
                    'id' => $program['id'],
                    'jenis' => $program['jenis'],
                    'kelas' => $program['warna'] === null
                        ? ($program['jenis'] === 'ujk' ? 'uj' : 'pl')
                        : 'program-color-'.$program['warna'],
                    'nama' => $program['nama'],
                    'mitra' => $program['mitra'],
                    'jam' => $program['jam'],
                    'lokasi' => $program['lokasi'],
                    'mulai' => $firstDate->toDateString(),
                    'selesai' => $lastDate->toDateString(),
                    'mulai_program' => $program['mulai'],
                    'selesai_program' => $program['selesai'],
                    'col' => $first,
                    'span' => $last - $first + 1,
                    'lane' => $lane,
                    'row' => $lane + 2,
                ];
            }

            $weeks[] = ['hari' => $days, 'bar' => $bars, 'jalur' => $lanes ? max(array_keys($lanes)) + 1 : 0];
        }

        return $weeks;
    }

    private function validMonth(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})$/', $value, $matches)) {
            return null;
        }

        return checkdate((int) $matches[2], 1, (int) $matches[1]) ? $value : null;
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return null;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $value : null;
    }
}
