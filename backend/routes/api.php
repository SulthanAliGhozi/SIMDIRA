<?php

use App\Http\Controllers\Api\AiWebhookApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\EventApiController;
use App\Http\Controllers\Api\ExpansionApiController;
use App\Http\Controllers\Api\FinanceApiController;
use App\Http\Controllers\Api\GalleryApiController;
use App\Http\Controllers\Api\HealthApiController;
use App\Http\Controllers\Api\InventoryApiController;
use App\Http\Controllers\Api\MeetingApiController;
use App\Http\Controllers\Api\OprecAspirationApiController;
use App\Http\Controllers\Api\PortalApiController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// SIMDIRA Backend Pure JSON REST API Service (Port 8001)
// =========================================================================

// -------------------------------------------------------------------------
// 1. PUBLIC READ-ONLY ENDPOINTS (throttle:120,1)
// -------------------------------------------------------------------------
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/health', [HealthApiController::class, 'index']);

    // Portal Home, Profil Kabinet, Kalender Anti-Bentrok, & Berita
    Route::get('/portal/home', [PortalApiController::class, 'home']);
    Route::get('/portal/cabinet', [PortalApiController::class, 'cabinet']);
    Route::get('/calendar', [PortalApiController::class, 'calendar']);
    Route::get('/posts', [PortalApiController::class, 'posts']);
    Route::get('/posts/{slug}', [PortalApiController::class, 'postDetail']);

    // Galeri Dokumentasi 1 Periode HIMADIRA
    Route::get('/galleries', [GalleryApiController::class, 'index']);
    Route::get('/galleries/{slug}', [GalleryApiController::class, 'show']);

    // Event, E-Tiket QR, & Verifikasi Sertifikat
    Route::get('/events', [EventApiController::class, 'index']);
    Route::get('/events/tickets/{code}', [EventApiController::class, 'ticket']);
    Route::get('/events/{slug}', [EventApiController::class, 'show']);
    Route::get('/certificates/{certCode}', [EventApiController::class, 'verifyCertificate']);

    // Rapat Aktif
    Route::get('/meetings/active', [MeetingApiController::class, 'active']);

    // Inventaris & Pelacakan Peminjaman
    Route::get('/inventories', [InventoryApiController::class, 'index']);
    Route::get('/inventory-loans/track/{code}', [InventoryApiController::class, 'trackLoan']);

    // Open Recruitment & Kotak Aspirasi (Read-Only)
    Route::get('/oprec', [OprecAspirationApiController::class, 'oprecInfo']);
    Route::get('/oprec/check/{code}', [OprecAspirationApiController::class, 'checkOprec']);
    Route::get('/aspirations', [OprecAspirationApiController::class, 'aspirations']);

    // Dira Store & Pemira (Read-Only)
    Route::get('/store', [ExpansionApiController::class, 'storeCatalog']);
    Route::get('/store/products', [ExpansionApiController::class, 'storeCatalog']);
    Route::get('/store/orders/{code}', [ExpansionApiController::class, 'showStoreOrder']);
    Route::get('/pemira', [ExpansionApiController::class, 'pemira']);
});

// -------------------------------------------------------------------------
// 2. MIDTRANS WEBHOOK (Verifikasi SHA-512 Signature, tanpa internal.api)
// -------------------------------------------------------------------------
Route::post('/webhooks/midtrans', [AiWebhookApiController::class, 'handleMidtransWebhook'])
    ->middleware('throttle:120,1');

// -------------------------------------------------------------------------
// 3. INTERNAL / AUTH / MUTATION ENDPOINTS (Service-to-Service Auth)
// -------------------------------------------------------------------------

// Auth Login (rate limit gagal ditangani per-identifier+IP di controller agar login/logout normal tidak kena 429)
Route::middleware(['internal.api', 'throttle:60,1'])->group(function () {
    Route::post('/auth/login', [AuthApiController::class, 'login']);
});

