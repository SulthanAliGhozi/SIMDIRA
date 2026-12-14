<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\CashDue;
use App\Models\ElectionVote;
use App\Models\EventRegistration;
use App\Models\InventoryLoan;
use App\Models\MeetingAttendance;
use App\Models\MerchandiseOrder;
use App\Models\OprecApplication;
use App\Models\User;
use App\Services\BrevoEmailService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthApiController extends Controller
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

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'nullable|string|max:60|alpha_dash|unique:users,username',
            'nim' => 'required|string|max:30|unique:users,nim',
            'email' => 'required|email|max:120|unique:users,email',
            'phone' => 'required|string|max:25',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'username.unique' => 'Username ini sudah digunakan.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'nim.unique' => 'NIM ini sudah terdaftar di SIMDIRA.',
            'email.unique' => 'Email ini sudah terdaftar di SIMDIRA.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $emailLower = strtolower(trim($validated['email']));
        $username = strtolower(trim((string) ($validated['username'] ?? '')));
        if ($username === '') {
            $base = strtolower(preg_replace('/[^a-z0-9._-]/i', '', strstr($emailLower, '@', true) ?: 'user'));
            $username = $base ?: 'user';
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = ($base ?: 'user') . $suffix++;
            }
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'nim' => trim($validated['nim']),
            'email' => $emailLower,
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
            'division_id' => null,
            'position' => 'Mahasiswa D3 RPLA',
            'is_active' => true,
        ]);

        $user->assignRole('mahasiswa');
        $user->load(['division', 'roles']);

        return response()->json([
            'message' => 'Pendaftaran akun mahasiswa berhasil.',
            'user' => $this->serializeUser($user),
        ], 201);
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

        $identifier = strtolower($validated['login']);
        $failKey = 'api-login-fail:' . $identifier . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($failKey, 5)) {
            $seconds = RateLimiter::availableIn($failKey);

            return response()->json([
                'message' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
                'errors' => [
                    'login' => ["Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik."],
                ],
            ], 422);
        }

        $user = User::with(['division', 'roles'])
            ->where(function ($q) use ($identifier) {
                $q->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereRaw('LOWER(username) = ?', [$identifier]);
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($failKey, 60);

            return response()->json([
                'message' => 'Email/username atau kata sandi tidak sesuai.',
                'errors' => [
                    'login' => ['Email/username atau kata sandi tidak sesuai.'],
                    'email' => ['Email/username atau kata sandi tidak sesuai.'],
                ],
            ], 422);
        }

        RateLimiter::clear($failKey);

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda sedang nonaktif. Hubungi Biro MO HIMADIRA.',
                'errors' => [
                    'login' => ['Akun Anda sedang nonaktif. Hubungi Biro MO HIMADIRA.'],
                    'email' => ['Akun Anda sedang nonaktif. Hubungi Biro MO HIMADIRA.'],
                ],
            ], 422);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => $this->serializeUser($user),
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:120',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $emailLower = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$emailLower])
            ->where('is_active', true)
            ->first();

        $response = [
            'message' => 'Jika email terdaftar di SIMDIRA, tautan pengaturan ulang kata sandi telah dikirim ke email Anda.',
        ];

        if ($user) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => strtolower($user->email)],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
            $resetUrl = "{$frontendUrl}/reset-password?token=" . urlencode($plainToken)
                . '&email=' . urlencode(strtolower($user->email));

            $safeName = e($user->name);
            $safeUrl = e($resetUrl);
            $html = "<h2>Permintaan Reset Kata Sandi - SIMDIRA</h2>"
                . "<p>Halo <strong>{$safeName}</strong>,</p>"
                . "<p>Kami menerima permintaan untuk mengatur ulang kata sandi akun SIMDIRA Anda. Tautan ini berlaku selama <strong>60 menit</strong>.</p>"
                . "<p><a href=\"{$safeUrl}\">Klik di sini untuk mengatur ulang kata sandi</a></p>"
                . "<p>Jika tombol tidak dapat diklik, salin tautan berikut ke browser Anda:<br>{$safeUrl}</p>"
                . "<p>Abaikan email ini apabila Anda tidak meminta pengaturan ulang kata sandi.</p>";

            app(BrevoEmailService::class)->send(
                $user->email,
                $user->name,
                '[SIMDIRA] Reset Kata Sandi Akun Anda',
                $html
            );

            if (app()->isLocal() && blank(config('simdira.brevo.api_key'))) {
                $response['dev_reset_url'] = $resetUrl;
            }
        }

        return response()->json($response);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:120',
            'token' => 'required|string|max:255',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $emailLower = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $emailLower)->first();

        if (! $record || ! Hash::check($validated['token'], (string) $record->token)) {
            return response()->json([
                'message' => 'Token reset kata sandi tidak valid atau sudah digunakan.',
                'errors' => ['token' => ['Token reset kata sandi tidak valid.']],
            ], 422);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $emailLower)->delete();

            return response()->json([
                'message' => 'Token reset kata sandi sudah kedaluwarsa. Silakan ajukan permintaan baru.',
                'errors' => ['token' => ['Token reset kata sandi sudah kedaluwarsa.']],
            ], 422);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$emailLower])->where('is_active', true)->first();
        if (! $user) {
            return response()->json([
                'message' => 'Akun pengguna tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        DB::table('password_reset_tokens')->where('email', $emailLower)->delete();

        return response()->json([
            'message' => 'Kata sandi Anda berhasil diperbarui. Silakan masuk dengan kata sandi baru.',
        ]);
    }

    public function profile(int $userId)
    {
        $user = User::with(['division', 'roles'])->findOrFail($userId);
        $isPengurus = $user->hasAnyRole(self::PENGURUS_ROLES);

        $tickets = EventRegistration::with('event')
            ->where(function ($q) use ($user) {
                $q->where('email', $user->email);
                if (filled($user->nim)) {
                    $q->orWhere('nim', $user->nim);
                }
            })
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (EventRegistration $r) => [
                'registration_code' => $r->registration_code,
                'event_title' => $r->event?->title ?? 'Event HIMADIRA',
                'event_start_label' => $r->event?->start_at?->translatedFormat('d M Y, H:i'),
                'amount_paid' => $r->amount_paid,
                'payment_status' => $r->payment_status,
                'is_attended' => (bool) $r->is_attended,
                'certificate_code' => $r->certificate_code,
            ])
            ->values();

        $oprecs = OprecApplication::with(['batch', 'firstDivision', 'acceptedDivision'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('email', $user->email);
                if (filled($user->nim)) {
                    $q->orWhere('nim', $user->nim);
                }
            })
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (OprecApplication $a) => [
                'application_code' => $a->application_code,
                'batch_title' => $a->batch?->title ?? 'Open Recruitment',
                'oprec_type' => $a->batch?->oprec_type ?? 'pengurus',
                'choice' => $a->committee_division_choice ?: ($a->firstDivision?->name ?? '-'),
                'accepted_division' => $a->acceptedDivision?->name,
                'status' => $a->status,
                'submitted_label' => $a->created_at?->translatedFormat('d M Y'),
            ])
            ->values();

        $loans = InventoryLoan::with('inventory')
            ->where('email', $user->email)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (InventoryLoan $l) => [
                'id' => $l->id,
                'loan_code' => $l->loan_code,
                'inventory_name' => $l->inventory?->name ?? 'Inventaris',
                'quantity' => $l->quantity,
                'loan_date_label' => $l->loan_date?->translatedFormat('d M Y'),
                'return_date_label' => $l->expected_return_date?->translatedFormat('d M Y'),
                'status' => $l->status,
            ])
            ->values();

        $aspirations = Aspiration::where('sender_email', $user->email)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Aspiration $asp) => [
                'ticket_code' => $asp->ticket_code,
                'title' => $asp->title,
                'status' => $asp->status,
                'ai_category' => $asp->ai_category,
                'ai_urgency' => $asp->ai_urgency,
                'is_anonymous' => (bool) $asp->is_anonymous,
                'official_response' => $asp->official_response,
                'created_label' => $asp->created_at?->translatedFormat('d M Y'),
            ])
            ->values();

        $storeOrders = MerchandiseOrder::with('product')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereRaw('LOWER(buyer_email) = ?', [strtolower($user->email)]);
                if (filled($user->nim)) {
                    $q->orWhere('buyer_nim', $user->nim);
                }
            })
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (MerchandiseOrder $o) => [
                'order_code' => $o->order_code,
                'product_name' => $o->product?->name ?? 'Merchandise HIMADIRA',
                'size' => $o->size,
                'quantity' => $o->quantity,
                'total_amount' => $o->total_amount,
                'payment_status' => $o->payment_status,
                'order_status' => $o->order_status,
                'created_label' => $o->created_at?->translatedFormat('d M Y, H:i'),
            ])
            ->values();

        $pemiraVotes = ElectionVote::with('election')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (filled($user->nim)) {
                    $q->orWhere('voter_nim', $user->nim);
                }
            })
            ->latest('voted_at')
            ->limit(10)
            ->get()
            ->map(fn (ElectionVote $v) => [
                'election_title' => $v->election?->title ?? 'Pemira HIMADIRA',
                'receipt_code' => $v->receipt_code,
                'voter_unit' => $v->voter_unit,
                'voted_at_label' => $v->voted_at?->translatedFormat('d M Y, H:i'),
            ])
            ->values();

        $attendances = collect();
        $cashDues = collect();
        if ($isPengurus) {
            $attendances = MeetingAttendance::with('meeting')
                ->where('user_id', $user->id)
                ->latest('checked_in_at')
                ->limit(10)
                ->get()
                ->map(fn (MeetingAttendance $att) => [
                    'meeting_title' => $att->meeting?->title ?? 'Rapat Internal',
                    'status' => $att->status,
                    'checked_in_label' => $att->checked_in_at?->translatedFormat('d M Y, H:i'),
                    'notes' => $att->notes,
                ])
                ->values();

            $cashDues = CashDue::where('user_id', $user->id)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->limit(12)
                ->get()
                ->map(fn (CashDue $due) => [
                    'id' => $due->id,
                    'period_label' => $due->period_label,
                    'amount' => $due->amount,
                    'status' => $due->status,
                    'paid_label' => $due->paid_at?->translatedFormat('d M Y'),
                ])
                ->values();
        }

        return response()->json([
            'user' => $this->serializeUser($user),
            'stats' => [
                'tickets' => $tickets->count(),
                'oprecs' => $oprecs->count(),
                'loans' => $loans->count(),
                'aspirations' => $aspirations->count(),
                'store_orders' => $storeOrders->count(),
                'pemira_votes' => $pemiraVotes->count(),
                'attendance_rate' => $isPengurus ? $user->attendance_rate : null,
                'unpaid_dues' => $isPengurus ? $cashDues->where('status', '!=', 'paid')->count() : null,
            ],
            'my_tickets' => $tickets,
            'my_oprecs' => $oprecs,
            'my_loans' => $loans,
            'my_aspirations' => $aspirations,
            'store_orders' => $storeOrders,
            'pemira_votes' => $pemiraVotes,
            'my_attendances' => $attendances,
            'my_cash_dues' => $cashDues,
        ]);
    }

    public function updateProfile(Request $request, int $userId)
    {
        $user = User::with(['division', 'roles'])->findOrFail($userId);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'nullable|string|max:60|regex:/^[a-zA-Z0-9._-]+$/|unique:users,username,' . $user->id,
            'phone' => 'required|string|max:25',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
        ], [
            'username.unique' => 'Username ini sudah digunakan akun lain.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $updates = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ];

        if (filled($validated['username'] ?? null)) {
            $updates['username'] = strtolower(trim((string) $validated['username']));
        }

        if (filled($validated['new_password'] ?? null)) {
            if (blank($validated['current_password'] ?? null) || ! Hash::check((string) $validated['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'Kata sandi saat ini tidak sesuai.',
                    'errors' => [
                        'current_password' => ['Kata sandi saat ini tidak sesuai.'],
                    ],
                ], 422);
            }
            $updates['password'] = Hash::make((string) $validated['new_password']);
        }

        $user->update($updates);
        $user->refresh()->load(['division', 'roles']);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $this->serializeUser($user),
        ]);
    }

    protected function serializeUser(User $user): array
    {
        return [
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
        ];
    }
}
