<?php

namespace App\Filament\Resources\MerchandiseOrderResource\Pages;

use App\Filament\Resources\MerchandiseOrderResource;
use Filament\Resources\Pages\ManageRecords;

class ManageMerchandiseOrders extends ManageRecords
{
    protected static string $resource = MerchandiseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
