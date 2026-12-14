<?php

namespace App\Listeners;

use App\Events\EventApproved;
use App\Services\BrevoEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyEventApprovedByEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(EventApproved $payload): void
    {
        $event = $payload->event->fresh(['creator', 'division']);
        if (! $event || ! $event->creator?->email) {
            return;
        }

        $safeCreator = e((string) $event->creator->name);
        $safeTitle = e((string) $event->title);
        $safeDivision = e((string) ($event->division?->name ?? 'HIMADIRA'));
        $safeStart = e((string) $event->start_at?->translatedFormat('d M Y H:i'));
        $safeEnd = e((string) $event->end_at?->translatedFormat('d M Y H:i'));
        $safeLocation = e((string) $event->location);

        $html = "<h2>Proker Disetujui - SIMDIRA</h2>"
            . "<p>Halo <strong>{$safeCreator}</strong>,</p>"
            . "<p>Program kerja <strong>{$safeTitle}</strong> ({$safeDivision}) telah <strong>DISETUJUI</strong> oleh BPH HIMADIRA.</p>"
            . "<ul>"
            . "<li>Jadwal: {$safeStart} s.d. {$safeEnd}</li>"
            . "<li>Lokasi: {$safeLocation}</li>"
            . "</ul>"
            . "<p>Jadwal otomatis disinkronkan ke Master Kalender &amp; Google Calendar HIMADIRA.</p>";

        app(BrevoEmailService::class)->send(
            $event->creator->email,
            $event->creator->name,
            "[SIMDIRA] Proker Disetujui: {$event->title}",
            $html
        );
    }
}
