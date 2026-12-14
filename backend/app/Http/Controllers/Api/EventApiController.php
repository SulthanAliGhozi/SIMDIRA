<?php

namespace App\Http\Controllers\Api;

use App\Events\EventApproved;
use App\Events\EventRegistrationPaid;
use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\MidtransService;
use App\Services\QrCodeService;
use App\Services\ScheduleConflictService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventApiController extends Controller
{
    public function index()
    {
        $cabinet = Cabinet::active();

        $events = Event::with(['division', 'scheduleTag'])
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->whereIn('payment_status', ['free', 'paid', 'pending']),
            ])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('status', 'approved')
            ->whereHas('scheduleTag', fn ($q) => $q->where('is_blackout', false))
            ->orderBy('start_at')
            ->get()
            ->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'slug' => $e->slug,
                'description' => $e->description,
                'location' => $e->location,
                'start_label' => $e->start_at->translatedFormat('d M Y, H:i'),
                'end_label' => $e->end_at->translatedFormat('d M Y, H:i'),
                'quota' => $e->quota,
                'remaining_quota' => $e->remaining_quota,
                'ticket_price' => $e->ticket_price,
                'is_public_registration' => (bool) $e->is_public_registration,
                'division_name' => $e->division?->name ?? 'HIMADIRA',
                'tag_color' => $e->scheduleTag?->color ?? '#2563eb',
            ]);

        return response()->json(['events' => $events]);
    }

    public function show(string $slug)
    {
        $e = Event::with(['division', 'scheduleTag'])
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->whereIn('payment_status', ['free', 'paid', 'pending']),
            ])
            ->where('slug', $slug)
            ->where('status', 'approved')
            ->whereHas('scheduleTag', fn ($q) => $q->where('is_blackout', false))
            ->firstOrFail();

        return response()->json([
            'id' => $e->id,
            'title' => $e->title,
            'slug' => $e->slug,
            'description' => $e->description,
            'location' => $e->location,
            'start_label' => $e->start_at->translatedFormat('d F Y, H:i'),
            'end_label' => $e->end_at->translatedFormat('d F Y, H:i'),
            'quota' => $e->quota,
            'remaining_quota' => $e->remaining_quota,
            'ticket_price' => $e->ticket_price,
            'is_public_registration' => (bool) $e->is_public_registration,
            'division_name' => $e->division?->name ?? 'HIMADIRA',
            'tag_color' => $e->scheduleTag?->color ?? '#2563eb',
        ]);
    }

    public function register(Request $request, string $slug)
    {
        $event = Event::with('scheduleTag')->where('slug', $slug)->where('status', 'approved')->firstOrFail();
        if ($event->scheduleTag?->is_blackout || ! $event->is_public_registration) {
            return response()->json(['message' => 'Pendaftaran publik belum dibuka.'], 403);
        }

        if ($event->end_at && $event->end_at->isPast()) {
            return response()->json([
                'message' => 'Pendaftaran ditutup karena event ini sudah selesai.',
                'errors' => ['event' => ['Event ini sudah berakhir.']],
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'nim' => 'required|string|max:30',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
        ]);

        $nim = trim($validated['nim']);
        $email = strtolower(trim($validated['email']));

        $txResult = DB::transaction(function () use ($event, $validated, $nim, $email) {
            $lockedEvent = Event::lockForUpdate()->findOrFail($event->id);

            // Auto-expire tagihan pending yang sudah melewati batas waktu bayar (2 jam) agar kuota & NIM tidak terkunci selamanya
            EventRegistration::where('event_id', $lockedEvent->id)
                ->where('payment_status', 'pending')
                ->where(function ($q) {
                    $q->where(function ($eq) {
                        $eq->whereNotNull('payment_expires_at')
                            ->where('payment_expires_at', '<', now());
                    })->orWhere(function ($cq) {
                        $cq->whereNull('payment_expires_at')
                            ->where('created_at', '<', now()->subHours(2));
                    });
                })
                ->update(['payment_status' => 'expired']);

            $duplicate = EventRegistration::where('event_id', $lockedEvent->id)
                ->whereIn('payment_status', ['free', 'paid', 'pending'])
                ->where(function ($q) use ($nim, $email) {
                    $q->where('nim', $nim)
                        ->orWhereRaw('LOWER(email) = ?', [$email]);
                })
                ->exists();

            if ($duplicate) {
                return ['status' => 'duplicate'];
            }

            if ($lockedEvent->quota > 0 && $lockedEvent->remaining_quota <= 0) {
                return ['status' => 'full'];
            }

            $isPaid = $lockedEvent->ticket_price > 0;
            $code = 'EVT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            $orderId = $isPaid ? 'ORDER-' . $code : null;

            $reg = EventRegistration::create([
                'event_id' => $lockedEvent->id,
                'registration_code' => $code,
                'name' => trim($validated['name']),
                'nim' => $nim,
                'email' => $email,
                'phone' => trim($validated['phone']),
                'amount_paid' => $lockedEvent->ticket_price,
                'payment_status' => $isPaid ? 'pending' : 'free',
                'payment_expires_at' => $isPaid ? now()->addHours(2) : null,
                'midtrans_order_id' => $orderId,
            ]);

            return ['status' => 'created', 'registration' => $reg];
        });

        if ($txResult['status'] === 'duplicate') {
            return response()->json([
                'message' => 'NIM atau email ini sudah terdaftar aktif pada event tersebut.',
                'errors' => ['nim' => ['NIM atau email sudah terdaftar pada event ini.']],
            ], 422);
        }

        if ($txResult['status'] === 'full') {
            return response()->json(['message' => 'Maaf, kuota pendaftaran event ini sudah penuh.'], 422);
        }

        /** @var EventRegistration $registration */
        $registration = $txResult['registration'];

        if ($registration->payment_status === 'pending') {
            $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
            $midtrans = app(MidtransService::class);
            try {
                $snap = $midtrans->createSnapTransaction(
                    orderId: (string) $registration->midtrans_order_id,
                    grossAmount: $registration->amount_paid,
                    itemName: "Tiket {$event->title}",
                    customerName: $registration->name,
                    customerEmail: $registration->email,
                    customerPhone: $registration->phone,
                    callbackUrl: "{$frontendUrl}/event/tiket/{$registration->registration_code}",
                );
            } catch (\Throwable $e) {
                $registration->update(['payment_status' => 'failed']);

                return response()->json([
                    'message' => 'Layanan pembayaran sedang sibuk. Silakan coba daftar ulang beberapa saat lagi.',
                ], 503);
            }

            if ($midtrans->isConfigured() && empty($snap['snap_token'])) {
                $registration->update(['payment_status' => 'failed']);

                return response()->json([
                    'message' => 'Gagal menyiapkan token pembayaran Midtrans. Silakan coba lagi.',
                ], 503);
            }

            $registration->update(['midtrans_snap_token' => $snap['snap_token']]);
        } else {
            EventRegistrationPaid::dispatch($registration);
        }

        return response()->json([
            'registration_code' => $registration->registration_code,
            'payment_status' => $registration->payment_status,
            'midtrans_order_id' => $registration->midtrans_order_id,
            'midtrans_snap_token' => $registration->midtrans_snap_token,
        ], 201);
    }

    public function ticket(string $code)
    {
        $normalized = strtoupper(trim($code));
        $reg = EventRegistration::with('event.division')
            ->where('registration_code', $normalized)
            ->firstOrFail();

        $midtrans = app(MidtransService::class);
        $paymentType = null;

        // Sinkronisasi status real-time langsung ke Midtrans Status API (/v2/{order_id}/status)
        if ($reg->payment_status === 'pending' && filled($reg->midtrans_order_id) && $midtrans->isConfigured()) {
            $tx = $midtrans->getTransactionStatus((string) $reg->midtrans_order_id);
            if ($tx !== null) {
                $paymentType = $tx['payment_type'] ?? null;
                $mapped = MidtransService::mapStatus($tx['transaction_status']);
                if ($mapped === 'paid') {
                    // Atomic update: pastikan EventRegistrationPaid tidak ter-dispatch 2x bila webhook datang bersamaan
                    $affected = EventRegistration::whereKey($reg->id)
                        ->where('payment_status', '!=', 'paid')
                        ->update(['payment_status' => 'paid']);
                    $reg->refresh();
                    if ($affected > 0) {
                        EventRegistrationPaid::dispatch($reg);
                    }
                } elseif (in_array($mapped, ['expired', 'failed'], true)) {
                    EventRegistration::whereKey($reg->id)
                        ->where('payment_status', 'pending')
                        ->update(['payment_status' => $mapped]);
                    $reg->refresh();
                }
            }
        }

        // Regenerate Snap token jika masih pending tetapi token sebelumnya gagal/kosong
        if ($reg->payment_status === 'pending' && blank($reg->midtrans_snap_token) && $midtrans->isConfigured() && filled($reg->midtrans_order_id)) {
            $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
            $snap = $midtrans->createSnapTransaction(
                orderId: (string) $reg->midtrans_order_id,
                grossAmount: $reg->amount_paid,
                itemName: 'Tiket ' . ($reg->event?->title ?? 'Event HIMADIRA'),
                customerName: $reg->name,
                customerEmail: $reg->email,
                customerPhone: $reg->phone,
                callbackUrl: "{$frontendUrl}/event/tiket/{$reg->registration_code}",
            );
            if (filled($snap['snap_token'])) {
                $reg->update(['midtrans_snap_token' => $snap['snap_token']]);
            }
        }

        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $qrDataUri = in_array($reg->payment_status, ['free', 'paid'])
            ? QrCodeService::toDataUri("{$frontendUrl}/event/tiket/{$reg->registration_code}")
            : null;

        if ($reg->is_attended && blank($reg->certificate_code)) {
            $reg->update(['certificate_code' => 'CERT-' . now()->format('Y') . '-' . strtoupper(Str::random(6))]);
        }

        return response()->json([
            'registration' => [
                'registration_code' => $reg->registration_code,
                'name' => $reg->name,
                'nim' => $reg->nim,
                'email' => $reg->email,
                'phone' => $reg->phone,
                'payment_status' => $reg->payment_status,
                'payment_type' => $paymentType,
                'amount_paid' => $reg->amount_paid,
                'midtrans_order_id' => $reg->midtrans_order_id,
                'midtrans_snap_token' => $reg->midtrans_snap_token,
                'is_attended' => (bool) $reg->is_attended,
                'attended_label' => $reg->attended_at?->translatedFormat('d M Y, H:i'),
                'certificate_code' => $reg->certificate_code,
                'event_title' => $reg->event?->title,
                'event_slug' => $reg->event?->slug,
                'event_location' => $reg->event?->location,
                'division_name' => $reg->event?->division?->name ?? 'HIMADIRA',
                'event_start_label' => $reg->event?->start_at?->translatedFormat('d M Y, H:i'),
                'event_end_label' => $reg->event?->end_at?->translatedFormat('H:i'),
            ],
            'qr_data_uri' => $qrDataUri,
            'midtrans_client_key' => config('simdira.midtrans.client_key'),
            'midtrans_snap_js' => config('simdira.midtrans.snap_js_url'),
            'is_midtrans_real' => $midtrans->isConfigured(),
        ]);
    }

    public function checkIn(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:255',
        ]);

        $raw = trim($validated['code']);
        // Ekstrak kode EVT-... bila hasil scan berupa URL penuh (/event/tiket/EVT-...)
        if (preg_match('/(EVT-[A-Z0-9\-]+)/i', $raw, $m)) {
            $code = strtoupper($m[1]);
        } else {
            $code = strtoupper($raw);
        }

        $reg = EventRegistration::with('event.division')->where('registration_code', $code)->first();
        if (! $reg) {
            return response()->json([
                'status' => 'not_found',
                'message' => "Kode tiket {$code} tidak ditemukan di sistem.",
            ], 404);
        }

        if (! in_array($reg->payment_status, ['free', 'paid'], true)) {
            return response()->json([
                'status' => 'unpaid',
                'message' => "Tiket {$code} atas nama {$reg->name} belum berstatus LUNAS (status: {$reg->payment_status}).",
                'registration' => [
                    'registration_code' => $reg->registration_code,
                    'name' => $reg->name,
                    'nim' => $reg->nim,
                    'event_title' => $reg->event?->title,
                    'payment_status' => $reg->payment_status,
                ],
            ], 422);
        }

        $alreadyAttended = (bool) $reg->is_attended;
        if (! $alreadyAttended) {
            $reg->update([
                'is_attended' => true,
                'attended_at' => now(),
                'certificate_code' => $reg->certificate_code ?: ('CERT-' . now()->format('Y') . '-' . strtoupper(Str::random(6))),
            ]);
        } elseif (blank($reg->certificate_code)) {
            $reg->update([
                'certificate_code' => 'CERT-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
            ]);
        }

        return response()->json([
            'status' => $alreadyAttended ? 'already_checked_in' : 'checked_in',
            'message' => $alreadyAttended
                ? "{$reg->name} ({$reg->nim}) sudah tercatat hadir sebelumnya pada " . ($reg->attended_at?->translatedFormat('d M Y, H:i') ?? '-') . ' WIB.'
                : "Check-in berhasil! {$reg->name} ({$reg->nim}) tercatat HADIR & E-Sertifikat otomatis aktif.",
            'registration' => [
                'registration_code' => $reg->registration_code,
                'certificate_code' => $reg->certificate_code,
                'name' => $reg->name,
                'nim' => $reg->nim,
                'event_title' => $reg->event?->title,
                'division_name' => $reg->event?->division?->name ?? 'HIMADIRA',
                'attended_label' => $reg->attended_at?->translatedFormat('d M Y, H:i'),
            ],
        ]);
    }

    public function verifyCertificate(string $certCode)
    {
        $code = strtoupper(trim($certCode));
        $column = str_starts_with($code, 'EVT-') ? 'registration_code' : 'certificate_code';

        $reg = EventRegistration::with('event.division')
            ->where($column, $code)
            ->where('is_attended', true)
            ->whereIn('payment_status', ['free', 'paid'])
            ->first();

        if (! $reg) {
            return response()->json(['valid' => false, 'message' => 'Nomor sertifikat tidak ditemukan atau peserta belum tercatat hadir.'], 404);
        }

        // Peserta hadir lewat jalur lama yang belum punya nomor sertifikat: terbitkan sekarang
        if (blank($reg->certificate_code)) {
            $reg->update([
                'certificate_code' => 'CERT-' . now()->format('Y') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
            ]);
        }

        return response()->json([
            'valid' => true,
            'certificate' => [
                'certificate_code' => $reg->certificate_code,
                'registration_code' => $reg->registration_code,
                'recipient_name' => $reg->name,
                'recipient_nim' => $reg->nim,
                'event_title' => $reg->event?->title,
                'division_name' => $reg->event?->division?->name ?? 'HIMADIRA',
                'event_date_label' => $reg->event?->start_at?->locale('id')->translatedFormat('d F Y'),
                'attended_label' => $reg->attended_at?->locale('id')->translatedFormat('d F Y, H:i'),
            ],
        ]);
    }

    public function approve(int $id)
    {
        $event = Event::with('scheduleTag')->findOrFail($id);
        if ($event->status === 'approved') {
            return response()->json(['status' => 'approved', 'event_id' => $event->id, 'message' => 'Program kerja sudah berstatus disetujui.']);
        }

        $conflict = app(ScheduleConflictService::class)->checkConflict(
            cabinetId: (int) $event->cabinet_id,
            startAt: $event->start_at,
            endAt: $event->end_at,
            isFullDay: (bool) $event->is_full_day,
            scheduleTagId: $event->schedule_tag_id,
            ignoreEventId: $event->id,
        );

        if ($conflict) {
            return response()->json(['message' => $conflict], 422);
        }

        $event->update(['status' => 'approved']);
        EventApproved::dispatch($event);

        return response()->json(['status' => 'approved', 'event_id' => $event->id]);
    }
}
