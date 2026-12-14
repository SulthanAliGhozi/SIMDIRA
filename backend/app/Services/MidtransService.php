<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function isConfigured(): bool
    {
        return filled(config('simdira.midtrans.server_key')) && filled(config('simdira.midtrans.client_key'));
    }

    /**
     * Create Midtrans Snap Token for Event Tickets or Cash Dues.
     *
     * @return array{snap_token: string|null, redirect_url: string|null, is_simulated: bool}
     */
    public function createSnapTransaction(
        string $orderId,
        int $grossAmount,
        string $itemName,
        string $customerName,
        string $customerEmail,
        string $customerPhone,
        ?string $callbackUrl = null
    ): array {
        if (! $this->isConfigured()) {
            Log::info('[SIMDIRA][Midtrans] MIDTRANS_SERVER_KEY belum diisi.', [
                'order_id' => $orderId,
                'amount' => $grossAmount,
            ]);

            return [
                'snap_token' => null,
                'redirect_url' => null,
                'is_simulated' => true,
            ];
        }

        $serverKey = (string) config('simdira.midtrans.server_key');
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => $orderId,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr($itemName, 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'email' => $customerEmail,
                'phone' => $customerPhone,
            ],
        ];

        if (filled($callbackUrl)) {
            $payload['callbacks'] = [
                'finish' => $callbackUrl,
                'unfinish' => $callbackUrl,
                'error' => $callbackUrl,
            ];
        }

        $response = Http::timeout(15)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post((string) config('simdira.midtrans.snap_url'), $payload);

        if ($response->failed()) {
            Log::error('[SIMDIRA][Midtrans Snap Error]', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'snap_token' => null,
                'redirect_url' => null,
                'is_simulated' => false,
            ];
        }

        return [
            'snap_token' => $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
            'is_simulated' => false,
        ];
    }

    /**
     * Query real-time payment status directly from Midtrans Core API (/v2/{orderId}/status).
     *
     * @return array{transaction_status: string, payment_type: string|null, settlement_time: string|null}|null
     */
    public function getTransactionStatus(string $orderId): ?array
    {
        if (! $this->isConfigured() || trim($orderId) === '') {
            return null;
        }

        $serverKey = (string) config('simdira.midtrans.server_key');
        $apiUrl = rtrim((string) config('simdira.midtrans.api_url', 'https://api.sandbox.midtrans.com'), '/');

        try {
            $response = Http::timeout(10)
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->get("{$apiUrl}/v2/{$orderId}/status");

            if ($response->failed()) {
                return null;
            }

            $status = $response->json('transaction_status');
            if (! is_string($status) || $status === '') {
                return null;
            }

            return [
                'transaction_status' => $status,
                'payment_type' => $response->json('payment_type'),
                'settlement_time' => $response->json('settlement_time'),
            ];
        } catch (\Throwable $e) {
            Log::warning('[SIMDIRA][Midtrans Status Check Error] ' . $e->getMessage());

            return null;
        }
    }

    public static function mapStatus(string $midtransStatus): string
    {
        return match ($midtransStatus) {
            'settlement', 'capture' => 'paid',
            'expire' => 'expired',
            'deny', 'cancel' => 'failed',
            default => 'pending',
        };
    }

    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('simdira.midtrans.server_key');
        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }
}
