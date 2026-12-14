<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('simdira.internal_api_key', '');
        $provided = (string) $request->header('X-Internal-Api-Key', '');

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized: X-Internal-Api-Key tidak valid atau tidak ditemukan.',
            ], 401);
        }

        $actorHeader = $request->header('X-Actor-User-Id');
        if ($actorHeader !== null && ctype_digit((string) $actorHeader)) {
            $actorId = (int) $actorHeader;
            if ($actorId > 0) {
                $user = User::find($actorId);
                if ($user) {
                    $request->attributes->set('actor_user', $user);
                    auth()->setUser($user);
                }
            }
        }

        return $next($request);
    }
}
