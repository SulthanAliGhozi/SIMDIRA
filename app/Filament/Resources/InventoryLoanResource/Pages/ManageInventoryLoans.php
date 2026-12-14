<?php

namespace App\Filament\Resources\InventoryLoanResource\Pages;

use App\Filament\Resources\InventoryLoanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageInventoryLoans extends ManageRecords
{
    protected static string $resource = InventoryLoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat Peminjaman Baru'),
        ];
    }
}
