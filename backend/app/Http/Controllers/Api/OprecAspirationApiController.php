<?php

namespace App\Http\Controllers\Api;

use App\Events\AspirationSubmitted;
use App\Events\OprecStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\Division;
use App\Models\OprecApplication;
use App\Models\OprecBatch;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\GeminiAiService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OprecAspirationApiController extends Controller
{
    public function oprecInfo()
    {
        $cabinet = Cabinet::active();

        $batches = OprecBatch::with(['picDivision', 'picUser', 'event'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (OprecBatch $b) => $b->is_open)
            ->map(function (OprecBatch $b) {
                $audience = $b->audience ?? 'semua_mahasiswa';

                return [
                    'id' => $b->id,
                    'title' => $b->title,
                    'slug' => $b->slug,
                    'description' => $b->description,
                    'requirements' => $b->requirements,
                    'oprec_type' => $b->oprec_type ?? 'pengurus',
                    'audience' => $audience,
                    'audience_label' => $audience === 'khusus_pengurus'
                        ? 'Khusus Pengurus Aktif'
                        : 'Terbuka untuk Semua Mahasiswa',
                    'pic_division_name' => $b->picDivision?->name,
                    'pic_user_name' => $b->picUser?->name,
                    'event_title' => $b->event?->title,
                    'committee_divisions' => $b->committee_divisions ?? [],
                    'start_label' => $b->start_date->translatedFormat('d M Y'),
                    'end_label' => $b->end_date->translatedFormat('d M Y'),
                    'is_open' => $b->is_open,
                ];
            })
            ->values();

        $divisions = Division::whereIn('unit_type', ['biro', 'departemen'])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'code']);

        return response()->json([
            'batches' => $batches,
            'batch' => $batches->first(),
            'divisions' => $divisions,
        ]);
    }

    public function submitOprec(Request $request)
    {
        $base = $request->validate([
            'oprec_batch_id' => 'required|integer|exists:oprec_batches,id',
            'user_id' => 'required|integer|exists:users,id',
            'name' => 'required|string|max:120',
            'nim' => 'required|string|max:30',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
            'motivation' => 'required|string|max:1000',
            'cv_path' => 'nullable|string|max:255',
            'ktm_path' => 'nullable|string|max:255',
        ]);

        $batch = OprecBatch::findOrFail($base['oprec_batch_id']);
        if (! $batch->is_open) {
            return response()->json([
                'message' => 'Gelombang Open Recruitment ini sudah tidak aktif atau masa pendaftaran berakhir.',
                'errors' => ['oprec_batch_id' => ['Gelombang Open Recruitment ini sudah ditutup.']],
            ], 422);
        }

        $user = User::with('roles')->findOrFail($base['user_id']);
        if ($batch->audience === 'khusus_pengurus' && ! $user->hasAnyRole(AuthApiController::PENGURUS_ROLES)) {
            return response()->json([
                'message' => 'Gelombang Open Recruitment ini khusus untuk pengurus aktif HIMADIRA.',
                'errors' => ['oprec_batch_id' => ['Gelombang ini hanya terbuka untuk pengurus aktif HIMADIRA.']],
            ], 422);
        }

        $normalizedNim = trim($base['nim']);
        $duplicate = OprecApplication::where('oprec_batch_id', $batch->id)
            ->where(function ($q) use ($user, $normalizedNim) {
                $q->where('user_id', $user->id)
                    ->orWhere('nim', $normalizedNim);
            })
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Anda atau NIM ini sudah mendaftar pada gelombang Open Recruitment tersebut.',
                'errors' => ['nim' => ['Anda atau NIM ini sudah terdaftar pada gelombang Oprec ini.']],
            ], 422);
        }

        $firstDivisionId = null;
        $secondDivisionId = null;
        $committeeChoice = null;

        if (($batch->oprec_type ?? 'pengurus') === 'kepanitiaan') {
            $allowedChoices = array_values(array_filter((array) ($batch->committee_divisions ?? [])));
            $choiceRules = ['required', 'string', 'max:120'];
            if (! empty($allowedChoices)) {
                $choiceRules[] = Rule::in($allowedChoices);
            }
            $extra = $request->validate([
                'committee_division_choice' => $choiceRules,
            ], [
                'committee_division_choice.required' => 'Silakan pilih divisi kepanitiaan yang diminati.',
                'committee_division_choice.in' => 'Divisi kepanitiaan yang dipilih tidak tersedia pada gelombang ini.',
            ]);
            $committeeChoice = trim($extra['committee_division_choice']);
        } else {
            $divRule = Rule::exists('divisions', 'id')->whereIn('unit_type', ['biro', 'departemen']);
            $extra = $request->validate([
                'first_division_id' => ['required', $divRule],
                'second_division_id' => ['nullable', $divRule, 'different:first_division_id'],
            ], [
                'first_division_id.required' => 'Silakan pilih Biro/Departemen pilihan pertama.',
                'first_division_id.exists' => 'Pilihan divisi harus berupa Biro atau Departemen.',
            ]);
            $firstDivisionId = $extra['first_division_id'];
            $secondDivisionId = $extra['second_division_id'] ?? null;
        }

        try {
            $app = OprecApplication::create([
                'oprec_batch_id' => $batch->id,
                'user_id' => $user->id,
                'name' => trim($base['name']),
                'nim' => $normalizedNim,
                'email' => strtolower(trim($base['email'])),
                'phone' => trim($base['phone']),
                'first_division_id' => $firstDivisionId,
                'second_division_id' => $secondDivisionId,
                'committee_division_choice' => $committeeChoice,
                'motivation' => $base['motivation'],
                'cv_path' => $base['cv_path'] ?? null,
                'ktm_path' => $base['ktm_path'] ?? null,
                'status' => 'submitted',
            ]);
        } catch (QueryException) {
            return response()->json([
                'message' => 'Anda atau NIM ini sudah mendaftar pada gelombang Open Recruitment tersebut.',
                'errors' => ['nim' => ['Anda atau NIM ini sudah terdaftar pada gelombang Oprec ini.']],
            ], 422);
        }

        return response()->json(['application_code' => $app->application_code], 201);
    }

    public function checkOprec(Request $request, string $code)
    {
        $trimmed = trim($code);
        $requesterUserId = (int) $request->query('requester_user_id', 0);

        $app = OprecApplication::with(['batch.picUser', 'batch.picDivision', 'firstDivision', 'acceptedDivision'])
            ->where('application_code', strtoupper($trimmed))
            ->latest()
            ->first();

        // Hanya izinkan pencarian lewat NIM bila requester_user_id cocok dengan pemilik lamaran
        if (! $app && $requesterUserId > 0) {
            $app = OprecApplication::with(['batch.picUser', 'batch.picDivision', 'firstDivision', 'acceptedDivision'])
                ->where('user_id', $requesterUserId)
                ->where('nim', $trimmed)
                ->latest()
                ->first();
        }

        if (! $app) {
            return response()->json(['application' => null]);
        }

        return response()->json([
            'application' => [
                'application_code' => $app->application_code,
                'name' => $app->name,
                'nim' => $app->nim,
                'batch_title' => $app->batch?->title,
                'oprec_type' => $app->batch?->oprec_type ?? 'pengurus',
                'committee_division_choice' => $app->committee_division_choice,
                'pic_user_name' => $app->batch?->picUser?->name,
                'pic_division_name' => $app->batch?->picDivision?->name,
                'first_division' => $app->firstDivision?->name,
                'accepted_division' => $app->acceptedDivision?->name,
                'status' => $app->status,
            ],
        ]);
    }

    public function promoteOprec(int $id)
    {
        $record = OprecApplication::with('batch')->findOrFail($id);
        if (($record->batch?->oprec_type ?? 'pengurus') !== 'pengurus') {
            return response()->json(['message' => 'Promosi menjadi pengurus hanya berlaku untuk Oprec Pengurus/Staf Muda.'], 422);
        }

        if ($record->status !== 'accepted') {
            return response()->json(['message' => 'Pelamar belum berstatus accepted.'], 422);
        }

        if ($record->promoted_user_id !== null) {
            return response()->json([
                'message' => 'Pelamar ini sudah pernah dipromosikan menjadi pengurus aktif.',
                'user_id' => $record->promoted_user_id,
            ], 422);
        }

        $plainPassword = 'Hima' . Str::random(6) . '!';
        $emailLower = strtolower(trim($record->email));
        $existingUser = ($record->user_id ? User::find($record->user_id) : null)
            ?? User::whereRaw('LOWER(email) = ?', [$emailLower])->first()
            ?? User::where('nim', trim((string) $record->nim))->first();

        $higherRoles = ['super_admin', 'pimpinan', 'kepala_biro', 'biro_adkeu', 'biro_mo', 'biro_minfo', 'ketua_departemen', 'wakil_departemen'];

        if ($existingUser) {
            $updates = ['is_active' => true];
            $targetDivisionId = $record->accepted_division_id ?? $record->first_division_id;
            if ($targetDivisionId && ! $existingUser->hasAnyRole($higherRoles)) {
                $updates['division_id'] = $targetDivisionId;
            }
            if (! $existingUser->hasAnyRole($higherRoles) && (blank($existingUser->position) || str_contains(strtolower((string) $existingUser->position), 'mahasiswa'))) {
                $updates['position'] = 'Staf Muda';
            }
            $existingUser->update($updates);
            $user = $existingUser;
            $mailPassword = null;
            $responsePasswordLabel = '(menggunakan kata sandi akun mahasiswa yang sudah terdaftar)';
        } else {
            $baseUsername = strtolower(preg_replace('/[^a-z0-9._-]/i', '', strstr($emailLower, '@', true) ?: 'pengurus')) ?: 'pengurus';
            $username = $baseUsername;
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $suffix++;
            }

            $user = User::create([
                'name' => $record->name,
                'username' => $username,
                'nim' => $record->nim,
                'email' => $emailLower,
                'phone' => $record->phone,
                'password' => Hash::make($plainPassword),
                'division_id' => $record->accepted_division_id ?? $record->first_division_id,
                'position' => 'Staf Muda',
                'is_active' => true,
            ]);
            $mailPassword = $plainPassword;
            $responsePasswordLabel = $plainPassword;
        }

        if ($user->hasRole('mahasiswa')) {
            $user->removeRole('mahasiswa');
        }
        if (! $user->hasAnyRole($higherRoles)) {
            $user->assignRole('pengurus');
        }
        $record->update(['promoted_user_id' => $user->id]);
        OprecStatusUpdated::dispatch($record, $mailPassword);

        return response()->json([
            'user_id' => $user->id,
            'initial_password' => $responsePasswordLabel,
        ]);
    }

    public function aspirations(Request $request)
    {
        $code = trim((string) $request->string('code'));
        $trackedModel = $code !== '' ? Aspiration::where('ticket_code', strtoupper($code))->first() : null;
        $recentResolved = Aspiration::where('status', 'resolved')
            ->latest('responded_at')
            ->limit(4)
            ->get()
            ->map(fn (Aspiration $asp) => $this->serializePublicAspiration($asp))
            ->values();

        return response()->json([
            'tracked' => $trackedModel ? $this->serializePublicAspiration($trackedModel) : null,
            'recent_resolved' => $recentResolved,
        ]);
    }

    public function submitAspiration(Request $request)
    {
        $validated = $request->validate([
            'is_anonymous' => 'nullable|boolean',
            'sender_name' => 'nullable|string|max:120',
            'sender_email' => 'nullable|email|max:120',
            'title' => 'required|string|max:180',
            'content' => 'required|string|max:2000',
        ]);

        $isAnon = (bool) ($validated['is_anonymous'] ?? false);
        $aspiration = Aspiration::create([
            'is_anonymous' => $isAnon,
            'sender_name' => $isAnon ? null : ($validated['sender_name'] ?? 'Mahasiswa HIMADIRA'),
            'sender_email' => $isAnon ? null : ($validated['sender_email'] ?? null),
            'title' => $validated['title'],
            'content' => $validated['content'],
            'status' => 'received',
        ]);

        AspirationSubmitted::dispatch($aspiration);

        AdminNotificationService::notifyRoles(
            ['super_admin', 'pimpinan', 'ketua_departemen', 'wakil_departemen'],
            'Laporan Lapor Dira Baru',
            "[{$aspiration->ticket_code}] {$aspiration->title}",
            'warning',
            '/admin/aspirations',
            'Buka Lapor Dira'
        );

        return response()->json(['ticket_code' => $aspiration->ticket_code], 201);
    }

    public function aiAnalyzeAspiration(int $id)
    {
        $record = Aspiration::findOrFail($id);
        $res = app(GeminiAiService::class)->analyzeAspiration($record->title, $record->content);
        $record->update([
            'ai_category' => $res['category'],
            'ai_sentiment' => $res['sentiment'],
            'ai_urgency' => $res['urgency'],
        ]);

        return response()->json($res);
    }

    protected function serializePublicAspiration(Aspiration $asp): array
    {
        return [
            'id' => $asp->id,
            'ticket_code' => $asp->ticket_code,
            'is_anonymous' => (bool) $asp->is_anonymous,
            'sender_name' => $asp->is_anonymous ? 'Anonim' : ($asp->sender_name ?: 'Mahasiswa HIMADIRA'),
            'title' => $asp->title,
            'content' => $asp->content,
            'ai_category' => $asp->ai_category,
            'ai_sentiment' => $asp->ai_sentiment,
            'ai_urgency' => $asp->ai_urgency,
            'status' => $asp->status,
            'official_response' => $asp->official_response,
            'responded_at' => $asp->responded_at?->toIso8601String(),
            'created_at' => $asp->created_at?->toIso8601String(),
        ];
    }
}
