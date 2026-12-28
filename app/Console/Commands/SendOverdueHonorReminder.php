<?php

namespace App\Console\Commands;

use App\Services\OverdueHonorReminderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-overdue-honor-reminder {--dry-run : Display reminder messages without queueing them}')]
#[Description('Kirim rangkuman WhatsApp honor petugas untuk program yang sudah selesai.')]
class SendOverdueHonorReminder extends Command
{
    public function handle(OverdueHonorReminderService $reminders): int
    {
        $summary = $reminders->prepare();
        if ($summary['honor_count'] === 0) {
            $this->info('Tidak ada honor tertunggak. WhatsApp tidak dikirim.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info('DRY RUN: pesan hanya ditampilkan dan tidak dikirim.');
            foreach ($summary['messages'] as $index => $message) {
                $this->line('--- Pesan '.($index + 1).' dari '.count($summary['messages']).' ---');
                $this->line($message);
            }

            return self::SUCCESS;
        }

        $messages = $reminders->queue($summary);
        if ($messages === null) {
            $this->error('Nomor admin belum valid. Isi WHATSAPP_REMINDER_TO di .env.');

            return self::FAILURE;
        }

        $hasPendingMessages = $messages->contains(fn ($message): bool => in_array($message->status, ['queued', 'sending'], true));
        $hasFailedMessages = $messages->contains(fn ($message): bool => $message->status === 'failed');
        $this->info($hasPendingMessages
            ? $messages->count().' pesan pengingat dimasukkan ke antrean WhatsApp.'
            : ($hasFailedMessages
                ? 'Pengiriman pengingat gagal. Periksa log riwayat WhatsApp.'
                : 'Pengingat honor hari ini sudah dikirim. Pesan duplikat tidak dibuat.'));

        return self::SUCCESS;
    }
}
