<?php

namespace App\Listeners;

use App\Events\CashDuePaid;
use App\Models\Transaction;
use App\Services\BrevoEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Queue\InteractsWithQueue;

class HandleCashDuePaid implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(CashDuePaid $payload): void
    {
        $due = $payload->cashDue->fresh(['user']);
        if (! $due || $due->status !== 'paid') {
            return;
        }

        try {
            Transaction::firstOrCreate(
                [
                    'reference_type' => $due::class,
                    'reference_id' => $due->id,
                ],
                [
                    'cabinet_id' => $due->cabinet_id,
                    'type' => 'income',
                    'category' => 'Iuran Kas Pengurus',
                    'amount' => $due->amount,
                    'transaction_date' => now()->toDateString(),
                    'description' => "Iuran kas {$due->period_label} - {$due->user?->name}",
                ]
            );
        } catch (QueryException) {
            // Concurrent worker inserted first
        }

        if ($due->user?->email) {
            $amountFmt = e('Rp ' . number_format($due->amount, 0, ',', '.'));
            $safeName = e((string) $due->user->name);
            $safePeriod = e((string) $due->period_label);
            $html = "<h2>Kuitansi Iuran Kas - SIMDIRA</h2>"
                . "<p>Halo <strong>{$safeName}</strong>,</p>"
                . "<p>Pembayaran iuran kas periode <strong>{$safePeriod}</strong> sebesar <strong>{$amountFmt}</strong> telah tercatat <strong>LUNAS</strong> dan masuk otomatis ke Arus Kas HIMADIRA.</p>";

            app(BrevoEmailService::class)->send(
                $due->user->email,
                $due->user->name,
                "[SIMDIRA] Kuitansi Iuran Kas {$due->period_label}",
                $html
            );
        }
    }
}
