<?php

namespace App\Listeners;

use App\Events\EventApproved;
use App\Services\GoogleCalendarService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SyncEventToGoogleCalendar implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(EventApproved $payload): void
    {
        $event = $payload->event->fresh(['division']);
        if (! $event) {
            return;
        }

        $googleEventId = app(GoogleCalendarService::class)->syncEvent(
            title: $event->title,
            description: ($event->description ?? '') . "\nDivisi: " . ($event->division?->name ?? 'HIMADIRA'),
            location: $event->location ?? 'Kampus HIMADIRA',
            startAt: $event->start_at,
            endAt: $event->end_at,
            isFullDay: (bool) $event->is_full_day,
            existingGoogleEventId: $event->google_event_id,
        );

        if ($googleEventId && $googleEventId !== $event->google_event_id) {
            $event->updateQuietly(['google_event_id' => $googleEventId]);
        }
    }
}
