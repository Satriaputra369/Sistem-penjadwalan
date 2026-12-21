<?php

namespace App\Services;

class WhatsAppPhoneNumber
{
    public function normalize(?string $phoneNumber): ?string
    {
        $digits = preg_replace('/\D+/', '', $phoneNumber ?? '') ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^62\d{8,13}$/', $digits) ? $digits : null;
    }
}
