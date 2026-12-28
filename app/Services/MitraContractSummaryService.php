<?php

namespace App\Services;

use App\Models\Mitra;

class MitraContractSummaryService
{
    /**
     * @return array{status: 'lunas'|'belum_lunas'|'belum_ada', unpaid_amount: float}
     */
    public function summarize(Mitra $mitra): array
    {
        $mitra->loadMissing('programs.pembayaran.termin');
        $payments = $mitra->programs->pluck('pembayaran')->filter();
        $allContractsPaid = $payments->isNotEmpty();
        $unpaidAmount = 0.0;

        foreach ($payments as $payment) {
            $terms = $payment->termin;
            $receivedAmount = (float) $terms
                ->where('status', 'lunas')
                ->sum(fn ($term): float => (float) $term->nominal);
            $hasOverdueTerm = $terms->contains(fn ($term): bool => $term->status === 'belum'
                && $term->jatuh_tempo?->lt(today())
            );
            $contractIsPaid = $terms->isNotEmpty()
                && ! $hasOverdueTerm
                && $receivedAmount >= (float) $payment->nilai_kontrak;

            if (! $contractIsPaid) {
                $allContractsPaid = false;
                $unpaidAmount += max((float) $payment->nilai_kontrak - $receivedAmount, 0);
            }
        }

        return [
            'status' => $payments->isEmpty() ? 'belum_ada' : ($allContractsPaid ? 'lunas' : 'belum_lunas'),
            'unpaid_amount' => $unpaidAmount,
        ];
    }

    public function reminderMessage(Mitra $mitra, float $unpaidAmount): string
    {
        $salutation = filled($mitra->pic) ? 'Yth. Bapak/Ibu '.$mitra->pic.',' : 'Yth. Bapak/Ibu,';

        return $salutation."\n"
            .'Kami ingin mengingatkan bahwa masih terdapat sisa pembayaran kontrak '.$mitra->nama
            .' sebesar Rp'.number_format($unpaidAmount, 0, ',', '.').'. Mohon konfirmasinya. '
            .'Jika sudah melakukan pembayaran, abaikan pesan ini.'."\n"
            .'Terima kasih.';
    }
}
