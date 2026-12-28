<?php

namespace App\Jobs;

use App\Models\Mitra;
use App\Models\WhatsAppMessage;
use App\Services\MitraContractSummaryService;
use App\Services\WhatsAppGateway;
use App\Services\WhatsAppPhoneNumber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendMitraOverdueReminder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    public function __construct(public int $whatsAppMessageId) {}

    public function handle(
        WhatsAppGateway $whatsAppGateway,
        MitraContractSummaryService $contractSummary,
        WhatsAppPhoneNumber $phoneNumber,
    ): void {
        $message = WhatsAppMessage::query()->find($this->whatsAppMessageId);
        if (! $message || $message->status !== 'queued') {
            return;
        }

        $attempt = $message->attempts + 1;
        $claimed = WhatsAppMessage::query()
            ->whereKey($message->getKey())
            ->where('status', 'queued')
            ->update(['status' => 'sending', 'attempts' => $attempt]);
        if ($claimed !== 1) {
            return;
        }

        $message->refresh();
        try {
            $mitra = Mitra::query()
                ->with('programs.pembayaran.termin')
                ->find($message->recipient_mitra_id);
            if (! $mitra) {
                $this->skip($message, 'Mitra sudah tidak ditemukan.');

                return;
            }

            $summary = $contractSummary->summarize($mitra);
            if ($summary['status'] !== 'belum_lunas' || $summary['unpaid_amount'] <= 0) {
                $this->skip($message, 'Kontrak mitra sudah lunas atau tidak memiliki sisa tagihan.');

                return;
            }

            $target = $phoneNumber->normalize($mitra->whatsapp);
            if ($target === null) {
                $this->skip($message, 'Nomor WhatsApp mitra kosong atau tidak valid.');

                return;
            }

            $message->forceFill([
                'recipient_name' => $mitra->pic ?: $mitra->nama,
                'recipient_number' => $target,
                'message' => $contractSummary->reminderMessage($mitra, $summary['unpaid_amount']),
            ])->save();

            $response = $whatsAppGateway->send($target, $message->message);
            $message->forceFill([
                'status' => 'sent',
                'provider_message_id' => $response['message_id'],
                'error_message' => null,
                'sent_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            $message->forceFill([
                'status' => $attempt >= $this->tries ? 'failed' : 'queued',
                'error_message' => mb_substr($exception->getMessage(), 0, 4000),
            ])->save();

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        WhatsAppMessage::query()
            ->whereKey($this->whatsAppMessageId)
            ->where('status', '!=', 'sent')
            ->update([
                'status' => 'failed',
                'error_message' => $exception ? mb_substr($exception->getMessage(), 0, 4000) : 'Pengiriman gagal.',
                'updated_at' => now(),
            ]);
    }

    private function skip(WhatsAppMessage $message, string $reason): void
    {
        $message->forceFill([
            'status' => 'skipped',
            'error_message' => $reason,
        ])->save();
    }
}
