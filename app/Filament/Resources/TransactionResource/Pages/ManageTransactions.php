<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTransactions extends ManageRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_pdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->url(fn () => route('pdf.financial-report'), shouldOpenInNewTab: true),
            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->url(fn () => route('excel.transactions'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Catat Transaksi Kas'),
        ];
    }
}
