<?php

namespace App\Http\Controllers\Api;

use App\Events\CashDuePaid;
use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FinanceApiController extends Controller
{
    public function summary()
    {
        $cabinet = Cabinet::active();
        $transactions = Transaction::with(['event', 'creator'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderBy('transaction_date')
            ->get();

        $totalIncome = (int) $transactions->where('type', 'income')->sum('amount');
        $totalExpense = (int) $transactions->where('type', 'expense')->sum('amount');

        return response()->json([
            'cabinet_name' => $cabinet?->name,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance' => $totalIncome - $totalExpense,
            'transactions' => $transactions,
        ]);
    }

    public function showCashDue(Request $request, int $id)
    {
        $due = CashDue::with(['user', 'cabinet'])->findOrFail($id);

        // Proteksi kepemilikan (Anti-IDOR): hanya pemilik tagihan yang boleh melihat token & membayar via Midtrans
        $requesterId = (int) $request->query('requester_user_id', 0);
        if ($requesterId <= 0 || $requesterId !== (int) $due->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat mengakses dan membayar tagihan iuran kas milik akun Anda sendiri.',
            ], 403);
        }

        $midtrans = app(MidtransService::class);

        if ($due->status !== 'paid' && filled($due->midtrans_order_id) && $midtrans->isConfigured()) {
            $tx = $midtrans->getTransactionStatus((string) $due->midtrans_order_id);
            if ($tx !== null && MidtransService::mapStatus($tx['transaction_status']) === 'paid') {
                $affected = CashDue::whereKey($due->id)
                    ->where('status', '!=', 'paid')
                    ->update([
                        'status' => 'paid',
                        'payment_method' => 'midtrans',
                        'paid_at' => now(),
                    ]);
                $due->refresh();
                if ($affected > 0) {
                    CashDuePaid::dispatch($due);
                }
            }
        }

        if ($due->status !== 'paid' && blank($due->midtrans_snap_token) && $midtrans->isConfigured()) {
            $orderId = 'KAS-' . $due->id . '-' . strtoupper(Str::random(5));
            $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
            $snap = $midtrans->createSnapTransaction(
                orderId: $orderId,
                grossAmount: $due->amount,
                itemName: "Iuran Kas {$due->period_label}",
                customerName: $due->user?->name ?? 'Pengurus HIMADIRA',
                customerEmail: $due->user?->email ?? 'pengurus@simdira.test',
                customerPhone: $due->user?->phone ?? '081234567890',
                callbackUrl: "{$frontendUrl}/kas/bayar/{$due->id}",
            );

            $due->update([
                'midtrans_order_id' => $orderId,
                'midtrans_snap_token' => $snap['snap_token'],
                'payment_method' => 'midtrans',
            ]);
        }

        return response()->json([
            'cash_due' => [
                'id' => $due->id,
                'user_id' => $due->user_id,
                'period_label' => $due->period_label,
                'cabinet_name' => $due->cabinet?->name,
                'user_name' => $due->user?->name,
                'amount' => $due->amount,
                'status' => $due->status,
                'payment_method' => $due->payment_method,
                'proof_image' => $due->proof_image,
                'midtrans_order_id' => $due->midtrans_order_id,
                'midtrans_snap_token' => $due->midtrans_snap_token,
            ],
            'midtrans_client_key' => config('simdira.midtrans.client_key'),
            'midtrans_snap_js' => config('simdira.midtrans.snap_js_url'),
            'is_midtrans_real' => $midtrans->isConfigured(),
        ]);
    }

    public function uploadProof(Request $request, int $id)
    {
        $due = CashDue::with('user')->findOrFail($id);

        $validated = $request->validate([
            'requester_user_id' => 'required|integer',
            'proof_image' => 'required|string|max:255',
        ]);

        if ((int) $validated['requester_user_id'] !== (int) $due->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat mengunggah bukti pembayaran untuk tagihan milik akun sendiri.',
            ], 403);
        }

        if ($due->status === 'paid') {
            return response()->json([
                'message' => 'Iuran kas periode ini sudah berstatus lunas.',
            ], 422);
        }

        $due->update([
            'proof_image' => $validated['proof_image'],
            'payment_method' => 'transfer_manual',
            'status' => 'pending',
        ]);

        \App\Services\AdminNotificationService::notifyRoles(
            ['super_admin', 'kepala_biro', 'biro_adkeu'],
            'Bukti Transfer Kas Diunggah',
            "{$due->user?->name} mengunggah bukti pembayaran iuran kas {$due->period_label} (Rp " . number_format($due->amount, 0, ',', '.') . ').',
            'info',
            '/admin/cash-dues',
            'Verifikasi Kas'
        );

        return response()->json([
            'message' => 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Biro Adkeu.',
            'status' => $due->status,
            'proof_image' => $due->proof_image,
        ]);
    }

    public function approveCashDue(int $id)
    {
        $due = CashDue::findOrFail($id);
        if ($due->status === 'paid') {
            return response()->json([
                'status' => 'paid',
                'cash_due_id' => $due->id,
                'message' => 'Iuran kas sudah berstatus lunas.',
            ]);
        }

        $affected = CashDue::whereKey($due->id)
            ->where('status', '!=', 'paid')
            ->update([
                'status' => 'paid',
                'payment_method' => $due->payment_method ?: 'manual',
                'paid_at' => now(),
            ]);

        if ($affected > 0) {
            CashDuePaid::dispatch($due->fresh());
        }

        return response()->json(['status' => 'paid', 'cash_due_id' => $due->id]);
    }
}
