<?php

namespace App\Jobs;

use App\Models\WhatsAppMessage;
use App\Services\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWhatsAppMessage implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    public function __construct(public int $whatsAppMessageId) {}

    public function handle(WhatsAppGateway $whatsAppGateway): void
    {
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

        try {
            $response = $whatsAppGateway->send($message->recipient_number, $message->message);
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
}
