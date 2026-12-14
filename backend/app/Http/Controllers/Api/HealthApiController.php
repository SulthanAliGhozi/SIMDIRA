<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Services\GeminiAiService;
use App\Services\MidtransService;

class HealthApiController extends Controller
{
    public function index()
    {
        try {
            $cabinet = Cabinet::active();
        } catch (\Throwable) {
            $cabinet = null;
        }

        return response()->json([
            'status' => 'ok',
            'service' => 'SIMDIRA Backend REST API (HIMADIRA)',
            'port' => 8001,
            'timestamp' => now()->toIso8601String(),
            'active_cabinet' => $cabinet?->name,
            'integrations' => [
                'gemini' => app(GeminiAiService::class)->isConfigured(),
                'midtrans' => app(MidtransService::class)->isConfigured(),
                'midtrans_mode' => config('simdira.midtrans.is_production') ? 'Production' : 'Sandbox',
            ],
            'endpoints' => [
                'GET /api/health',
                'GET /api/dashboard/overview',
                'GET /api/portal/home',
                'GET /api/galleries',
                'GET /api/galleries/{slug}',
                'GET /api/calendar',
                'POST /api/calendar/check-conflict',
                'GET /api/events',
                'POST /api/events/{slug}/register',
                'GET /api/events/tickets/{code}',
                'GET /api/inventories',
                'POST /api/inventory-loans',
                'GET /api/inventory-loans/track/{code}',
                'GET /api/oprec',
                'POST /api/oprec/apply',
                'GET /api/aspirations',
                'POST /api/aspirations',
                'POST /api/attendance',
                'POST /api/chatbot',
                'POST /api/webhooks/midtrans',
            ],
        ]);
    }
}
