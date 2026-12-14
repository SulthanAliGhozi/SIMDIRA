<?php

namespace App\Filament\Resources\OprecBatchResource\Pages;

use App\Filament\Resources\OprecBatchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOprecBatches extends ManageRecords
{
    protected static string $resource = OprecBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buka Gelombang Oprec'),
        ];
    }
}
