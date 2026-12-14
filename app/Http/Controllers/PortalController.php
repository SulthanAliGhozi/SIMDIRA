<?php

namespace App\Http\Controllers;

use App\Services\BackendApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortalController extends Controller
{
    public function home()
    {
        $data = BackendApiClient::get('portal/home');

        return view('portal.home', [
            'heroSlides' => $data['hero_slides'] ?? [],
            'cabinet' => $data['cabinet'] ?? null,
            'settings' => $data['settings'] ?? [],
            'stats' => $data['stats'] ?? ['pengurus' => 0, 'biro' => 0, 'departemen' => 0, 'divisi' => 0, 'proker' => 0, 'inventaris' => 0],
            'pimpinan' => $data['pimpinan'] ?? [],
            'activeOprecs' => $data['active_oprecs'] ?? [],
            'activeOprec' => $data['active_oprec'] ?? null,
            'upcomingEvents' => $data['upcoming_events'] ?? [],
            'latestPosts' => $data['latest_posts'] ?? [],
            'featuredGalleries' => $data['featured_galleries'] ?? [],
            'divisions' => $data['divisions'] ?? [],
        ]);
    }

    public function galleries(Request $request)
    {
        $query = array_filter([
            'category' => $request->string('category')->toString(),
            'search' => $request->string('search')->toString(),
        ]);

        $data = BackendApiClient::get('galleries', $query);

        return view('portal.galleries', [
            'cabinet' => $data['cabinet'] ?? null,
            'stats' => $data['stats'] ?? ['total_albums' => 0, 'total_photos' => 0],
            'categories' => $data['categories'] ?? [],
            'galleries' => $data['galleries'] ?? [],
            'activeCategory' => $query['category'] ?? 'Semua',
            'searchQuery' => $query['search'] ?? '',
        ]);
    }

    public function galleryDetail(string $slug)
    {
        $data = BackendApiClient::get("galleries/{$slug}");

        return view('portal.gallery-detail', [
            'gallery' => $data['gallery'],
            'related' => $data['related'] ?? [],
        ]);
    }

    public function cabinet()
    {
        $data = BackendApiClient::get('portal/cabinet');

        return view('portal.cabinet', [
            'cabinet' => $data['cabinet'] ?? null,
            'units' => $data['units'] ?? [],
        ]);
    }

    public function calendar(Request $request)
    {
        $query = $request->filled('cek_tanggal') ? ['cek_tanggal' => $request->string('cek_tanggal')->toString()] : [];
        $data = BackendApiClient::get('calendar', $query);

        return view('portal.calendar', [
            'cabinet' => $data['cabinet'] ?? null,
            'tags' => $data['tags'] ?? [],
            'events' => $data['events'] ?? [],
            'meetings' => $data['meetings'] ?? [],
            'dateCheck' => $data['date_check'] ?? null,
        ]);
    }

    public function events()
    {
        $data = BackendApiClient::get('events');

        return view('portal.events', [
            'events' => $data['events'] ?? [],
        ]);
    }

    public function eventDetail(string $slug)
    {
        $event = BackendApiClient::get("events/{$slug}");

        return view('portal.event-detail', compact('event'));
    }

    public function registerEvent(Request $request, string $slug)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'nim' => 'required|string|max:30',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
        ]);

        $res = BackendApiClient::post("events/{$slug}/register", $validated);
        $isPaidOrFree = in_array($res['payment_status'] ?? '', ['paid', 'free'], true);

        return redirect()->route('portal.ticket', $res['registration_code'])
            ->with('success', $isPaidOrFree
                ? 'Pendaftaran berhasil. E-Tiket QR Code Anda sudah aktif dan siap digunakan.'
                : 'Pendaftaran berhasil dicatat. Selesaikan pembayaran di bawah ini untuk mengaktifkan E-Tiket QR Code Anda.');
    }

    public function showTicket(string $code)
    {
        $data = BackendApiClient::get("events/tickets/{$code}");

        return view('portal.ticket', [
            'registration' => $data['registration'],
            'qrDataUri' => $data['qr_data_uri'] ?? null,
            'midtransClientKey' => $data['midtrans_client_key'] ?? '',
            'midtransSnapJs' => $data['midtrans_snap_js'] ?? '',
            'isMidtransReal' => (bool) ($data['is_midtrans_real'] ?? false),
        ]);
    }

    public function payCashDue(int $cashDue)
    {
        $portalUser = session('portal_user');
        $currentUserId = (int) ($portalUser['id'] ?? auth()->id() ?? 0);

        if ($currentUserId <= 0) {
            return redirect()->route('portal.login', ['redirect' => "/kas/bayar/{$cashDue}"])
                ->with('error', 'Silakan masuk menggunakan akun pengurus Anda untuk mengakses dan membayar tagihan iuran kas.');
        }

        try {
            $data = BackendApiClient::get("cash-dues/{$cashDue}", [
                'requester_user_id' => $currentUserId,
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if ($e->getStatusCode() === 403) {
                return response()->view('portal.cash-due-forbidden', [
                    'message' => $e->getMessage(),
                    'currentUserName' => $portalUser['name'] ?? auth()->user()?->name ?? 'Akun Anda',
                ], 403);
            }
            throw $e;
        }

        return view('portal.cash-due-pay', [
            'cashDue' => $data['cash_due'],
            'midtransClientKey' => $data['midtrans_client_key'] ?? '',
            'midtransSnapJs' => $data['midtrans_snap_js'] ?? '',
            'isMidtransReal' => (bool) ($data['is_midtrans_real'] ?? false),
        ]);
    }

    public function uploadCashDueProof(Request $request, int $cashDue)
    {
        $portalUser = session('portal_user');
        $currentUserId = (int) ($portalUser['id'] ?? auth()->id() ?? 0);

        if ($currentUserId <= 0) {
            return redirect()->route('portal.login', ['redirect' => "/kas/bayar/{$cashDue}"])
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengunggah bukti pembayaran.');
        }

        $validated = $request->validate([
            'proof_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'proof_image.required' => 'Pilih file gambar bukti transfer terlebih dahulu.',
            'proof_image.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof_image.max' => 'Ukuran file maksimal 4 MB.',
        ]);

        // Pastikan kepemilikan valid di Backend API terlebih dahulu sebelum menyimpan file
        $path = $request->file('proof_image')->store('cash-dues', 'public');

        try {
            $res = BackendApiClient::post("cash-dues/{$cashDue}/upload-proof", [
                'requester_user_id' => $currentUserId,
                'proof_image' => $path,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()->route('cash-due.pay', $cashDue)
            ->with('success', $res['message'] ?? 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Biro Adkeu.');
    }

    public function inventories()
    {
        $data = BackendApiClient::get('inventories');

        return view('portal.inventories', [
            'inventories' => $data['inventories'] ?? [],
        ]);
    }

    public function submitInventoryLoan(Request $request)
    {
        $validated = $request->validate([
            'inventory_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'borrower_name' => 'required|string|max:120',
            'organization' => 'required|string|max:120',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
            'loan_date' => 'required|date',
            'expected_return_date' => 'required|date|after_or_equal:loan_date',
            'purpose' => 'required|string|max:500',
        ]);

        $res = BackendApiClient::post('inventory-loans', $validated);

        return redirect()->route('portal.inventory.track', ['code' => $res['loan_code']])
            ->with('success', "Pengajuan peminjaman berhasil! Simpan kode tracking kamu: {$res['loan_code']}");
    }

    public function trackInventoryLoan(Request $request)
    {
        $code = trim((string) $request->string('code'));
        $loan = null;

        if ($code !== '') {
            $data = BackendApiClient::get('inventory-loans/track/' . urlencode($code));
            $loan = $data['loan'] ?? null;
        } else {
            BackendApiClient::assertHealthy();
        }

        return view('portal.inventory-track', compact('code', 'loan'));
    }

    public function oprec()
    {
        $data = BackendApiClient::get('oprec');

        return view('portal.oprec', [
            'batches' => $data['batches'] ?? [],
            'batch' => $data['batch'] ?? null,
            'divisions' => $data['divisions'] ?? [],
            'portalUser' => session('portal_user'),
        ]);
    }

    public function submitOprec(Request $request)
    {
        $portalUser = session('portal_user');
        if (! is_array($portalUser) || empty($portalUser['id'])) {
            return redirect()->route('portal.login', ['redirect' => '/oprec'])
                ->with('error', 'Silakan login atau daftar akun terlebih dahulu untuk mendaftar Open Recruitment.');
        }

        $validated = $request->validate([
            'oprec_batch_id' => 'required|integer',
            'name' => 'required|string|max:120',
            'nim' => 'required|string|max:30',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
            'first_division_id' => 'nullable|integer',
            'second_division_id' => 'nullable|integer|different:first_division_id',
            'committee_division_choice' => 'nullable|string|max:120',
            'motivation' => 'required|string|max:1000',
            'cv' => 'nullable|file|mimes:pdf,doc,docx|max:4096',
            'ktm' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);

        $cvPath = null;
        $ktmPath = null;

        try {
            $cvPath = $request->file('cv')?->store('oprec/cv', 'public');
            $ktmPath = $request->file('ktm')?->store('oprec/ktm', 'public');

            $payload = [
                'oprec_batch_id' => (int) $validated['oprec_batch_id'],
                'user_id' => (int) $portalUser['id'],
                'name' => $validated['name'],
                'nim' => $validated['nim'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'first_division_id' => $validated['first_division_id'] ?? null,
                'second_division_id' => $validated['second_division_id'] ?? null,
                'committee_division_choice' => $validated['committee_division_choice'] ?? null,
                'motivation' => $validated['motivation'],
                'cv_path' => $cvPath,
                'ktm_path' => $ktmPath,
            ];

            $res = BackendApiClient::post('oprec/apply', $payload);
        } catch (\Throwable $e) {
            $filesToDelete = array_filter([$cvPath, $ktmPath]);
            if (! empty($filesToDelete)) {
                Storage::disk('public')->delete($filesToDelete);
            }
            throw $e;
        }

        return redirect()->route('portal.oprec.check', ['code' => $res['application_code']])
            ->with('success', "Pendaftaran Oprec berhasil! Simpan kode pendaftaran kamu: {$res['application_code']}");
    }

    public function checkOprecStatus(Request $request)
    {
        $code = trim((string) $request->string('code'));
        $application = null;

        if ($code !== '') {
            $query = [];
            if ($portalUserId = (int) (session('portal_user.id') ?? 0)) {
                $query['requester_user_id'] = $portalUserId;
            }
            $data = BackendApiClient::get('oprec/check/' . urlencode($code), $query);
            $application = $data['application'] ?? null;
        } else {
            BackendApiClient::assertHealthy();
        }

        return view('portal.oprec-check', compact('code', 'application'));
    }

    public function aspirations(Request $request)
    {
        $code = trim((string) ($request->query('code') ?: $request->query('ticket', '')));
        $query = $code !== '' ? ['code' => $code] : [];
        $data = BackendApiClient::get('aspirations', $query);

        return view('portal.aspirations', [
            'code' => $code,
            'tracked' => $data['tracked'] ?? null,
            'recentResolved' => $data['recent_resolved'] ?? [],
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

        $res = BackendApiClient::post('aspirations', [
            'is_anonymous' => $request->boolean('is_anonymous'),
            'sender_name' => $validated['sender_name'] ?? null,
            'sender_email' => $validated['sender_email'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        return redirect()->route('portal.aspirations', ['code' => $res['ticket_code']])
            ->with('success', "Laporan Anda telah diterima dan diteruskan ke pengurus HIMADIRA. Kode Tiket: {$res['ticket_code']}");
    }

    public function attendanceForm()
    {
        $portalUser = session('portal_user');
        $query = ! empty($portalUser['id']) ? ['user_id' => (int) $portalUser['id']] : [];
        $data = BackendApiClient::get('meetings/active', $query);

        return view('portal.attendance', [
            'activeMeetings' => $data['meetings'] ?? [],
            'portalUser' => $portalUser,
        ]);
    }

    public function submitAttendance(Request $request)
    {
        $portalUser = session('portal_user');
        if (! is_array($portalUser) || empty($portalUser['id'])) {
            return redirect()->route('portal.login', ['redirect' => '/presensi'])
                ->with('error', 'Silakan login terlebih dahulu untuk mengisi presensi rapat.');
        }

        $validated = $request->validate([
            'attendance_code' => 'required|string|max:30',
            'status' => 'required|in:hadir,izin,sakit',
            'notes' => 'nullable|string|max:255',
        ]);

        $res = BackendApiClient::post('attendance', [
            'user_id' => (int) $portalUser['id'],
            'nim' => (string) ($portalUser['nim'] ?? ''),
            'attendance_code' => $validated['attendance_code'],
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', $res['message'] ?? 'Presensi berhasil dicatat!');
    }

    public function posts(Request $request)
    {
        $query = array_filter([
            'search' => trim((string) $request->query('search', '')),
            'category' => trim((string) $request->query('category', '')),
        ]);

        $data = BackendApiClient::get('posts', $query);

        return view('portal.posts', [
            'posts' => $data['posts'] ?? [],
            'categories' => $data['categories'] ?? [],
            'activeCategory' => $query['category'] ?? 'Semua',
            'searchQuery' => $query['search'] ?? '',
        ]);
    }

    public function postDetail(string $slug)
    {
        $post = BackendApiClient::get("posts/{$slug}");

        return view('portal.post-detail', compact('post'));
    }
}
