<?php

namespace App\Filament\Resources\ScheduleTagResource\Pages;

use App\Filament\Resources\ScheduleTagResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScheduleTags extends ManageRecords
{
    protected static string $resource = ScheduleTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Tag Jadwal'),
        ];
    }
}
