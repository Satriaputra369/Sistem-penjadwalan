<?php

namespace App\Services;

use App\Models\Program;
use App\Models\WhatsAppMessage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OverdueHonorReminderService
{
    /**
     * @return array{date_key: string, honor_count: int, total_amount: float, messages: list<string>}
     */
    public function prepare(): array
    {
        $today = today();
        $programs = Program::query()
            ->with(['petugas' => fn (BelongsToMany $query) => $query->where('program_petugas.status_honor', '!=', 'terbayar')])
            ->whereDate('tanggal_selesai', '<', $today->toDateString())
            ->where('status', '!=', 'dibatalkan')
            ->whereHas('petugas', fn (Builder $query) => $query->where('program_petugas.status_honor', '!=', 'terbayar'))
            ->orderBy('tanggal_selesai')
            ->get();

        $entries = [];
        $totalAmount = 0.0;
        foreach ($programs as $program) {
            foreach ($program->petugas as $petugas) {
                $amount = (float) $petugas->pivot->honor;
                $entries[] = [
                    'staff' => $petugas->nama,
                    'program' => $program->nama,
                    'date' => Carbon::parse($program->tanggal_selesai)->locale('id')->translatedFormat('j F Y'),
                    'amount' => $amount,
                ];
                $totalAmount += $amount;
            }
        }

        $dateLabel = $today->locale('id')->translatedFormat('j F Y');
        $header = "*Pengingat Honor Belum Dibayar* ({$dateLabel})\n\n";
        $footer = "\n\nTotal: ".count($entries).' honor, Rp'.number_format($totalAmount, 0, ',', '.');
        $parts = [];
        $current = $header;
        foreach ($entries as $index => $entry) {
            $line = ($index + 1).'. '.$entry['staff'].' - Rp'.number_format($entry['amount'], 0, ',', '.')
                ."\n  {$entry['program']}, selesai {$entry['date']}\n\n";
            if (mb_strlen($current.$line.$footer) > 2950 && $current !== $header) {
                $parts[] = $current.$footer;
                $current = $header;
            }
            $current .= $line;
        }
        if ($entries !== []) {
            $parts[] = $current.$footer;
        }

        if (count($parts) > 1) {
            $totalParts = count($parts);
            $parts = array_map(
                fn (string $message, int $index): string => str_replace(
                    "*Pengingat Honor Belum Dibayar* ({$dateLabel})",
                    "*Pengingat Honor Belum Dibayar* ({$dateLabel})\nBagian ".($index + 1)."/{$totalParts}",
                    $message,
                ),
                $parts,
                array_keys($parts),
            );
        }

        return [
            'date_key' => $today->toDateString(),
            'honor_count' => count($entries),
            'total_amount' => $totalAmount,
            'messages' => $parts,
        ];
    }

    /**
     * @param  array{date_key: string, honor_count: int, total_amount: float, messages: list<string>}  $summary
     * @return Collection<int, WhatsAppMessage>|null
     */
    public function queue(array $summary): ?Collection
    {
        $target = config('services.fonnte.reminder_to');
        if (! is_string($target) || app(WhatsAppPhoneNumber::class)->normalize($target) === null) {
            return null;
        }

        $messages = collect();
        foreach ($summary['messages'] as $index => $message) {
            $messages->push(app(WhatsAppNotificationService::class)->queueOverdueHonorSummary(
                $target,
                $message,
                $summary['date_key'],
                $index + 1,
            ));
        }

        return new Collection($messages->all());
    }
}
