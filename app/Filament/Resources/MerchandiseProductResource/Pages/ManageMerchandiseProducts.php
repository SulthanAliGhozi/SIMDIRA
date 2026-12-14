<?php

namespace App\Filament\Resources\MerchandiseProductResource\Pages;

use App\Filament\Resources\MerchandiseProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMerchandiseProducts extends ManageRecords
{
    protected static string $resource = MerchandiseProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Produk Dira Store'),
        ];
    }
}
