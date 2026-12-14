<?php

namespace App\Http\Middleware;

use App\Services\BackendApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackendApiOnline
{
    /**
     * Strictly verify Backend REST API (Port 8001) is online before rendering any protected view/data.
     * Successful health checks are cached briefly (10s) to avoid overloading :8001 during Filament polling,
     * while any failure throws BackendUnavailableException (HTTP 502) immediately without caching.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Cache::remember('simdira_backend_health_ok', 10, static function (): bool {
            BackendApiClient::assertHealthy();

            return true;
        });

        return $next($request);
    }
}
