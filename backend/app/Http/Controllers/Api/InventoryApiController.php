<?php

namespace App\Http\Controllers\Api;

use App\Events\InventoryLoanStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryLoan;
use App\Services\AdminNotificationService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryApiController extends Controller
{
    public function index()
    {
        $inventories = Inventory::where('is_borrowable', true)->orderBy('name')->get();

        return response()->json(['inventories' => $inventories]);
    }

    public function storeLoan(Request $request)
    {
        $validated = $request->validate([
            'inventory_id' => 'required|exists:inventories,id',
            'quantity' => 'required|integer|min:1',
            'borrower_name' => 'required|string|max:120',
            'organization' => 'required|string|max:120',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:25',
            'loan_date' => 'required|date|after_or_equal:today',
            'expected_return_date' => 'required|date|after_or_equal:loan_date',
            'purpose' => 'required|string|max:500',
        ]);

        $inventory = Inventory::findOrFail($validated['inventory_id']);
        if (! $inventory->is_borrowable) {
            return response()->json(['message' => "Barang {$inventory->name} saat ini tidak dibuka untuk peminjaman umum."], 422);
        }

        // Cek ketersediaan stok pada rentang tanggal yang diajukan (loan_date..expected_return_date)
        $reservedOnDates = (int) InventoryLoan::where('inventory_id', $inventory->id)
            ->whereIn('status', ['approved', 'borrowed'])
            ->whereDate('loan_date', '<=', $validated['expected_return_date'])
            ->whereDate('expected_return_date', '>=', $validated['loan_date'])
            ->sum('quantity');
        $availableForRange = max(0, $inventory->total_stock - $reservedOnDates);

        // Jika peminjaman dimulai hari ini, tetap pastikan stok fisik sekarang mencukupi
        $effectiveMax = $validated['loan_date'] <= now()->toDateString()
            ? min($inventory->available_stock, $availableForRange)
            : $availableForRange;

        if ($validated['quantity'] > $effectiveMax) {
            return response()->json([
                'message' => "Jumlah pinjam melebihi kuota stok tersedia pada tanggal tersebut (tersedia {$effectiveMax} unit).",
            ], 422);
        }

        $loan = InventoryLoan::create(array_merge($validated, ['status' => 'pending']));
        InventoryLoanStatusChanged::dispatch($loan);

        AdminNotificationService::notifyRoles(
            ['super_admin', 'pimpinan', 'ketua_departemen', 'wakil_departemen'],
            'Pengajuan Pinjam Inventaris Baru',
            "{$loan->borrower_name} ({$loan->organization}) mengajukan pinjam {$loan->quantity}x {$inventory->name} ({$loan->loan_code}).",
            'warning',
            '/admin/inventory-loans',
            'Tinjau Peminjaman'
        );

        return response()->json(['loan_code' => $loan->loan_code, 'loan' => $loan], 201);
    }

    public function trackLoan(string $code)
    {
        $normalized = strtoupper(trim($code));
        $loan = InventoryLoan::with('inventory')
            ->whereRaw('UPPER(loan_code) = ?', [$normalized])
            ->first();

        if (! $loan) {
            return response()->json(['loan_code' => null, 'loan' => null]);
        }

        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');

        return response()->json([
            'loan_code' => $loan->loan_code,
            'loan' => [
                'id' => $loan->id,
                'loan_code' => $loan->loan_code,
                'inventory_name' => $loan->inventory?->name,
                'inventory_code' => $loan->inventory?->code,
                'quantity' => $loan->quantity,
                'borrower_name' => $loan->borrower_name,
                'organization' => $loan->organization,
                'email' => $loan->email,
                'phone' => $loan->phone,
                'loan_date_label' => $loan->loan_date?->translatedFormat('d M Y'),
                'expected_return_label' => $loan->expected_return_date?->translatedFormat('d M Y'),
                'purpose' => $loan->purpose,
                'status' => $loan->status,
                'notes' => $loan->notes,
            ],
            'qr_data_uri' => QrCodeService::toDataUri("{$frontendUrl}/inventaris/lacak?code={$loan->loan_code}"),
        ]);
    }

    public function approveLoan(int $id)
    {
        $result = DB::transaction(function () use ($id) {
            $loan = InventoryLoan::whereKey($id)->lockForUpdate()->first();
            if (! $loan) {
                return ['status' => 'not_found'];
            }
            if ($loan->status !== 'pending') {
                return ['status' => 'invalid_state', 'current_status' => $loan->status];
            }

            $loan->update(['status' => 'approved']);

            return ['status' => 'approved', 'loan' => $loan];
        });

        if ($result['status'] === 'not_found') {
            abort(404, 'Data peminjaman inventaris tidak ditemukan.');
        }
        if ($result['status'] === 'invalid_state') {
            return response()->json([
                'message' => "Persetujuan hanya berlaku untuk peminjaman berstatus pending (status saat ini: {$result['current_status']}).",
            ], 422);
        }

        InventoryLoanStatusChanged::dispatch($result['loan']);

        return response()->json(['status' => 'approved']);
    }

    public function handoverLoan(int $id)
    {
        $result = DB::transaction(function () use ($id) {
            $loan = InventoryLoan::whereKey($id)->lockForUpdate()->first();
            if (! $loan) {
                return ['status' => 'not_found'];
            }

            if (! in_array($loan->status, ['pending', 'approved'], true)) {
                return [
                    'status' => 'invalid_state',
                    'current_status' => $loan->status,
                ];
            }

            $inv = Inventory::whereKey($loan->inventory_id)->lockForUpdate()->first();
            if (! $inv || $inv->available_stock < $loan->quantity) {
                return ['status' => 'insufficient_stock'];
            }

            $inv->decrement('available_stock', $loan->quantity);
            $loan->update(['status' => 'borrowed']);

            return ['status' => 'borrowed', 'loan' => $loan];
        });

        if ($result['status'] === 'not_found') {
            abort(404, 'Data peminjaman inventaris tidak ditemukan.');
        }

        if ($result['status'] === 'invalid_state') {
            return response()->json([
                'message' => "Serah terima hanya dapat dilakukan untuk peminjaman berstatus pending atau approved (status saat ini: {$result['current_status']}).",
            ], 422);
        }

        if ($result['status'] === 'insufficient_stock') {
            return response()->json(['message' => 'Stok barang tidak mencukupi!'], 422);
        }

        InventoryLoanStatusChanged::dispatch($result['loan']);

        return response()->json(['status' => 'borrowed']);
    }

    public function returnLoan(Request $request, int $id)
    {
        $validated = $request->validate([
            'return_condition' => 'required|in:baik,rusak_ringan,rusak_berat',
            'notes' => 'nullable|string|max:500',
        ]);

        $result = DB::transaction(function () use ($id, $validated) {
            $loan = InventoryLoan::whereKey($id)->lockForUpdate()->first();
            if (! $loan) {
                return ['status' => 'not_found'];
            }

            if ($loan->status !== 'borrowed') {
                return [
                    'status' => 'invalid_state',
                    'current_status' => $loan->status,
                ];
            }

            $inv = Inventory::whereKey($loan->inventory_id)->lockForUpdate()->first();
            if ($inv) {
                if ($validated['return_condition'] === 'rusak_berat') {
                    // Jangan kembalikan barang rusak berat ke stok layak pinjam tanpa perbaikan/inspeksi Ekraf
                    $inv->update([
                        'condition' => 'rusak_berat',
                    ]);
                } else {
                    $inv->update([
                        'available_stock' => min($inv->total_stock, $inv->available_stock + $loan->quantity),
                        'condition' => $validated['return_condition'] === 'rusak_ringan' && $inv->condition === 'baik'
                            ? 'rusak_ringan'
                            : $inv->condition,
                    ]);
                }
            }

            $notes = $validated['notes'] ?? $loan->notes;
            if ($validated['return_condition'] === 'rusak_berat') {
                $notes = trim(($notes ? $notes . ' · ' : '') . 'Dikembalikan rusak berat (stok tidak dikembalikan otomatis sebelum perbaikan).');
            }

            $loan->update([
                'status' => 'returned',
                'actual_return_date' => now()->toDateString(),
                'return_condition' => $validated['return_condition'],
                'notes' => $notes,
            ]);

            return ['status' => 'returned', 'loan' => $loan];
        });

        if ($result['status'] === 'not_found') {
            abort(404, 'Data peminjaman inventaris tidak ditemukan.');
        }

        if ($result['status'] === 'invalid_state') {
            return response()->json([
                'message' => "Pengembalian hanya dapat diproses untuk peminjaman berstatus sedang dipinjam (status saat ini: {$result['current_status']}).",
            ], 422);
        }

        InventoryLoanStatusChanged::dispatch($result['loan']);

        return response()->json(['status' => 'returned']);
    }

    public function rejectLoan(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $loan = InventoryLoan::whereKey($id)->lockForUpdate()->first();
            if (! $loan) {
                return ['status' => 'not_found'];
            }
            if ($loan->status !== 'pending') {
                return ['status' => 'invalid_state', 'current_status' => $loan->status];
            }

            $loan->update([
                'status' => 'rejected',
                'notes' => (string) $request->input('notes', 'Ditolak oleh logistik'),
            ]);

            return ['status' => 'rejected', 'loan' => $loan];
        });

        if ($result['status'] === 'not_found') {
            abort(404, 'Data peminjaman inventaris tidak ditemukan.');
        }
        if ($result['status'] === 'invalid_state') {
            return response()->json([
                'message' => "Penolakan hanya dapat diproses pada pengajuan berstatus pending (status saat ini: {$result['current_status']}).",
            ], 422);
        }

        InventoryLoanStatusChanged::dispatch($result['loan']);

        return response()->json(['status' => 'rejected']);
    }
}
