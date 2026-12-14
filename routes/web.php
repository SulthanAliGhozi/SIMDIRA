<?php

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ExcelExportController;
use App\Http\Controllers\PdfExportController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PortalExpansionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Autentikasi & Profil Portal Mahasiswa & Pengurus (100% via Backend API :8001)
Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('portal.login');
Route::post('/login', [PortalAuthController::class, 'login'])->middleware('throttle:60,1')->name('portal.login.submit');
Route::get('/register', [PortalAuthController::class, 'showRegister'])->name('portal.register');
Route::post('/register', [PortalAuthController::class, 'register'])->middleware('throttle:15,1')->name('portal.register.submit');
Route::get('/lupa-password', [PortalAuthController::class, 'showForgotPassword'])->name('portal.password.request');
Route::post('/lupa-password', [PortalAuthController::class, 'sendResetLink'])->middleware('throttle:10,1')->name('portal.password.email');
Route::get('/reset-password/{token}', [PortalAuthController::class, 'showResetPassword'])->name('portal.password.reset');
Route::post('/reset-password', [PortalAuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('portal.password.update');
Route::post('/logout', [PortalAuthController::class, 'logout'])->name('portal.logout');
Route::get('/profil', [PortalAuthController::class, 'profile'])->name('portal.profile');
Route::post('/profil', [PortalAuthController::class, 'updateProfile'])->name('portal.profile.update');

// Portal Publik Mahasiswa (100% Consumes Backend REST API Port 8001)
Route::get('/', [PortalController::class, 'home'])->name('portal.home');
Route::get('/kabinet', [PortalController::class, 'cabinet'])->name('portal.cabinet');
Route::get('/galeri', [PortalController::class, 'galleries'])->name('portal.galleries');
Route::get('/galeri/{slug}', [PortalController::class, 'galleryDetail'])->name('portal.gallery.detail');
Route::get('/kalender', [PortalController::class, 'calendar'])->name('portal.calendar');
Route::get('/berita', [PortalController::class, 'posts'])->name('portal.posts');
Route::get('/berita/{slug}', [PortalController::class, 'postDetail'])->name('portal.post');

// Event & E-Tiket
Route::get('/event', [PortalController::class, 'events'])->name('portal.events');
Route::get('/event/tiket/{code}', [PortalController::class, 'showTicket'])->name('portal.ticket');
Route::get('/event/{slug}', [PortalController::class, 'eventDetail'])->name('portal.event.detail');
Route::post('/event/{slug}/daftar', [PortalController::class, 'registerEvent'])->middleware('throttle:25,1')->name('portal.event.register');

// Pembayaran Online Iuran Kas (Midtrans & Upload Bukti Transfer)
Route::get('/kas/bayar/{cashDue}', [PortalController::class, 'payCashDue'])->name('cash-due.pay');
Route::post('/kas/bayar/{cashDue}/bukti', [PortalController::class, 'uploadCashDueProof'])->name('cash-due.upload-proof');

// Inventaris & Tracking Peminjaman
Route::get('/inventaris', [PortalController::class, 'inventories'])->name('portal.inventories');
Route::post('/inventaris/pinjam', [PortalController::class, 'submitInventoryLoan'])->middleware('throttle:25,1')->name('portal.inventory.submit');
Route::get('/inventaris/lacak', [PortalController::class, 'trackInventoryLoan'])->name('portal.inventory.track');

// Open Recruitment (Oprec)
Route::get('/oprec', [PortalController::class, 'oprec'])->name('portal.oprec');
Route::post('/oprec/daftar', [PortalController::class, 'submitOprec'])->middleware('throttle:25,1')->name('portal.oprec.submit');
Route::get('/oprec/cek-status', [PortalController::class, 'checkOprecStatus'])->name('portal.oprec.check');

// Kotak Aspirasi (Lapor Dira)
Route::redirect('/lapor-dira', '/aspirasi');
Route::get('/aspirasi', [PortalController::class, 'aspirations'])->name('portal.aspirations');
Route::post('/aspirasi', [PortalController::class, 'submitAspiration'])->middleware('throttle:25,1')->name('portal.aspirations.submit');

// Presensi Rapat Pengurus
Route::get('/presensi', [PortalController::class, 'attendanceForm'])->name('portal.attendance');
Route::post('/presensi', [PortalController::class, 'submitAttendance'])->name('portal.attendance.submit');

// Verifikasi Keaslian E-Sertifikat
Route::get('/verifikasi-sertifikat', [PortalExpansionController::class, 'verifyCertificateForm'])->name('portal.certificate.form');
Route::get('/verifikasi-sertifikat/{certCode}', [PortalExpansionController::class, 'verifyCertificate'])->name('portal.certificate.verify');

// Dira Store (Merchandise Ekraf + Midtrans)
Route::get('/toko', [PortalExpansionController::class, 'store'])->name('portal.store');
Route::post('/toko/pesan', [PortalExpansionController::class, 'submitStoreOrder'])->middleware('throttle:25,1')->name('portal.store.order.submit');
Route::get('/toko/pesanan/{code}', [PortalExpansionController::class, 'showStoreOrder'])->name('portal.store.order');
Route::post('/toko/pesanan/{code}/bukti', [PortalExpansionController::class, 'uploadStoreProof'])->name('portal.store.order.proof');

// E-Voting Pemira HIMADIRA
Route::get('/pemira', [PortalExpansionController::class, 'pemira'])->name('portal.pemira');
Route::get('/api/pemira/live', [PortalExpansionController::class, 'pemiraLive'])->name('api.pemira.live');
Route::post('/pemira/{slug}/vote', [PortalExpansionController::class, 'castVote'])->name('portal.pemira.vote');

// Chatbot AI Endpoint (Proxies to Backend API :8001)
Route::post('/api/chatbot', [ChatbotController::class, 'ask'])->middleware('throttle:15,1')->name('api.chatbot');

// Midtrans Webhook & Local Sandbox Simulator (Proxies to Backend API :8001)
Route::post('/api/webhooks/midtrans', [WebhookController::class, 'handleMidtrans'])->name('webhooks.midtrans');
Route::post('/midtrans/simulate-pay', [WebhookController::class, 'simulatePayment'])->name('midtrans.simulate');

// PDF Publik Berbasis Kode Unik (DomPDF — guarded by Backend API :8001)
Route::get('/pdf/e-tiket/{code}', [PdfExportController::class, 'eventTicket'])->name('pdf.event-ticket');
Route::get('/pdf/e-sertifikat/{code}', [PdfExportController::class, 'eventCertificate'])->name('pdf.event-certificate');
Route::get('/pdf/lapor-dira/{ticketCode}', [PdfExportController::class, 'aspirationTicket'])->name('pdf.aspiration-ticket');
Route::get('/pdf/bukti-pinjam/{loanCode}', [PdfExportController::class, 'inventoryLoan'])->name('pdf.inventory-loan');

// PDF & Excel Exports Khusus Pengurus Terautentikasi
Route::middleware(['auth'])->group(function () {
    Route::get('/pdf/laporan-keuangan', [PdfExportController::class, 'financialReport'])->name('pdf.financial-report');
    Route::get('/pdf/rekap-iuran-kas', [PdfExportController::class, 'cashDuesReport'])->name('pdf.cash-dues-report');
    Route::get('/pdf/daftar-hadir/{eventId}', [PdfExportController::class, 'eventAttendance'])->name('pdf.event-attendance');
    Route::get('/pdf/notulensi-rapat/{meetingId}', [PdfExportController::class, 'meetingMinutes'])->name('pdf.meeting-minutes');
    Route::get('/pdf/rekap-lapor-dira', [PdfExportController::class, 'aspirationReport'])->name('pdf.aspiration-report');
    Route::get('/pdf/rapor-kpi-pengurus', [PdfExportController::class, 'pengurusKpiReport'])->name('pdf.pengurus-kpi');
    Route::get('/pdf/berita-acara-pemira/{electionId}', [PdfExportController::class, 'pemiraReport'])->name('pdf.pemira-report');

    Route::get('/excel/laporan-keuangan', [ExcelExportController::class, 'transactions'])->name('excel.transactions');
    Route::get('/excel/iuran-kas', [ExcelExportController::class, 'cashDues'])->name('excel.cash-dues');
    Route::get('/excel/peserta-event/{eventId}', [ExcelExportController::class, 'eventRegistrations'])->name('excel.event-registrations');
    Route::get('/excel/pelamar-oprec', [ExcelExportController::class, 'oprecApplications'])->name('excel.oprec-applications');
    Route::get('/excel/lapor-dira', [ExcelExportController::class, 'aspirations'])->name('excel.aspirations');
    Route::get('/excel/rapor-kpi-pengurus', [ExcelExportController::class, 'pengurusKpi'])->name('excel.pengurus-kpi');
    Route::get('/excel/pemira-dpt/{electionId}', [ExcelExportController::class, 'pemiraDpt'])->name('excel.pemira-dpt');
});
