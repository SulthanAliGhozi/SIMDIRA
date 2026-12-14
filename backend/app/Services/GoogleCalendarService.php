<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleCalendarService
{
    public function syncEvent(
        string $title,
        string $description,
        string $location,
        Carbon $startAt,
        Carbon $endAt,
        bool $isFullDay = false,
        ?string $existingGoogleEventId = null
    ): ?string {
        if (! config('simdira.google_calendar.enabled')) {
            Log::info('[SIMDIRA][Google Calendar] Sync dicatat (GOOGLE_CALENDAR_ENABLED=false)', [
                'title' => $title,
                'start' => $startAt->toIso8601String(),
            ]);

            return $existingGoogleEventId ?? ('sim-gcal-' . substr(md5($title . $startAt->toIso8601String()), 0, 12));
        }

        $calendarId = (string) config('simdira.google_calendar.calendar_id');
        $token = $this->fetchAccessToken();

        if (! $token || $calendarId === '') {
            Log::warning('[SIMDIRA][Google Calendar] Kredensial service account atau Calendar ID belum lengkap.');

            return $existingGoogleEventId;
        }

        $payload = [
            'summary' => '[HIMADIRA] ' . $title,
            'location' => $location,
            'description' => $description,
            'start' => $isFullDay
                ? ['date' => $startAt->toDateString()]
                : ['dateTime' => $startAt->toIso8601String(), 'timeZone' => 'Asia/Jakarta'],
            'end' => $isFullDay
                ? ['date' => $endAt->copy()->addDay()->toDateString()]
                : ['dateTime' => $endAt->toIso8601String(), 'timeZone' => 'Asia/Jakarta'],
        ];

        $baseUrl = 'https://www.googleapis.com/calendar/v3/calendars/' . urlencode($calendarId) . '/events';
        $http = Http::timeout(15)->withToken($token)->acceptJson();

        $response = $existingGoogleEventId && ! str_starts_with($existingGoogleEventId, 'sim-gcal-')
            ? $http->put("{$baseUrl}/{$existingGoogleEventId}", $payload)
            : $http->post($baseUrl, $payload);

        if ($response->failed()) {
            Log::error('[SIMDIRA][Google Calendar API Error]', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return $existingGoogleEventId;
        }

        return $response->json('id');
    }

    protected function fetchAccessToken(): ?string
    {
        $path = (string) config('simdira.google_calendar.service_account_json');
        if ($path === '' || ! is_file($path)) {
            return null;
        }

        $creds = json_decode((string) file_get_contents($path), true);
        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            return null;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/calendar',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signature = '';
        openssl_sign("{$header}.{$claims}", $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = "{$header}.{$claims}." . $this->base64UrlEncode($signature);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
