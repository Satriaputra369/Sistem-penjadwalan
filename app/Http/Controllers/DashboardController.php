<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\TerminPembayaran;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $period = in_array($request->query('periode'), ['bulan', '3bulan', '6bulan', 'tahun'], true)
            ? $request->query('periode')
            : 'bulan';
        $today = today();
        $periodStart = match ($period) {
            '3bulan' => $today->copy()->startOfMonth()->subMonths(2),
            '6bulan' => $today->copy()->startOfMonth()->subMonths(5),
            'tahun' => $today->copy()->startOfYear(),
            default => $today->copy()->startOfMonth(),
        };
        $periodEnd = $today->copy()->endOfDay();
        $dueTerms = TerminPembayaran::with('pembayaran.program.mitra')
            ->whereBetween('jatuh_tempo', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get();
        $paidTerms = TerminPembayaran::with('pembayaran.program')
            ->where('status', 'lunas')
            ->whereBetween('tanggal_dibayar', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get();
        $honorAssignments = Program::query()
            ->join('program_petugas', 'program_petugas.program_id', '=', 'programs.id')
            ->whereBetween('program_petugas.honor_tanggal_dibayar', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->where('program_petugas.status_honor', 'terbayar')
            ->select('programs.jenis', 'program_petugas.honor', 'program_petugas.honor_tanggal_dibayar')
            ->get();
        $revenueReceived = (float) $paidTerms->sum('nominal');
        $revenuePending = (float) $dueTerms->where('status', 'belum')->sum('nominal');
        $honorPaid = (float) $honorAssignments->sum('honor');
        $billed = (float) $dueTerms->sum('nominal');
        $months = collect();
        $monthCursor = $periodStart->copy()->startOfMonth();
        while ($monthCursor->lte($periodEnd)) {
            $key = $monthCursor->format('Y-m');
            $months->push([
                'key' => $key,
                'label' => $monthCursor->locale('id')->translatedFormat('M'),
                'received' => (float) $paidTerms->filter(fn (TerminPembayaran $term): bool => $term->tanggal_dibayar?->format('Y-m') === $key)->sum('nominal'),
                'pending' => (float) $dueTerms->filter(fn (TerminPembayaran $term): bool => $term->jatuh_tempo?->format('Y-m') === $key && $term->status === 'belum')->sum('nominal'),
            ]);
            $monthCursor->addMonth();
        }
        $incomeByType = $paidTerms->groupBy(fn (TerminPembayaran $term): string => $term->pembayaran?->program?->jenis ?? 'lainnya')
            ->map(fn ($terms): float => (float) $terms->sum('nominal'));
        $partnerRows = $dueTerms->groupBy(fn (TerminPembayaran $term): int => $term->pembayaran?->program?->mitra_id ?? 0)
            ->map(function ($terms): array {
                $mitra = $terms->first()?->pembayaran?->program?->mitra;
                $paid = (float) $terms->where('status', 'lunas')->sum('nominal');
                $total = (float) $terms->sum('nominal');

                return ['name' => $mitra?->nama ?? 'Mitra', 'count' => $terms->count(), 'billed' => $total, 'received' => $paid, 'remaining' => max(0, $total - $paid)];
            })->sortByDesc('billed')->values();
        $partnerRowsPerPage = 10;
        $partnerRowsCurrentPage = LengthAwarePaginator::resolveCurrentPage();
        $partnerRows = new LengthAwarePaginator(
            $partnerRows->forPage($partnerRowsCurrentPage, $partnerRowsPerPage)->values(),
            $partnerRows->count(),
            $partnerRowsPerPage,
            $partnerRowsCurrentPage,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $attentionQuery = TerminPembayaran::query()
            ->where('status', 'belum')
            ->whereNotNull('jatuh_tempo')
            ->whereDate('jatuh_tempo', '<=', $today);
        $attentionTermCount = (clone $attentionQuery)->count();
        $attentionTerms = (clone $attentionQuery)
            ->with('pembayaran.program.mitra')
            ->orderBy('jatuh_tempo')->limit(4)->get();
        $programStatusCounts = Program::query()
            ->selectRaw("CASE WHEN status = 'direncanakan' AND tanggal_mulai <= ? THEN 'berjalan' ELSE status END as effective_status, COUNT(*) as total", [$today->toDateString()])
            ->groupBy('effective_status')
            ->pluck('total', 'effective_status');

        return view('dashboard', [
            'periode' => $period,
            'periodeLabel' => $period === 'bulan'
                ? $today->locale('id')->translatedFormat('F Y')
                : $periodStart->locale('id')->translatedFormat('M Y').' – '.$today->locale('id')->translatedFormat('M Y'),
            'totalProgram' => Program::count(),
            'totalMitra' => Mitra::count(),
            'totalPetugas' => Petugas::count(),
            'nilaiKontrak' => Pembayaran::sum('nilai_kontrak'),
            'revenueReceived' => $revenueReceived,
            'revenuePending' => $revenuePending,
            'honorPaid' => $honorPaid,
            'honorPending' => (float) Program::query()->join('program_petugas', 'program_petugas.program_id', '=', 'programs.id')->whereBetween('programs.tanggal_mulai', [$periodStart->toDateString(), $periodEnd->toDateString()])->where('program_petugas.status_honor', 'belum')->sum('program_petugas.honor'),
            'billed' => $billed,
            'months' => $months,
            'incomeByType' => $incomeByType,
            'partnerRows' => $partnerRows,
            'attentionTerms' => $attentionTerms,
            'attentionTermCount' => $attentionTermCount,
            'programStatusCounts' => $programStatusCounts,
            'agenda' => Program::with(['mitra', 'petugas'])->where('tanggal_selesai', '>=', $today)->where('status', '!=', 'selesai')->orderBy('tanggal_mulai')->limit(6)->get(),
            'menungguSertifikat' => (int) ($programStatusCounts['menunggu_sertifikat'] ?? 0),
            'tanpaPetugas' => Program::where('status', '!=', 'selesai')->doesntHave('petugas')->count(),
            'selesai' => (int) ($programStatusCounts['selesai'] ?? 0),
        ]);
    }
}
