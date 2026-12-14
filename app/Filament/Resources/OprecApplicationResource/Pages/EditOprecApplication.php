<?php

namespace App\Filament\Resources\OprecApplicationResource\Pages;

use App\Events\OprecStatusUpdated;
use App\Filament\Resources\OprecApplicationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditOprecApplication extends EditRecord
{
    protected static string $resource = OprecApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Lihat Dossier'),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->wasChanged('status')) {
            OprecStatusUpdated::dispatch($this->record, null);
        }
    }
}
