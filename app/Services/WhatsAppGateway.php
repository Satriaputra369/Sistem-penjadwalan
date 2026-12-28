<?php

namespace App\Services;

interface WhatsAppGateway
{
    /**
     * @return array{message_id: string|null}
     */
    public function send(string $target, string $message): array;
}
