<?php

namespace App\Filament\Resources\MeetingResource\Pages;

use App\Filament\Resources\MeetingResource;
use App\Models\Cabinet;
use App\Services\BackendApiClient;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditMeeting extends EditRecord
{
    protected static string $resource = MeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ai_summarize')
                ->label('Ringkas Notulensi dengan AI')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Ringkas Notulensi dengan AI Gemini?')
                ->modalDescription('Ringkasan notulensi & daftar Action Items yang ada akan diperbarui berdasarkan Catatan Mentah Rapat.')
                ->visible(fn (): bool => auth()->user()?->can('Update:Meeting') ?? false)
                ->authorize(fn (): bool => auth()->user()?->can('Update:Meeting') ?? false)
                ->action(function () {
                    if (blank($this->record->raw_notes)) {
                        Notification::make()->title('Isi Catatan Mentah Rapat terlebih dahulu dan simpan.')->warning()->send();

                        return;
                    }
                    BackendApiClient::post("meetings/{$this->record->id}/ai-summarize");
                    $this->record->refresh();
                    $this->refreshFormData(['ai_summary', 'action_items']);
                    Notification::make()->title('Notulensi & Action Items berhasil dirangkum AI via Backend API (:8001)!')->success()->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $cabinetId = (int) ($data['cabinet_id'] ?? $this->record->cabinet_id ?? Cabinet::active()?->id);
        $conflict = app(ScheduleConflictService::class)->checkConflict(
            cabinetId: $cabinetId,
            startAt: Carbon::parse($data['start_at']),
            endAt: Carbon::parse($data['end_at']),
            ignoreMeetingId: $this->record->id,
        );

        if ($conflict) {
            Notification::make()->title('Jadwal Rapat Bentrok!')->body($conflict)->danger()->persistent()->send();
            throw ValidationException::withMessages(['data.start_at' => $conflict]);
        }

        return $data;
    }
}
