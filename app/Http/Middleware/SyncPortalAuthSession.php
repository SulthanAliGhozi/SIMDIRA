<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SyncPortalAuthSession
{
    public const PENGURUS_ROLES = [
        'super_admin',
        'pimpinan',
        'kepala_biro',
        'biro_adkeu',
        'biro_mo',
        'biro_minfo',
        'ketua_departemen',
        'wakil_departemen',
        'pengurus',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*') || $request->header('X-Simdira-Prefetch')) {
            return $next($request);
        }

        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();
                $request->session()->forget('portal_user');
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $next($request);
            }

            $cachedId = session('portal_user.id');
            $syncedAt = (int) session('portal_user.synced_at', 0);

            if ($cachedId === $user->id && $syncedAt > 0 && (now()->timestamp - $syncedAt) < 60) {
                return $next($request);
            }

            $user->loadMissing(['division', 'roles']);

            session([
                'portal_user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'nim' => $user->nim,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar,
                    'position' => $user->position,
                    'division_name' => $user->division?->name,
                    'division_code' => $user->division?->code,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'is_pengurus' => $user->hasAnyRole(self::PENGURUS_ROLES),
                    'created_label' => $user->created_at?->translatedFormat('d M Y'),
                    'synced_at' => now()->timestamp,
                ],
            ]);
        }

        return $next($request);
    }
}
