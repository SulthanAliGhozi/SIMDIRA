<?php

namespace App\Filament\Widgets;

use App\Models\Cabinet;
use App\Models\Event;
use App\Models\Meeting;
use Carbon\Carbon;
use Guava\Calendar\Filament\CalendarWidget;
use Guava\Calendar\ValueObjects\CalendarEvent;
use Guava\Calendar\ValueObjects\FetchInfo;
use Illuminate\Support\Collection;

class CabinetCalendarWidget extends CalendarWidget
{
    protected static bool $isDiscovered = false;

    protected bool $eventClickEnabled = false;

    protected bool $dayMaxEvents = true;

    public function getOptions(): array
    {
        return array_merge(parent::getOptions(), [
            'dayMaxEvents' => 3,
            'eventTimeFormat' => [
                'hour' => '2-digit',
                'minute' => '2-digit',
                'hour12' => false,
            ],
        ]);
    }

    protected function getEvents(FetchInfo $info): Collection
    {
        $tz = 'Asia/Jakarta';
        $cabinetId = Cabinet::active()?->id;
        $items = collect();

        $events = Event::with(['scheduleTag', 'division'])
            ->when($cabinetId, fn ($q) => $q->where('cabinet_id', $cabinetId))
            ->whereIn('status', ['pending', 'approved', 'completed'])
            ->where('end_at', '>=', $info->start)
            ->where('start_at', '<=', $info->end)
            ->get();

        foreach ($events as $event) {
            $prefix = match (true) {
                (bool) $event->scheduleTag?->is_blackout => '[BLACKOUT] ',
                $event->status === 'pending' => '[PENDING] ',
                default => '',
            };

            $startLocal = Carbon::parse($event->getRawOriginal('start_at'), $tz);
            $endLocal = Carbon::parse($event->getRawOriginal('end_at'), $tz);

            if ($event->is_full_day) {
                // Untuk full-day 1 hari atau multi-hari: gunakan batas jam 00:00 s.d. 12:00 di hari akhir (WIB)
                // agar EventCalendar tidak melewati midnight dan tidak menembus ke tanggal berikutnya.
                $calStart = $startLocal->copy()->startOfDay();
                $calEnd = $endLocal->copy()->startOfDay()->addHours(12);
            } else {
                $calStart = $startLocal;
                $calEnd = $endLocal->lessThanOrEqualTo($startLocal)
                    ? $startLocal->copy()->addHour()
                    : $endLocal;
                // Jika jam selesai melewati 23:55 di hari yang sama, jepit di 23:55 agar tetap di kotak tanggalnya
                if ($calEnd->isSameDay($calStart) && $calEnd->format('H:i') > '23:55') {
                    $calEnd = $calStart->copy()->setTime(23, 55);
                }
            }

            $calEvent = CalendarEvent::make($event)
                ->title($prefix . $event->title)
                ->start($calStart)
                ->end($calEnd)
                ->allDay((bool) $event->is_full_day)
                ->backgroundColor($event->scheduleTag?->color ?? '#005DA3')
                ->textColor('#ffffff')
                ->styles([
                    'overflow: hidden',
                    'max-width: 100%',
                    'border-radius: 4px',
                ])
                ->url(url("/admin/events/{$event->id}/edit"), '_self');

            $items->push($calEvent);
        }

        $meetings = Meeting::query()
            ->when($cabinetId, fn ($q) => $q->where('cabinet_id', $cabinetId))
            ->where('end_at', '>=', $info->start)
            ->where('start_at', '<=', $info->end)
            ->get();

        foreach ($meetings as $meeting) {
            $mStart = Carbon::parse($meeting->getRawOriginal('start_at'), $tz);
            $mEnd = Carbon::parse($meeting->getRawOriginal('end_at'), $tz);
            if ($mEnd->lessThanOrEqualTo($mStart)) {
                $mEnd = $mStart->copy()->addHour();
            }

            $items->push(
                CalendarEvent::make($meeting)
                    ->title('[RAPAT] ' . $meeting->title)
                    ->start($mStart)
                    ->end($mEnd)
                    ->allDay(false)
                    ->backgroundColor('#eab308')
                    ->textColor('#111827')
                    ->styles([
                        'overflow: hidden',
                        'max-width: 100%',
                        'border-radius: 4px',
                    ])
                    ->url(url("/admin/meetings/{$meeting->id}/edit"), '_self')
            );
        }

        return $items;
    }
}
