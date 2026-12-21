<?php

namespace App\Exports;

use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentSummaryExport implements Export, FromGenerator, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(private Builder $programQuery) {}

    public function headings(): array
    {
        return ['Mitra', 'Program', 'Total termin', 'Sudah dibayar', 'Sisa'];
    }

    public function generator(): Generator
    {
        $filteredPrograms = clone $this->programQuery;
        $filteredPrograms->reorder()->select(['programs.id', 'programs.mitra_id', 'programs.nama']);

        $termTotals = DB::table('pembayarans')
            ->join('termin_pembayarans', 'termin_pembayarans.pembayaran_id', '=', 'pembayarans.id')
            ->select('pembayarans.program_id')
            ->selectRaw('SUM(termin_pembayarans.nominal) as total_terms')
            ->selectRaw('SUM(CASE WHEN termin_pembayarans.status = ? THEN termin_pembayarans.nominal ELSE 0 END) as paid_total', ['lunas'])
            ->groupBy('pembayarans.program_id');

        $programs = DB::query()
            ->fromSub($filteredPrograms->toBase(), 'filtered_programs')
            ->join('mitras', 'mitras.id', '=', 'filtered_programs.mitra_id')
            ->leftJoinSub($termTotals, 'term_totals', function ($join): void {
                $join->on('term_totals.program_id', '=', 'filtered_programs.id');
            })
            ->select([
                'filtered_programs.id',
                'filtered_programs.nama as program_nama',
                'mitras.nama as mitra_nama',
            ])
            ->selectRaw('COALESCE(term_totals.total_terms, 0) as total_terms')
            ->selectRaw('COALESCE(term_totals.paid_total, 0) as paid_total')
            ->selectRaw('CASE WHEN COALESCE(term_totals.total_terms, 0) > COALESCE(term_totals.paid_total, 0) THEN term_totals.total_terms - term_totals.paid_total ELSE 0 END as remaining_total')
            ->orderBy('filtered_programs.id')
            ->cursor();

        $programCount = 0;
        $overallTerms = 0.0;
        $overallPaid = 0.0;

        foreach ($programs as $program) {
            $totalTerms = (float) $program->total_terms;
            $paidTotal = (float) $program->paid_total;
            $remainingTotal = (float) $program->remaining_total;
            $programCount++;
            $overallTerms += $totalTerms;
            $overallPaid += $paidTotal;

            yield [$program->mitra_nama, $program->program_nama, $totalTerms, $paidTotal, $remainingTotal];
        }

        if ($programCount > 1) {
            yield ['', 'TOTAL KESELURUHAN', $overallTerms, $overallPaid, max(0, $overallTerms - $overallPaid)];
        }
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'D' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'E' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
        ];
    }

    public function title(): string
    {
        return 'Ringkasan';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
