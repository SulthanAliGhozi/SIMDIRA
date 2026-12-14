<?php

namespace App\Filament\Resources\MeetingResource\Pages;

use App\Filament\Resources\MeetingResource;
use App\Models\Cabinet;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateMeeting extends CreateRecord
{
    protected static string $resource = MeetingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $cabinetId = (int) ($data['cabinet_id'] ?? Cabinet::active()?->id);
        $conflict = app(ScheduleConflictService::class)->checkConflict(
            cabinetId: $cabinetId,
            startAt: Carbon::parse($data['start_at']),
            endAt: Carbon::parse($data['end_at']),
        );

        if ($conflict) {
            Notification::make()->title('Jadwal Rapat Bentrok!')->body($conflict)->danger()->persistent()->send();
            throw ValidationException::withMessages(['data.start_at' => $conflict]);
        }

        return $data;
    }
}
