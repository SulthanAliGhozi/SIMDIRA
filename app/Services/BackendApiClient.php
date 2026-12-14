<?php

namespace App\Services;

use App\Exceptions\BackendUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class BackendApiClient
{
    /**
     * Per-request static memoization for frequently polled read endpoints.
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $memo = [];

    protected const MEMOIZED_GET_PATHS = [
        'health',
        'dashboard/overview',
    ];

    public static function baseUrl(): string
    {
        return rtrim((string) config('simdira.backend_api_url', env('BACKEND_API_URL', 'http://127.0.0.1:8001/api')), '/');
    }

    public static function clearMemo(): void
    {
        self::$memo = [];
    }

    /**
     * Build standard service-to-service headers including actor identity for audit trail.
     *
     * @return array<string, string>
     */
    protected static function buildHeaders(): array
    {
        $headers = [
            'X-Internal-Api-Key' => (string) config('simdira.internal_api_key', ''),
        ];

        $actorId = null;
        try {
            $actorId = auth()->id();
        } catch (\Throwable) {
            $actorId = null;
        }

        if (! $actorId) {
            try {
                if (app()->bound('session') && session()->isStarted()) {
                    $actorId = data_get(session('portal_user'), 'id');
                }
            } catch (\Throwable) {
                $actorId = null;
            }
        }

        if ($actorId && is_numeric($actorId) && (int) $actorId > 0) {
            $headers['X-Actor-User-Id'] = (string) (int) $actorId;
        }

        return $headers;
    }

    /**
     * Check if Backend REST API (Port 8001) is reachable. Throws BackendUnavailableException if offline.
     */
    public static function assertHealthy(): array
    {
        return self::get('health');
    }

    public static function get(string $path, array $query = []): array
    {
        $normalizedPath = trim($path, '/');
        $shouldMemoize = empty($query) && in_array($normalizedPath, self::MEMOIZED_GET_PATHS, true);

        if ($shouldMemoize && array_key_exists($normalizedPath, self::$memo)) {
            return self::$memo[$normalizedPath];
        }

        $url = self::baseUrl() . '/' . $normalizedPath;

        try {
            $res = Http::timeout(15)
                ->withHeaders(self::buildHeaders())
                ->acceptJson()
                ->get($url, $query);
        } catch (ConnectionException $e) {
            throw new BackendUnavailableException($url, 'Connection refused / port 8001 tidak aktif');
        } catch (\Throwable $e) {
            throw new BackendUnavailableException($url, $e->getMessage());
        }

        if ($res->status() === 403) {
            abort(403, $res->json('message') ?? 'Akses ditolak oleh Backend API.');
        }

        if ($res->status() === 404) {
            abort(404, $res->json('message') ?? 'Data tidak ditemukan di Backend API.');
        }

        if ($res->status() === 429) {
            abort(429, $res->json('message') ?? 'Terlalu banyak permintaan. Silakan coba lagi sebentar.');
        }

        if ($res->status() === 422) {
            throw ValidationException::withMessages(
                $res->json('errors') ?? ['api' => [$res->json('message') ?? 'Data tidak valid.']]
            );
        }

        if (! $res->successful() || ! is_array($res->json())) {
            throw new BackendUnavailableException($url, 'HTTP ' . $res->status());
        }

        $data = $res->json();

        if ($shouldMemoize) {
            self::$memo[$normalizedPath] = $data;
        }

        return $data;
    }

    public static function post(string $path, array $payload = []): array
    {
        $normalizedPath = trim($path, '/');
        $url = self::baseUrl() . '/' . $normalizedPath;

        try {
            $res = Http::timeout(30)
                ->withHeaders(self::buildHeaders())
                ->acceptJson()
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            throw new BackendUnavailableException($url, 'Connection refused / port 8001 tidak aktif');
        } catch (\Throwable $e) {
            throw new BackendUnavailableException($url, $e->getMessage());
        }

        if ($res->status() === 403) {
            abort(403, $res->json('message') ?? 'Akses ditolak oleh Backend API.');
        }

        if ($res->status() === 404) {
            abort(404, $res->json('message') ?? 'Data tidak ditemukan di Backend API.');
        }

        if ($res->status() === 429) {
            abort(429, $res->json('message') ?? 'Terlalu banyak permintaan. Silakan coba lagi sebentar.');
        }

        if ($res->status() === 422) {
            throw ValidationException::withMessages(
                $res->json('errors') ?? ['api' => [$res->json('message') ?? 'Permintaan ditolak oleh Backend API.']]
            );
        }

        if (! $res->successful() || ! is_array($res->json())) {
            throw new BackendUnavailableException($url, 'HTTP ' . $res->status());
        }

        // Invalidate dashboard/overview memo after any mutation
        unset(self::$memo['dashboard/overview']);

        return $res->json();
    }
}
