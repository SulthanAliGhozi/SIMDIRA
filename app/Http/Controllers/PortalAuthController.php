<?php

namespace App\Http\Controllers;

use App\Services\BackendApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PortalAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        BackendApiClient::assertHealthy();

        if (session()->has('portal_user')) {
            return redirect($this->sanitizeRedirect($request->query('redirect', '/')));
        }

        return view('portal.login', [
            'redirect' => $this->sanitizeRedirect($request->query('redirect', '/')),
        ]);
    }

    public function login(Request $request)
    {
        $rawIdentifier = (string) ($request->input('login') ?? $request->input('email') ?? '');
        $request->merge(['login' => trim($rawIdentifier)]);

        $validated = $request->validate([
            'login' => 'required|string|max:120',
            'password' => 'required|string',
        ], [
            'login.required' => 'Email atau username wajib diisi.',
        ]);

        // Rate limit HANYA pada percobaan login GAGAL (bukan login berhasil saat user tes login-logout)
        $throttleKey = 'portal-login-fail:' . strtolower($validated['login']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan kata sandi salah. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        try {
            $res = BackendApiClient::post('auth/login', [
                'login' => $validated['login'],
                'password' => $validated['password'],
            ]);
        } catch (ValidationException $e) {
            RateLimiter::hit($throttleKey, 60);
            throw $e;
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        session(['portal_user' => array_merge($res['user'], ['synced_at' => now()->timestamp])]);

        // Single Sign-On: jika akun pengurus login dari Portal, sinkronkan juga ke guard Filament (/admin)
        if (! empty($res['user']['is_pengurus']) && ! empty($res['user']['id'])) {
            Auth::guard('web')->loginUsingId((int) $res['user']['id']);
        } else {
            Auth::guard('web')->logout();
        }

        $target = $this->sanitizeRedirect($request->input('redirect', '/'));

        return redirect($target)->with('success', 'Selamat datang kembali, ' . ($res['user']['name'] ?? 'Pengguna') . '!');
    }

    public function showRegister(Request $request)
    {
        BackendApiClient::assertHealthy();

        if (session()->has('portal_user')) {
            return redirect($this->sanitizeRedirect($request->query('redirect', '/')));
        }

        return view('portal.register', [
            'redirect' => $this->sanitizeRedirect($request->query('redirect', '/')),
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'nim' => 'required|string|max:30',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $res = BackendApiClient::post('auth/register', [
            'name' => $validated['name'],
            'nim' => $validated['nim'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
        ]);

        $request->session()->regenerate();
        session(['portal_user' => array_merge($res['user'], ['synced_at' => now()->timestamp])]);

        // Single Sign-On: jika akun pengurus login dari Portal, sinkronkan juga ke guard Filament (/admin)
        if (! empty($res['user']['is_pengurus']) && ! empty($res['user']['id'])) {
            Auth::guard('web')->loginUsingId((int) $res['user']['id']);
        } else {
            Auth::guard('web')->logout();
        }

        $target = $this->sanitizeRedirect($request->input('redirect', '/'));

        return redirect($target)->with('success', 'Akun berhasil dibuat! Selamat datang, ' . ($res['user']['name'] ?? 'Mahasiswa') . '.');
    }

    public function showForgotPassword()
    {
        BackendApiClient::assertHealthy();

        return view('portal.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:120',
        ], [
            'email.required' => 'Alamat email akun wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $res = BackendApiClient::post('auth/forgot-password', [
            'email' => strtolower(trim($validated['email'])),
        ]);

        return back()->with('success', $res['message'] ?? 'Jika email terdaftar, tautan pengaturan ulang kata sandi telah dikirim ke kotak masuk Anda.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        BackendApiClient::assertHealthy();

        return view('portal.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:120',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $res = BackendApiClient::post('auth/reset-password', [
            'token' => $validated['token'],
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
        ]);

        return redirect()->route('portal.login')
            ->with('success', $res['message'] ?? 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    public function logout(Request $request)
    {
        $redirectTarget = $this->sanitizeRedirect($request->input('redirect', $request->query('redirect', '/')));

        Auth::guard('web')->logout();
        $request->session()->forget('portal_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirectTarget)->with('success', 'Anda berhasil keluar dari akun SIMDIRA.');
    }

    public function profile()
    {
        $sessionUser = session('portal_user');
        if (empty($sessionUser['id'])) {
            return redirect()->route('portal.login', ['redirect' => '/profil'])
                ->with('error', 'Silakan masuk terlebih dahulu untuk melihat profil Anda.');
        }

        $data = BackendApiClient::get('auth/profile/' . (int) $sessionUser['id']);
        $portalUser = $data['user'] ?? $sessionUser;

        if (! empty($data['user'])) {
            session(['portal_user' => array_merge($data['user'], ['synced_at' => now()->timestamp])]);

            if (! empty($data['user']['is_pengurus']) && ! Auth::guard('web')->check() && ! empty($data['user']['id'])) {
                Auth::guard('web')->loginUsingId((int) $data['user']['id']);
            }
        }

        return view('portal.profile', [
            'user' => $portalUser,
            'stats' => $data['stats'] ?? [],
            'myTickets' => $data['my_tickets'] ?? [],
            'myOprecs' => $data['my_oprecs'] ?? [],
            'myLoans' => $data['my_loans'] ?? [],
            'myAspirations' => $data['my_aspirations'] ?? [],
            'myAttendances' => $data['my_attendances'] ?? [],
            'myCashDues' => $data['my_cash_dues'] ?? [],
            'myStoreOrders' => $data['my_store_orders'] ?? [],
            'myVotes' => $data['my_votes'] ?? [],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $sessionUser = session('portal_user');
        if (empty($sessionUser['id'])) {
            return redirect()->route('portal.login', ['redirect' => '/profil']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'nullable|string|max:60|regex:/^[a-zA-Z0-9._-]+$/',
            'phone' => 'required|string|max:25',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $res = BackendApiClient::post('auth/profile/' . (int) $sessionUser['id'], [
            'name' => $validated['name'],
            'username' => $validated['username'] ?? null,
            'phone' => $validated['phone'],
            'current_password' => $validated['current_password'] ?? null,
            'new_password' => $validated['new_password'] ?? null,
            'new_password_confirmation' => $request->input('new_password_confirmation'),
        ]);

        if (! empty($res['user'])) {
            session(['portal_user' => array_merge($res['user'], ['synced_at' => now()->timestamp])]);
        }

        return redirect()->route('portal.profile')->with('success', $res['message'] ?? 'Profil berhasil diperbarui.');
    }

    protected function sanitizeRedirect(mixed $redirect): string
    {
        $path = is_string($redirect) ? trim($redirect) : '/';
        if ($path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return '/';
        }

        return $path;
    }
}
