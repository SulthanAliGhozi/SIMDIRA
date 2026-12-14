<?php

namespace App\Listeners;

use App\Events\EventRegistrationPaid;
use App\Models\Transaction;
use App\Services\BrevoEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Queue\InteractsWithQueue;

class HandleEventRegistrationPaid implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(EventRegistrationPaid $payload): void
    {
        $reg = $payload->registration->fresh(['event']);
        if (! $reg || ! $reg->event || ! in_array($reg->payment_status, ['paid', 'free'], true)) {
            return;
        }

        // Auto record income to Cash Flow if paid ticket (idempotent with DB unique constraint)
        if ($reg->amount_paid > 0) {
            try {
                Transaction::firstOrCreate(
                    [
                        'reference_type' => $reg::class,
                        'reference_id' => $reg->id,
                    ],
                    [
                        'cabinet_id' => $reg->event->cabinet_id,
                        'event_id' => $reg->event_id,
                        'type' => 'income',
                        'category' => 'Tiket Event',
                        'amount' => $reg->amount_paid,
                        'transaction_date' => now()->toDateString(),
                        'description' => "Pembayaran HTM {$reg->event->title} oleh {$reg->name} ({$reg->registration_code})",
                    ]
                );
            } catch (QueryException) {
                // Concurrent worker inserted first
            }
        }

        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $ticketUrl = $frontendUrl . '/event/tiket/' . rawurlencode((string) $reg->registration_code);

        $safeName = e((string) $reg->name);
        $safeTitle = e((string) $reg->event->title);
        $safeCode = e((string) $reg->registration_code);
        $safeDate = e((string) $reg->event->start_at?->translatedFormat('d M Y H:i'));
        $safeLocation = e((string) $reg->event->location);
        $safeUrl = e($ticketUrl);

        $html = "<h2>E-Tiket Event HIMADIRA</h2>"
            . "<p>Halo <strong>{$safeName}</strong>,</p>"
            . "<p>Pendaftaran kamu untuk <strong>{$safeTitle}</strong> telah terkonfirmasi!</p>"
            . "<p><strong>Kode Tiket:</strong> {$safeCode}<br>"
            . "<strong>Jadwal:</strong> {$safeDate}<br>"
            . "<strong>Lokasi:</strong> {$safeLocation}</p>"
            . "<p>Buka &amp; simpan E-Tiket QR Code kamu di sini: <a href=\"{$safeUrl}\">{$safeUrl}</a></p>";

        app(BrevoEmailService::class)->send(
            $reg->email,
            $reg->name,
            "[SIMDIRA] E-Tiket Event: {$reg->event->title}",
            $html
        );
    }
}
