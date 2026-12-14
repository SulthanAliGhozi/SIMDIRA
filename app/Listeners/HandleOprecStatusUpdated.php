<?php

namespace App\Listeners;

use App\Events\OprecStatusUpdated;
use App\Services\BrevoEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleOprecStatusUpdated implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(OprecStatusUpdated $payload): void
    {
        $app = $payload->application->fresh(['batch', 'acceptedDivision']);
        if (! $app || ! $app->email) {
            return;
        }

        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');

        $statusLabels = [
            'submitted' => 'Daftar Masuk',
            'document_passed' => 'Lolos Seleksi Berkas',
            'interview' => 'Tahap Wawancara',
            'accepted' => 'Diterima',
            'rejected' => 'Belum Diterima',
        ];

        $extra = '';
        if ($payload->initialPassword) {
            $portalLoginUrl = $frontendUrl . '/login';
            $safeLoginUrl = e($portalLoginUrl);
            $safeEmail = e((string) $app->email);
            $safePassword = e((string) $payload->initialPassword);

            $extra = "<p><strong>Selamat! Akun pengurus SIMDIRA kamu telah aktif:</strong><br>"
                . "URL Masuk: <a href=\"{$safeLoginUrl}\">{$safeLoginUrl}</a><br>"
                . "Email: {$safeEmail}<br>"
                . "Password Awal: <code>{$safePassword}</code></p>";
        } elseif ($app->status === 'accepted' && $app->promoted_user_id) {
            $portalLoginUrl = $frontendUrl . '/login';
            $safeLoginUrl = e($portalLoginUrl);
            $extra = "<p><strong>Selamat!</strong> Akun Anda kini telah diaktifkan sebagai Pengurus HIMADIRA. "
                . "Silakan masuk melalui <a href=\"{$safeLoginUrl}\">{$safeLoginUrl}</a> menggunakan akun SIMDIRA yang sudah terdaftar.</p>";
        } elseif (filled($app->interview_notes)) {
            $safeNotes = e((string) $app->interview_notes);
            $extra = "<p><strong>Catatan Panitia Seleksi:</strong><br>{$safeNotes}</p>";
        }

        $safeName = e((string) $app->name);
        $safeBatch = e((string) $app->batch?->title);
        $safeCode = e((string) $app->application_code);
        $safeStatus = e($statusLabels[$app->status] ?? strtoupper((string) $app->status));
        $safeDivision = $app->acceptedDivision
            ? e((string) $app->acceptedDivision->name)
            : (($app->batch?->oprec_type === 'kepanitiaan' && filled($app->committee_division_choice))
                ? e((string) $app->committee_division_choice)
                : null);

        $html = "<h2>Update Seleksi Open Recruitment HIMADIRA</h2>"
            . "<p>Halo <strong>{$safeName}</strong>,</p>"
            . "<p>Status pendaftaran Oprec <strong>{$safeBatch}</strong> (Kode: {$safeCode}) kini: <strong>{$safeStatus}</strong>.</p>"
            . ($safeDivision ? "<p>Penempatan / Divisi: <strong>{$safeDivision}</strong></p>" : '')
            . $extra;

        app(BrevoEmailService::class)->send(
            $app->email,
            $app->name,
            "[SIMDIRA] Update Oprec {$app->application_code}",
            $html
        );
    }
}
