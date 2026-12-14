<?php

namespace App\Filament\Resources\AspirationResource\Pages;

use App\Filament\Resources\AspirationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageAspirations extends ManageRecords
{
    protected static string $resource = AspirationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_pdf_rekap')
                ->label('Rekap PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->url(fn (): string => route('pdf.aspiration-report'))
                ->openUrlInNewTab(),
            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->url(fn (): string => route('excel.aspirations'))
                ->openUrlInNewTab(),
        ];
    }
}
