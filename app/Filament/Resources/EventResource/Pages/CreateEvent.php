<?php

namespace App\Filament\Resources\EventResource\Pages;

use App\Filament\Resources\EventResource;
use App\Models\Cabinet;
use App\Services\BackendApiClient;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['status'] ?? null) === 'approved' && ! EventResource::canApproveEvents()) {
            $data['status'] = 'pending';
        }

        if (! in_array($data['status'] ?? 'pending', ['draft', 'rejected'], true)) {
            $cabinetId = (int) ($data['cabinet_id'] ?? Cabinet::active()?->id);
            $check = BackendApiClient::post('calendar/check-conflict', [
                'cabinet_id' => $cabinetId,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'is_full_day' => (bool) ($data['is_full_day'] ?? false),
                'schedule_tag_id' => isset($data['schedule_tag_id']) ? (int) $data['schedule_tag_id'] : null,
            ]);

            if (! empty($check['has_conflict'])) {
                $conflict = (string) $check['message'];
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

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->record->status === 'approved') {
            BackendApiClient::post("events/{$this->record->id}/approve");
        }
    }
}