// Auth Register & Password Reset (strict throttle:10,1)
Route::middleware(['internal.api', 'throttle:10,1'])->group(function () {
    Route::post('/auth/register', [AuthApiController::class, 'register']);
    Route::post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthApiController::class, 'resetPassword']);
});

// AI Chatbot & AI Generators (throttle:20,1)
Route::middleware(['internal.api', 'throttle:20,1'])->group(function () {
    Route::post('/chatbot', [AiWebhookApiController::class, 'chatbot']);
    Route::post('/ai/draft', [AiWebhookApiController::class, 'generateDraft']);
    Route::post('/meetings/{id}/ai-summarize', [MeetingApiController::class, 'aiSummarize']);
    Route::post('/aspirations/{id}/ai-analyze', [OprecAspirationApiController::class, 'aiAnalyzeAspiration']);
});

// Internal Operations & Mutations (throttle:60,1)
Route::middleware(['internal.api', 'throttle:60,1'])->group(function () {
    // Profil Pengguna
    Route::get('/auth/profile/{userId}', [AuthApiController::class, 'profile']);
    Route::post('/auth/profile/{userId}', [AuthApiController::class, 'updateProfile']);

    // Dashboard & Filament Widgets Overview
    Route::get('/dashboard/overview', [DashboardApiController::class, 'overview']);

    // Kalender Conflict Check
    Route::post('/calendar/check-conflict', [PortalApiController::class, 'checkConflict']);

    // Event Mutations & Check-In
    Route::post('/events/{slug}/register', [EventApiController::class, 'register']);
    Route::post('/events/{id}/approve', [EventApiController::class, 'approve']);
    Route::post('/events/check-in', [EventApiController::class, 'checkIn']);

    // Presensi Rapat Pengurus
    Route::post('/attendance', [MeetingApiController::class, 'submitAttendance']);

    // Keuangan, Arus Kas, & Iuran Bulanan
    Route::get('/finance/summary', [FinanceApiController::class, 'summary']);
    Route::get('/cash-dues/{id}', [FinanceApiController::class, 'showCashDue']);
    Route::post('/cash-dues/{id}/upload-proof', [FinanceApiController::class, 'uploadProof']);
    Route::post('/cash-dues/{id}/approve', [FinanceApiController::class, 'approveCashDue']);

    // Peminjaman Inventaris (Mutations)
    Route::post('/inventory-loans', [InventoryApiController::class, 'storeLoan']);
    Route::post('/inventory-loans/{id}/approve', [InventoryApiController::class, 'approveLoan']);
    Route::post('/inventory-loans/{id}/handover', [InventoryApiController::class, 'handoverLoan']);
    Route::post('/inventory-loans/{id}/return', [InventoryApiController::class, 'returnLoan']);
    Route::post('/inventory-loans/{id}/reject', [InventoryApiController::class, 'rejectLoan']);

    // Oprec & Aspirations (Mutations)
    Route::post('/oprec/apply', [OprecAspirationApiController::class, 'submitOprec']);
    Route::post('/oprec/{id}/promote', [OprecAspirationApiController::class, 'promoteOprec']);
    Route::post('/aspirations', [OprecAspirationApiController::class, 'submitAspiration']);

    // Midtrans Simulator (local/testing only)
    Route::post('/midtrans/simulate-pay', [AiWebhookApiController::class, 'simulatePayment']);

    // Dira Store (Mutations)
    Route::post('/store/order', [ExpansionApiController::class, 'createStoreOrder']);
    Route::post('/store/orders/{code}/proof', [ExpansionApiController::class, 'uploadStoreProof']);
    Route::post('/store/orders/{id}/approve', [ExpansionApiController::class, 'approveStoreOrder']);

    // E-Voting Pemira (Vote)
    Route::post('/pemira/{slug}/vote', [ExpansionApiController::class, 'castVote']);
});
