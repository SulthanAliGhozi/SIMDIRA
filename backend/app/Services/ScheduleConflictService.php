<?php

namespace App\Services;

use App\Models\Cabinet;
use App\Models\Event;
use App\Models\Meeting;
use App\Models\ScheduleTag;
use Carbon\Carbon;

class ScheduleConflictService
{
    /**
     * Validate whether a proposed time range conflicts with active cabinet bounds,
     * blackout dates, full-day locks, existing events, or existing meetings.
     *
     * @return string|null Error message in Indonesian if conflict exists, or null if clear.
     */
    public function checkConflict(
        int $cabinetId,
        Carbon $startAt,
        Carbon $endAt,
        bool $isFullDay = false,
        ?int $scheduleTagId = null,
        ?int $ignoreEventId = null,
        ?int $ignoreMeetingId = null
    ): ?string {
        if ($endAt->lessThanOrEqualTo($startAt)) {
            return 'Waktu selesai harus lebih akhir daripada waktu mulai.';
        }

        $cabinet = Cabinet::find($cabinetId);
        if (! $cabinet) {
            return 'Periode kabinet tidak ditemukan.';
        }

        if ($startAt->toDateString() < $cabinet->start_date->toDateString() || $endAt->toDateString() > $cabinet->end_date->toDateString()) {
            return sprintf(
                'Jadwal berada di luar masa periode %s (%s s.d. %s).',
                $cabinet->name,
                $cabinet->start_date->translatedFormat('d M Y'),
                $cabinet->end_date->translatedFormat('d M Y')
            );
        }

        $tag = $scheduleTagId ? ScheduleTag::find($scheduleTagId) : null;
        $isIncomingBlackout = (bool) $tag?->is_blackout;
        $isEffectiveFullDay = $isFullDay || (bool) $tag?->is_full_day_lock || $isIncomingBlackout;

        // 1. Check against existing Events (pending & approved)
        $conflictingEvent = Event::with(['division', 'scheduleTag'])
            ->where('cabinet_id', $cabinetId)
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoreEventId, fn ($q) => $q->where('id', '!=', $ignoreEventId))
            ->where(function ($query) use ($startAt, $endAt, $isEffectiveFullDay) {
                // Time-slot overlap
                $query->where(function ($q) use ($startAt, $endAt) {
                    $q->where('start_at', '<', $endAt)
                        ->where('end_at', '>', $startAt);
                })
                    // Existing event is Full Day / Blackout on overlapping calendar dates
                    ->orWhere(function ($q) use ($startAt, $endAt) {
                        $q->where(function ($fq) {
                            $fq->where('is_full_day', true)
                                ->orWhereHas('scheduleTag', fn ($tq) => $tq->where('is_blackout', true)->orWhere('is_full_day_lock', true));
                        })
                            ->whereDate('start_at', '<=', $endAt->toDateString())
                            ->whereDate('end_at', '>=', $startAt->toDateString());
                    });

                // Incoming event is Full Day / Blackout -> blocks any event on those calendar dates
                if ($isEffectiveFullDay) {
                    $query->orWhere(function ($q) use ($startAt, $endAt) {
                        $q->whereDate('start_at', '<=', $endAt->toDateString())
                            ->whereDate('end_at', '>=', $startAt->toDateString());
                    });
                }
            })
            ->first();

        if ($conflictingEvent) {
            $tagName = $conflictingEvent->scheduleTag?->name ?? 'Jadwal';
            $divName = $conflictingEvent->division?->name ?? 'HIMADIRA';
            $dateRange = $conflictingEvent->is_full_day
                ? $conflictingEvent->start_at->translatedFormat('d M Y') . ' (Full Day)'
                : $conflictingEvent->start_at->translatedFormat('d M Y H:i') . ' - ' . $conflictingEvent->end_at->format('H:i');

            if ($conflictingEvent->scheduleTag?->is_blackout) {
                return sprintf(
                    'Tanggal diblokir (Blackout Date): "%s" pada %s. Tidak diperkenankan menjadwalkan kegiatan pada tanggal tersebut.',
                    $conflictingEvent->title,
                    $dateRange
                );
            }

            return sprintf(
                'Jadwal bentrok dengan %s "%s" (%s) pada %s.',
                $tagName,
                $conflictingEvent->title,
                $divName,
                $dateRange
            );
        }

        // 2. Check against existing Meetings
        $conflictingMeeting = Meeting::where('cabinet_id', $cabinetId)
            ->when($ignoreMeetingId, fn ($q) => $q->where('id', '!=', $ignoreMeetingId))
            ->where(function ($query) use ($startAt, $endAt, $isEffectiveFullDay) {
                $query->where(function ($q) use ($startAt, $endAt) {
                    $q->where('start_at', '<', $endAt)
                        ->where('end_at', '>', $startAt);
                });

                if ($isEffectiveFullDay) {
                    $query->orWhere(function ($q) use ($startAt, $endAt) {
                        $q->whereDate('start_at', '<=', $endAt->toDateString())
                            ->whereDate('end_at', '>=', $startAt->toDateString());
                    });
                }
            })
            ->first();

        if ($conflictingMeeting) {
            return sprintf(
                'Jadwal bentrok dengan Rapat "%s" pada %s - %s.',
                $conflictingMeeting->title,
                $conflictingMeeting->start_at->translatedFormat('d M Y H:i'),
                $conflictingMeeting->end_at->format('H:i')
            );
        }

        return null;
    }

    /**
     * Summary of schedule status on a specific date (used by AI Chatbot & Public Check).
     */
    public function inspectDate(string $dateString): array
    {
        $date = Carbon::parse($dateString)->toDateString();
        $cabinet = Cabinet::active();

        if (! $cabinet) {
            return ['available' => true, 'date' => $date, 'items' => [], 'note' => 'Belum ada kabinet aktif.'];
        }

        $events = Event::with(['division', 'scheduleTag'])
            ->where('cabinet_id', $cabinet->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_at', '<=', $date)
            ->whereDate('end_at', '>=', $date)
            ->get();

        $meetings = Meeting::where('cabinet_id', $cabinet->id)
            ->whereDate('start_at', '<=', $date)
            ->whereDate('end_at', '>=', $date)
            ->get();

        $items = [];
        $hasFullDayLock = false;

        foreach ($events as $ev) {
            if ($ev->is_full_day || $ev->scheduleTag?->is_blackout) {
                $hasFullDayLock = true;
            }
            $items[] = [
                'type' => $ev->scheduleTag?->is_blackout ? 'Blackout Date' : 'Proker/Event',
                'title' => $ev->title,
                'division' => $ev->division?->name ?? 'HIMADIRA',
                'time' => $ev->is_full_day ? 'Full Day' : $ev->start_at->format('H:i') . ' - ' . $ev->end_at->format('H:i'),
                'status' => $ev->status,
            ];
        }

        foreach ($meetings as $mt) {
            $items[] = [
                'type' => 'Rapat',
                'title' => $mt->title,
                'division' => 'Internal HIMADIRA',
                'time' => $mt->start_at->format('H:i') . ' - ' . $mt->end_at->format('H:i'),
                'status' => 'scheduled',
            ];
        }

        return [
            'date' => $date,
            'available_full_day' => count($items) === 0,
            'available_partial_slot' => ! $hasFullDayLock,
            'items' => $items,
        ];
    }
}
