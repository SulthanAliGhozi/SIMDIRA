<?php

namespace App\Http\Controllers\Api;

use App\Events\CashDuePaid;
use App\Events\EventRegistrationPaid;
use App\Http\Controllers\Controller;
use App\Models\CashDue;
use App\Models\EventRegistration;
use App\Models\MerchandiseOrder;
use App\Services\GeminiAiService;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class AiWebhookApiController extends Controller
{
    public function chatbot(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $reply = app(GeminiAiService::class)->chatWithAssistant($validated['message']);

        return response()->json([
            'reply' => $reply,
            'powered_by' => app(GeminiAiService::class)->isConfigured()
                ? 'Google Gemini API (Live via Backend :8001)'
                : 'SIMDIRA Backend REST API (:8001) Real-Time DB Assistant',
        ]);
    }

    public function generateDraft(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:letter,post',
            'topic' => 'required|string|max:255',
            'audience' => 'nullable|string|max:255',
        ]);

        $draft = app(GeminiAiService::class)->generateDraft(
            $validated['type'],
            $validated['topic'],
            (string) ($validated['audience'] ?? '')
        );

        return response()->json(['draft' => $draft]);
    }

    public function handleMidtransWebhook(Request $request)
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '200');
        $grossAmount = (string) $request->input('gross_amount', '0');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = strtolower((string) $request->input('fraud_status', ''));
        $paymentType = $request->input('payment_type') ? (string) $request->input('payment_type') : null;

        if (! app(MidtransService::class)->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Validate gross_amount against stored order amount in DB
        $expectedAmount = $this->resolveExpectedAmount($orderId);
        if ($expectedAmount !== null) {
            $incomingAmount = (int) round((float) $grossAmount);
            if ($incomingAmount !== $expectedAmount) {
                return response()->json(['message' => 'Gross amount mismatch'], 422);
            }
        }

        $isSettled = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

        if ($isSettled) {
            $this->settleOrder($orderId, $paymentType);
        } elseif ($transactionStatus === 'capture' && $fraudStatus === 'deny') {
            $this->markOrderFailedOrExpired($orderId, 'failed');
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
            $mapped = MidtransService::mapStatus($transactionStatus);
            $this->markOrderFailedOrExpired($orderId, $mapped);
        }

        return response()->json(['status' => 'ok']);
    }

    public function simulatePayment(Request $request)
    {
        if (! app()->environment(['local', 'testing']) || config('simdira.midtrans.is_production')) {
            return response()->json([
                'message' => 'Simulasi pembayaran tidak tersedia pada lingkungan produksi.',
            ], 403);
        }

        $orderId = (string) $request->input('order_id');
        $this->settleOrder($orderId, 'midtrans_simulated');

        return response()->json(['status' => 'settled', 'order_id' => $orderId]);
    }

    protected function resolveExpectedAmount(string $orderId): ?int
    {
        if (str_starts_with($orderId, 'ORDER-')) {
            $reg = EventRegistration::where('midtrans_order_id', $orderId)->first();

            return $reg ? (int) $reg->amount_paid : null;
        }

        if (str_starts_with($orderId, 'KAS-')) {
            $due = CashDue::where('midtrans_order_id', $orderId)->first();

            return $due ? (int) $due->amount : null;
        }

        if (str_starts_with($orderId, 'SIMDIRA-STR-')) {
            $order = MerchandiseOrder::where('midtrans_order_id', $orderId)->first();

            return $order ? (int) $order->total_amount : null;
        }

        return null;
    }

    protected function settleOrder(string $orderId, ?string $paymentType = null): void
    {
        if (str_starts_with($orderId, 'ORDER-')) {
            $reg = EventRegistration::where('midtrans_order_id', $orderId)->first();
            if ($reg && $reg->payment_status !== 'paid') {
                // Atomic update: pastikan listener hanya di-dispatch tepat 1x meski webhook & polling bersamaan
                $affected = EventRegistration::whereKey($reg->id)
                    ->where('payment_status', '!=', 'paid')
                    ->update(['payment_status' => 'paid']);
                if ($affected > 0) {
                    EventRegistrationPaid::dispatch($reg->fresh());
                }
            }
        } elseif (str_starts_with($orderId, 'KAS-')) {
            $due = CashDue::where('midtrans_order_id', $orderId)->first();
            if ($due && $due->status !== 'paid') {
                $affected = CashDue::whereKey($due->id)
                    ->where('status', '!=', 'paid')
                    ->update([
                        'status' => 'paid',
                        'payment_method' => $paymentType ?: 'midtrans',
                        'paid_at' => now(),
                    ]);
                if ($affected > 0) {
                    CashDuePaid::dispatch($due->fresh());
                }
            }
        } elseif (str_starts_with($orderId, 'SIMDIRA-STR-')) {
            $order = MerchandiseOrder::where('midtrans_order_id', $orderId)->first();
            if ($order) {
                ExpansionApiController::settleStoreOrder($order, $paymentType ?: 'midtrans');
            }
        }
    }

    protected function markOrderFailedOrExpired(string $orderId, string $mappedStatus): void
    {
        if (str_starts_with($orderId, 'ORDER-')) {
            EventRegistration::where('midtrans_order_id', $orderId)
                ->where('payment_status', '!=', 'paid')
                ->update(['payment_status' => $mappedStatus]);
        } elseif (str_starts_with($orderId, 'SIMDIRA-STR-')) {
            MerchandiseOrder::where('midtrans_order_id', $orderId)
                ->where('payment_status', '!=', 'paid')
                ->update(['payment_status' => $mappedStatus]);
        } elseif (str_starts_with($orderId, 'KAS-')) {
            CashDue::where('midtrans_order_id', $orderId)
                ->where('status', '!=', 'paid')
                ->update([
                    'status' => 'unpaid',
                    'midtrans_snap_token' => null,
                ]);
        }
    }
}
