<?php

namespace App\Exceptions;

use RuntimeException;

class BackendUnavailableException extends RuntimeException
{
    public function __construct(string $url, string $reason = '')
    {
        $detail = $reason !== '' ? " ({$reason})" : '';
        parent::__construct(
            "HTTP 502 Bad Gateway — Gagal terhubung ke Backend REST API SIMDIRA ({$url}){$detail}. Pastikan server backend pada Port 8001 sedang berjalan."
        );
    }
}
