<?php

namespace App\Listeners;

use App\Events\InventoryLoanStatusChanged;
use App\Services\BrevoEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleInventoryLoanStatusChanged implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(InventoryLoanStatusChanged $payload): void
    {
        $loan = $payload->loan->fresh(['inventory']);
        if (! $loan || ! $loan->email) {
            return;
        }

        $statusLabels = [
            'pending' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui (Silakan Ambil Barang di Sekretariat)',
            'borrowed' => 'Sedang Dipinjam',
            'returned' => 'Telah Dikembalikan (Selesai)',
            'rejected' => 'Ditolak',
        ];
        $label = $statusLabels[$loan->status] ?? strtoupper((string) $loan->status);
        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $trackUrl = $frontendUrl . '/inventaris/lacak?code=' . urlencode((string) $loan->loan_code);

        $safeBorrower = e((string) $loan->borrower_name);
        $safeOrg = e((string) $loan->organization);
        $safeCode = e((string) $loan->loan_code);
        $safeItem = e((string) $loan->inventory?->name);
        $safeQty = (int) $loan->quantity;
        $safeLabel = e($label);
        $safeReturnDate = e((string) $loan->expected_return_date?->translatedFormat('d M Y'));
        $safeUrl = e($trackUrl);

        $html = "<h2>Update Peminjaman Inventaris HIMADIRA</h2>"
            . "<p>Halo <strong>{$safeBorrower}</strong> ({$safeOrg}),</p>"
            . "<p>Status pengajuan peminjaman inventaris kamu telah diperbarui:</p>"
            . "<ul>"
            . "<li><strong>Kode Pinjam:</strong> {$safeCode}</li>"
            . "<li><strong>Barang:</strong> {$safeItem} ({$safeQty} unit)</li>"
            . "<li><strong>Status Terbaru:</strong> {$safeLabel}</li>"
            . "<li><strong>Rencana Kembali:</strong> {$safeReturnDate}</li>"
            . "</ul>"
            . "<p>Lacak status &amp; cetak bukti peminjaman di: <a href=\"{$safeUrl}\">{$safeUrl}</a></p>";

        app(BrevoEmailService::class)->send(
            $loan->email,
            $loan->borrower_name,
            "[SIMDIRA] Status Peminjaman {$loan->loan_code}: {$label}",
            $html
        );
    }
}
