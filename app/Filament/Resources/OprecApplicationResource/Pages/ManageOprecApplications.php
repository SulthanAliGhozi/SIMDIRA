<?php

namespace App\Filament\Resources\OprecApplicationResource\Pages;

use App\Filament\Resources\OprecApplicationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOprecApplications extends ManageRecords
{
    protected static string $resource = OprecApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->url(fn (): string => route('excel.oprec-applications'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Input Pelamar Manual'),
        ];
    }
}
