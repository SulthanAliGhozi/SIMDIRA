<?php

namespace App\Http\Controllers;

use App\Services\BackendApiClient;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handleMidtrans(Request $request)
    {
        $res = BackendApiClient::post('webhooks/midtrans', $request->all());

        return response()->json($res);
    }

    public function simulatePayment(Request $request)
    {
        $allowed = app()->environment(['local', 'testing'])
            && ! config('simdira.midtrans.is_production')
            && auth()->check()
            && auth()->user()->hasRole('super_admin');

        if (! $allowed) {
            abort(404);
        }

        BackendApiClient::post('midtrans/simulate-pay', [
            'order_id' => (string) $request->input('order_id'),
        ]);

        return back()->with('success', 'Simulasi Webhook Midtrans (Settlement) berhasil lewat Backend API (:8001)! Status LUNAS & otomatis tercatat ke Arus Kas.');
    }
}
