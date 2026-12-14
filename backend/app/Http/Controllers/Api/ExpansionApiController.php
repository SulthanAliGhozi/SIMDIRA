<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\Election;
use App\Models\ElectionVote;
use App\Models\MerchandiseOrder;
use App\Models\MerchandiseProduct;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpansionApiController extends Controller
{
    // =========================================================================
    // 1. DIRA STORE (MERCHANDISE & PDH EKRAF + MIDTRANS + AUTO ARUS KAS)
    // =========================================================================

    public function storeCatalog()
    {
        $products = MerchandiseProduct::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (MerchandiseProduct $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'category' => $p->category,
                'price' => $p->price,
                'stock' => $p->stock,
                'sizes' => $p->sizes ?? [],
                'image' => $p->image,
                'description' => $p->description,
            ])
            ->values();

        return response()->json(['products' => $products]);
    }

    public function createStoreOrder(Request $request)
    {
        $validated = $request->validate([
            'merchandise_product_id' => 'required|exists:merchandise_products,id',
            'user_id' => 'nullable|integer|exists:users,id',
            'buyer_name' => 'required|string|max:120',
            'buyer_nim' => 'nullable|string|max:30',
            'buyer_email' => 'required|email|max:120',
            'buyer_phone' => 'required|string|max:25',
            'size' => 'nullable|string|max:20',
            'quantity' => 'required|integer|min:1|max:20',
            'notes' => 'nullable|string|max:500',
        ]);

        $txResult = DB::transaction(function () use ($validated) {
            $product = MerchandiseProduct::where('is_active', true)
                ->whereKey($validated['merchandise_product_id'])
                ->lockForUpdate()
                ->first();

            if (! $product) {
                return ['status' => 'not_found'];
            }

            if ($validated['quantity'] > $product->stock) {
                return [
                    'status' => 'out_of_stock',
                    'product_name' => $product->name,
                    'stock' => $product->stock,
                ];
            }

            $total = $product->price * $validated['quantity'];
            $order = MerchandiseOrder::create([
                'merchandise_product_id' => $product->id,
                'user_id' => $validated['user_id'] ?? null,
                'buyer_name' => trim($validated['buyer_name']),
                'buyer_nim' => ! empty($validated['buyer_nim']) ? trim($validated['buyer_nim']) : null,
                'buyer_email' => strtolower(trim($validated['buyer_email'])),
                'buyer_phone' => trim($validated['buyer_phone']),
                'size' => ! empty($validated['size']) ? trim((string) $validated['size']) : null,
                'quantity' => $validated['quantity'],
                'total_amount' => $total,
                'payment_status' => 'pending',
                'order_status' => 'processing',
                'notes' => $validated['notes'] ?? null,
            ]);

            return [
                'status' => 'created',
                'order' => $order,
                'product' => $product,
                'total' => $total,
            ];
        });

        if ($txResult['status'] === 'not_found') {
            return response()->json(['message' => 'Produk merchandise tidak ditemukan atau sudah nonaktif.'], 404);
        }

        if ($txResult['status'] === 'out_of_stock') {
            return response()->json([
                'message' => "Stok {$txResult['product_name']} hanya tersisa {$txResult['stock']} pcs.",
            ], 422);
        }

        /** @var MerchandiseOrder $order */
        $order = $txResult['order'];
        /** @var MerchandiseProduct $product */
        $product = $txResult['product'];
        $total = (int) $txResult['total'];

        $midtrans = app(MidtransService::class);
        if ($midtrans->isConfigured() && $total > 0) {
            $orderId = 'SIMDIRA-STR-' . $order->id . '-' . time();
            $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
            $snap = $midtrans->createSnapTransaction(
                orderId: $orderId,
                grossAmount: $total,
                itemName: "Dira Store: {$product->name} x{$order->quantity}",
                customerName: $order->buyer_name,
                customerEmail: $order->buyer_email,
                customerPhone: $order->buyer_phone,
                callbackUrl: "{$frontendUrl}/toko/pesanan/{$order->order_code}",
            );
            $order->update([
                'midtrans_order_id' => $orderId,
                'midtrans_snap_token' => $snap['snap_token'] ?? null,
            ]);
        }

        AdminNotificationService::notifyRoles(
            ['super_admin', 'ketua_departemen', 'wakil_departemen', 'biro_adkeu'],
            'Pesanan Dira Store Baru',
            "{$order->buyer_name} memesan {$order->quantity}x {$product->name} (Rp " . number_format($total, 0, ',', '.') . ") [{$order->order_code}].",
            'info',
            '/admin/merchandise-orders',
            'Lihat Pesanan'
        );

        return response()->json([
            'order_code' => $order->order_code,
            'total_amount' => $order->total_amount,
            'midtrans_order_id' => $order->midtrans_order_id,
            'midtrans_snap_token' => $order->midtrans_snap_token,
        ], 201);
    }

    public function showStoreOrder(string $code)
    {
        $order = MerchandiseOrder::with('product')
            ->where('order_code', strtoupper(trim($code)))
            ->firstOrFail();

        $midtrans = app(MidtransService::class);
        if ($order->payment_status === 'pending' && filled($order->midtrans_order_id) && $midtrans->isConfigured()) {
            $tx = $midtrans->getTransactionStatus((string) $order->midtrans_order_id);
            if ($tx !== null) {
                $mapped = MidtransService::mapStatus($tx['transaction_status']);
                if ($mapped === 'paid') {
                    self::settleStoreOrder($order, $tx['payment_type'] ?? 'midtrans');
                } elseif (in_array($mapped, ['expired', 'failed'], true)) {
                    $order->update(['payment_status' => $mapped]);
                }
            }
        }

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'product_name' => $order->product?->name,
                'product_image' => $order->product?->image,
                'product_category' => $order->product?->category,
                'buyer_name' => $order->buyer_name,
                'buyer_nim' => $order->buyer_nim,
                'buyer_email' => $order->buyer_email,
                'buyer_phone' => $order->buyer_phone,
                'size' => $order->size,
                'quantity' => $order->quantity,
                'total_amount' => $order->total_amount,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'proof_image' => $order->proof_image,
                'midtrans_order_id' => $order->midtrans_order_id,
                'midtrans_snap_token' => $order->midtrans_snap_token,
                'order_status' => $order->order_status,
                'paid_label' => $order->paid_at?->translatedFormat('d M Y, H:i'),
                'created_label' => $order->created_at?->translatedFormat('d M Y, H:i'),
            ],
            'midtrans_client_key' => config('simdira.midtrans.client_key'),
            'midtrans_snap_js' => config('simdira.midtrans.snap_js_url'),
            'is_midtrans_real' => $midtrans->isConfigured(),
        ]);
    }

    public function uploadStoreProof(Request $request, string $code)
    {
        $validated = $request->validate([
            'proof_image' => 'required|string|max:255',
        ]);

        $order = MerchandiseOrder::with('product')
            ->where('order_code', strtoupper(trim($code)))
            ->firstOrFail();

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Pesanan ini sudah lunas.'], 422);
        }

        $order->update([
            'proof_image' => $validated['proof_image'],
            'payment_method' => 'transfer_manual',
            'payment_status' => 'awaiting_verification',
        ]);

        AdminNotificationService::notifyRoles(
            ['super_admin', 'ketua_departemen', 'biro_adkeu'],
            'Bukti Transfer Dira Store',
            "{$order->buyer_name} mengunggah bukti pembayaran untuk {$order->order_code} ({$order->product?->name}).",
            'warning',
            '/admin/merchandise-orders',
            'Verifikasi Pesanan'
        );

        return response()->json(['message' => 'Bukti transfer berhasil diunggah. Menunggu verifikasi Ekraf / Adkeu.']);
    }

    public function approveStoreOrder(int $id)
    {
        $order = MerchandiseOrder::with('product')->findOrFail($id);
        self::settleStoreOrder($order, $order->payment_method ?: 'transfer_manual');

        return response()->json(['status' => 'paid', 'order_code' => $order->order_code]);
    }

    /**
     * Atomically settle a Dira Store order, decrement product stock under row lock,
     * and record income into Cash Flow (idempotent).
     */
    public static function settleStoreOrder(MerchandiseOrder $order, ?string $paymentType = null): void
    {
        DB::transaction(function () use ($order, $paymentType) {
            $lockedOrder = MerchandiseOrder::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder || $lockedOrder->payment_status === 'paid') {
                return;
            }

            $product = MerchandiseProduct::whereKey($lockedOrder->merchandise_product_id)
                ->lockForUpdate()
                ->first();

            $lockedOrder->update([
                'payment_status' => 'paid',
                'payment_method' => $paymentType ?: ($lockedOrder->payment_method ?: 'midtrans'),
                'paid_at' => now(),
            ]);

            if ($product && $lockedOrder->quantity > 0) {
                $newStock = max(0, $product->stock - $lockedOrder->quantity);
                $product->update(['stock' => $newStock]);
            }

            $cabinet = Cabinet::active();
            if ($cabinet && $lockedOrder->total_amount > 0) {
                Transaction::firstOrCreate(
                    [
                        'reference_type' => MerchandiseOrder::class,
                        'reference_id' => $lockedOrder->id,
                    ],
                    [
                        'cabinet_id' => $cabinet->id,
                        'type' => 'income',
                        'category' => 'Dira Store (Ekraf)',
                        'amount' => $lockedOrder->total_amount,
                        'transaction_date' => now()->toDateString(),
                        'description' => "Dira Store [{$lockedOrder->order_code}] - {$product?->name} x{$lockedOrder->quantity} ({$lockedOrder->buyer_name})",
                    ]
                );
            }
        });

        $order->refresh();
    }

    protected function markOrderPaid(MerchandiseOrder $order, string $method): void
    {
        self::settleStoreOrder($order, $method);
    }

    // =========================================================================
    // 2. E-VOTING PEMIRA HIMADIRA (LUBER JURDIL + LIVE QUICK COUNT + STRUK)
    // =========================================================================

    protected function isPengurusUser(User $user): bool
    {
        return $user->hasAnyRole(AuthApiController::PENGURUS_ROLES) || ! blank($user->division_id);
    }

    public function pemira(Request $request)
    {
        $election = Election::with(['candidates' => fn ($q) => $q->withCount('votes')->orderBy('candidate_number')])
            ->where('is_active', true)
            ->latest('start_at')
            ->first();

        if (! $election) {
            return response()->json(['election' => null]);
        }

        $totalVotes = $election->votes()->count();
        $totalDpt = $election->voter_scope === 'pengurus_only'
            ? User::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNotNull('division_id')
                        ->orWhereHas('roles', fn ($rq) => $rq->whereIn('name', AuthApiController::PENGURUS_ROLES));
                })
                ->count()
            : User::where('is_active', true)->count();
        $turnoutPct = $totalDpt > 0 ? round(($totalVotes / $totalDpt) * 100, 1) : 0.0;

        $userId = $request->query('user_id') ? (int) $request->query('user_id') : null;
        $userNim = $request->query('nim') ? trim((string) $request->query('nim')) : null;

        $myVote = null;
        if ($userId || $userNim) {
            $myVote = ElectionVote::where('election_id', $election->id)
                ->where(function ($q) use ($userId, $userNim) {
                    if ($userId) {
                        $q->where('user_id', $userId);
                    }
                    if ($userNim) {
                        $q->orWhere('voter_nim', $userNim);
                    }
                })
                ->first();
        }

        $canVote = true;
        $cannotVoteReason = null;

        if (! $election->is_open) {
            $canVote = false;
            $cannotVoteReason = 'Pemungutan suara Pemira saat ini sedang ditutup.';
        } elseif ($myVote !== null) {
            $canVote = false;
            $cannotVoteReason = 'Anda sudah menggunakan hak suara pada Pemira ini (1 NIM = 1 Suara).';
        } elseif ($userId) {
            $voter = User::with('roles')->find($userId);
            if (! $voter || ! $voter->is_active) {
                $canVote = false;
                $cannotVoteReason = 'Akun Anda tidak aktif dalam daftar pemilih tetap (DPT).';
            } elseif ($election->voter_scope === 'pengurus_only' && ! $this->isPengurusUser($voter)) {
                $canVote = false;
                $cannotVoteReason = 'Pemira ini dikhususkan untuk pengurus aktif HIMADIRA.';
            }
        }

        $candidates = $election->candidates->map(function ($c) use ($totalVotes, $election) {
            $count = (int) ($c->votes_count ?? 0);
            $pct = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0.0;

            return [
                'id' => $c->id,
                'candidate_number' => $c->candidate_number,
                'chair_name' => $c->chair_name,
                'vice_name' => $c->vice_name,
                'tagline' => $c->tagline,
                'photo' => $c->photo,
                'vision' => $c->vision,
                'mission' => $c->mission,
                'work_programs' => $c->work_programs ?? [],
                'votes_count' => $election->show_live_results ? $count : null,
                'percentage' => $election->show_live_results ? $pct : null,
            ];
        })->values();

        return response()->json([
            'election' => [
                'id' => $election->id,
                'title' => $election->title,
                'slug' => $election->slug,
                'description' => $election->description,
                'voter_scope' => $election->voter_scope ?? 'all',
                'start_iso' => $election->start_at?->toIso8601String(),
                'end_iso' => $election->end_at?->toIso8601String(),
                'server_now_iso' => now()->toIso8601String(),
                'start_label' => $election->start_at?->translatedFormat('d F Y, H:i'),
                'end_label' => $election->end_at?->translatedFormat('d F Y, H:i'),
                'is_open' => $election->is_open,
                'is_upcoming' => $election->is_active && now()->lt($election->start_at),
                'is_ended' => now()->gt($election->end_at),
                'show_live_results' => (bool) $election->show_live_results,
                'total_votes' => $totalVotes,
                'total_dpt' => $totalDpt,
                'turnout_pct' => $turnoutPct,
                'has_voted' => $myVote !== null,
                'can_vote' => $canVote,
                'cannot_vote_reason' => $cannotVoteReason,
                'receipt_code' => $myVote?->receipt_code,
                'voted_at_label' => $myVote?->voted_at?->translatedFormat('d M Y, H:i'),
                'updated_at_label' => now()->format('H:i:s'),
                'candidates' => $candidates,
            ],
        ]);
    }

    public function castVote(Request $request, string $slug)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'candidate_id' => 'required|integer|exists:election_candidates,id',
        ]);

        $election = Election::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (! $election->is_open) {
            return response()->json(['message' => 'Pemungutan suara Pemira saat ini sedang ditutup.'], 422);
        }

        $user = User::with(['division', 'roles'])->findOrFail($validated['user_id']);
        if (! $user->is_active) {
            return response()->json(['message' => 'Akun Anda tidak aktif dalam daftar pemilih tetap (DPT).'], 422);
        }

        if ($election->voter_scope === 'pengurus_only' && ! $this->isPengurusUser($user)) {
            return response()->json(['message' => 'Pemira ini dikhususkan untuk pengurus aktif HIMADIRA.'], 422);
        }

        $nim = trim((string) ($user->nim ?: ('UID-' . $user->id)));
        $candidate = $election->candidates()->findOrFail($validated['candidate_id']);

        $receiptCode = DB::transaction(function () use ($election, $user, $nim, $candidate) {
            $exists = ElectionVote::where('election_id', $election->id)
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('voter_nim', $nim))
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return null;
            }

            $code = 'VOTE-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

            ElectionVote::create([
                'election_id' => $election->id,
                'election_candidate_id' => $candidate->id,
                'user_id' => $user->id,
                'voter_nim' => $nim,
                'voter_name' => $user->name,
                'receipt_code' => $code,
                'voter_unit' => $user->division?->name ?? 'Mahasiswa D3 RPLA',
                'voted_at' => now(),
            ]);

            return $code;
        });

        if ($receiptCode === null) {
            return response()->json(['message' => 'Anda sudah menggunakan hak suara pada Pemira ini (1 NIM = 1 Suara).'], 422);
        }

        return response()->json([
            'receipt_code' => $receiptCode,
            'message' => "Suara sah Anda telah dicatat secara rahasia! Nomor Bukti Partisipasi: {$receiptCode}",
        ], 201);
    }
}
