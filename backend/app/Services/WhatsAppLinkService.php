<?php

namespace App\Services;

class WhatsAppLinkService
{
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (! str_starts_with($digits, '62')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function buildUrl(?string $phone, string $message = ''): ?string
    {
        $normalized = static::normalizePhone($phone);
        if ($normalized === '') {
            return null;
        }

        $url = "https://wa.me/{$normalized}";
        if ($message !== '') {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }
}
