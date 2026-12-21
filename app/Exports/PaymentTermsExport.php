<?php

namespace App\Exports;

use Carbon\Carbon;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentTermsExport implements Export, FromGenerator, ShouldAutoSize, WithColumnFormatting, WithCustomCsvSettings, WithEvents, WithFreezePane, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private Builder $programQuery, private bool $csv = false) {}

    public function headings(): array
    {
        return ['Mitra', 'Program', 'Tanggal program', 'Nama termin', 'Jatuh tempo', 'Nominal', 'Status', 'Tanggal dibayar'];
    }

    public function generator(): Generator
    {
        $programIds = clone $this->programQuery;
        $programIds->reorder()->select('programs.id');

        $rows = DB::table('programs')
            ->join('mitras', 'mitras.id', '=', 'programs.mitra_id')
            ->leftJoin('pembayarans', 'pembayarans.program_id', '=', 'programs.id')
            ->leftJoin('termin_pembayarans', 'termin_pembayarans.pembayaran_id', '=', 'pembayarans.id')
            ->whereIn('programs.id', $programIds)
            ->select([
                'programs.id as program_id',
                'programs.nama as program_nama',
                'programs.tanggal_mulai',
                'mitras.nama as mitra_nama',
                'termin_pembayarans.id as termin_id',
                'termin_pembayarans.nama as termin_nama',
                'termin_pembayarans.jatuh_tempo',
                'termin_pembayarans.nominal',
                'termin_pembayarans.status',
                'termin_pembayarans.tanggal_dibayar',
            ])
            ->orderBy('programs.id')
            ->orderBy('termin_pembayarans.id')
            ->cursor();

        foreach ($rows as $row) {
            $programDate = $this->dateCell($row->tanggal_mulai);

            if ($row->termin_id === null) {
                yield [
                    $row->mitra_nama,
                    $row->program_nama,
                    $programDate,
                    'Belum ada termin',
                    null,
                    null,
                    null,
                    null,
                ];

                continue;
            }

            yield [
                $row->mitra_nama,
                $row->program_nama,
                $programDate,
                $row->termin_nama,
                $this->dateCell($row->jatuh_tempo),
                (float) $row->nominal,
                $row->status === 'lunas' ? 'Lunas' : 'Belum dibayar',
                $this->dateCell($row->tanggal_dibayar),
            ];
        }
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        if ($this->csv) {
            return [];
        }

        return [
            'C' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'E' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'F' => '#,##0',
            'H' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ';',
            'use_bom' => true,
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        if ($this->csv) {
            return [];
        }

        return [
            AfterSheet::class => static function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->setAutoFilter('A1:H'.$sheet->getHighestRow());
            },
        ];
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    public function title(): string
    {
        return 'Termin';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    private function dateCell(?string $value): string|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = Carbon::parse($value);

        return $this->csv ? $date->format('Y-m-d') : Date::dateTimeToExcel($date);
    }
}
