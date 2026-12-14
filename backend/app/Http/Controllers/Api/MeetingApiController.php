<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\User;
use App\Services\GeminiAiService;
use Illuminate\Http\Request;

class MeetingApiController extends Controller
{
    public function active(Request $request)
    {
        $userId = $request->query('user_id') ? (int) $request->query('user_id') : null;
        $cabinet = Cabinet::active();

        $meetingModels = Meeting::with(['creator.division'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where(function ($q) {
                $q->where('attendance_expires_at', '>=', now())
                    ->orWhere(function ($eq) {
                        $eq->whereNull('attendance_expires_at')
                            ->where('end_at', '>=', now()->subHour());
                    });
            })
            ->orderBy('start_at')
            ->get();

        $checkedInIds = collect();
        if ($userId && $userId > 0 && $meetingModels->isNotEmpty()) {
            $checkedInIds = MeetingAttendance::where('user_id', $userId)
                ->whereIn('meeting_id', $meetingModels->pluck('id'))
                ->pluck('meeting_id')
                ->flip();
        }

        $meetings = $meetingModels->map(function (Meeting $m) use ($userId, $checkedInIds) {
            $expiresAt = $m->attendance_expires_at ?? $m->end_at?->copy()->addHour();
            $item = [
                'id' => $m->id,
                'title' => $m->title,
                'division_name' => $m->creator?->division?->name ?? 'HIMADIRA',
                'location' => $m->location,
                'start_label' => $m->start_at?->translatedFormat('d M Y H:i'),
                'expires_label' => $expiresAt?->translatedFormat('d M Y H:i'),
            ];

            if ($userId && $userId > 0) {
                $item['already_checked_in'] = $checkedInIds->has($m->id);
            }

            return $item;
        })->values();

        return response()->json(['meetings' => $meetings]);
    }

    public function submitAttendance(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'nim' => 'required_without:user_id|nullable|string|max:30',
            'attendance_code' => 'required|string|max:30',
            'status' => 'required|in:hadir,izin,sakit',
            'notes' => 'nullable|string|max:255',
        ]);

        $user = ! empty($validated['user_id'])
            ? User::with('roles')->where('id', $validated['user_id'])->where('is_active', true)->first()
            : User::with('roles')->where('nim', trim((string) $validated['nim']))->where('is_active', true)->first();

        if (! $user || ! $user->hasAnyRole(AuthApiController::PENGURUS_ROLES)) {
            return response()->json([
                'message' => 'NIM atau akun ini tidak terdaftar sebagai pengurus aktif HIMADIRA.',
            ], 422);
        }

        $meeting = Meeting::where('attendance_code', strtoupper(trim($validated['attendance_code'])))->first();
        if (! $meeting) {
            return response()->json(['message' => 'Kode presensi rapat tidak ditemukan.'], 422);
        }

        if ($meeting->start_at && now()->lt($meeting->start_at->copy()->subMinutes(30))) {
            return response()->json([
                'message' => 'Presensi baru dibuka 30 menit sebelum rapat dimulai (' . $meeting->start_at->translatedFormat('d M Y, H:i') . ' WIB).',
            ], 422);
        }

        $expiresAt = $meeting->attendance_expires_at ?? $meeting->end_at?->copy()->addHour();
        if ($expiresAt && $expiresAt->isPast()) {
            return response()->json(['message' => 'Sesi presensi untuk rapat ini sudah ditutup.'], 422);
        }

        $existing = MeetingAttendance::where('meeting_id', $meeting->id)
            ->where('user_id', $user->id)
            ->first();
        if ($existing) {
            return response()->json([
                'message' => "Anda sudah tercatat presensi ({$existing->status}) pada rapat \"{$meeting->title}\".",
            ], 422);
        }

        MeetingAttendance::create([
            'meeting_id' => $meeting->id,
            'user_id' => $user->id,
            'status' => $validated['status'],
            'checked_in_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'message' => "Presensi {$user->name} pada rapat \"{$meeting->title}\" berhasil dicatat ({$validated['status']})!",
        ]);
    }

    public function aiSummarize(int $id)
    {
        $meeting = Meeting::findOrFail($id);
        if (blank($meeting->raw_notes)) {
            return response()->json(['message' => 'Catatan mentah rapat masih kosong.'], 422);
        }

        $res = app(GeminiAiService::class)->summarizeMeeting($meeting->title, $meeting->raw_notes);
        $meeting->update([
            'ai_summary' => $res['summary'],
            'action_items' => $res['action_items'],
        ]);

        return response()->json($res);
    }
}
