<?php

namespace App\Filament\Resources\EventResource\Pages;

use App\Events\EventApproved;
use App\Filament\Resources\EventResource;
use App\Models\Cabinet;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! in_array($data['status'] ?? $this->record->status, ['draft', 'rejected'], true)) {
            $cabinetId = (int) ($data['cabinet_id'] ?? $this->record->cabinet_id ?? Cabinet::active()?->id);
            $conflict = app(ScheduleConflictService::class)->checkConflict(
                cabinetId: $cabinetId,
                startAt: Carbon::parse($data['start_at']),
                endAt: Carbon::parse($data['end_at']),
                isFullDay: (bool) ($data['is_full_day'] ?? false),
                scheduleTagId: isset($data['schedule_tag_id']) ? (int) $data['schedule_tag_id'] : null,
                ignoreEventId: $this->record->id,
            );

            if ($conflict) {
                Notification::make()
                    ->title('Jadwal Bentrok!')
                    ->body($conflict)
                    ->danger()
                    ->persistent()
                    ->send();

                throw ValidationException::withMessages([
                    'data.start_at' => $conflict,
                ]);
            }
        }

        if (($data['status'] ?? null) === 'approved' && $this->record->status !== 'approved' && ! EventResource::canApproveEvents()) {
            $data['status'] = $this->record->status;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->wasChanged('status') && $this->record->status === 'approved') {
            EventApproved::dispatch($this->record);
        }
    }
}
