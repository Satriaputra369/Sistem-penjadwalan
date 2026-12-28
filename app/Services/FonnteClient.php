<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FonnteClient implements WhatsAppGateway
{
    /**
     * @return array{message_id: string|null}
     */
    public function send(string $target, string $message): array
    {
        $token = config('services.fonnte.token');
        if (! is_string($token) || trim($token) === '') {
            throw new RuntimeException('Token Fonnte belum diatur pada FONNTE_TOKEN.');
        }

        $response = Http::asMultipart()
            ->withHeaders(['Authorization' => $token])
            ->connectTimeout(5)
            ->timeout(20)
            ->post(config('services.fonnte.url'), [
                'target' => $target,
                'message' => $message,
                'countryCode' => '0',
            ]);
        $response->throw();

        $payload = $response->json();
        if (! is_array($payload) || (($payload['status'] ?? $payload['Status'] ?? false) !== true)) {
            $reason = is_array($payload) ? ($payload['reason'] ?? $payload['detail'] ?? null) : null;

            throw new RuntimeException(is_string($reason) && $reason !== ''
                ? 'Fonnte menolak pesan: '.$reason
                : 'Fonnte tidak mengonfirmasi pengiriman pesan.');
        }

        $providerIds = $payload['id'] ?? null;
        $messageId = is_array($providerIds) ? ($providerIds[0] ?? null) : $providerIds;
        $messageId ??= $payload['requestid'] ?? null;

        return ['message_id' => is_string($messageId) || is_int($messageId) ? (string) $messageId : null];
    }
}
