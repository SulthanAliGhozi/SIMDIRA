<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiDocsAccessible
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment(['local', 'testing'])) {
            return $next($request);
        }

        $expected = (string) config('simdira.internal_api_key', '');
        $provided = (string) $request->header('X-Internal-Api-Key', '');

        if ($expected !== '' && $provided !== '' && hash_equals($expected, $provided)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Dokumentasi API hanya tersedia di lingkungan pengembangan atau dengan X-Internal-Api-Key yang valid.',
        ], 403);
    }
}
