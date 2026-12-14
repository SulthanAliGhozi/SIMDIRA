<?php

namespace App\Filament\Widgets;

use App\Models\InventoryLoan;
use App\Services\WhatsAppLinkService;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class OverdueLoansWidget extends TableWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Peringatan Peminjaman Inventaris';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $today = today()->toDateString();

        return $table
            ->poll('15s')
            ->query(
                InventoryLoan::query()
                    ->with('inventory')
                    ->whereIn('status', ['borrowed', 'pending'])
                    ->orderByRaw('CASE WHEN expected_return_date < ? THEN 0 ELSE 1 END', [$today])
                    ->orderBy('expected_return_date')
                    ->limit(6)
            )
            ->columns([
                TextColumn::make('loan_code')
                    ->label('Kode')
                    ->fontFamily('mono'),
                TextColumn::make('inventory.name')
                    ->label('Barang')
                    ->limit(24),
                TextColumn::make('borrower_name')
                    ->label('Peminjam'),
                TextColumn::make('expected_return_date')
                    ->label('Batas Kembali')
                    ->formatStateUsing(fn (InventoryLoan $record): string => $record->expected_return_date
                        ? ($record->expected_return_date->lt(today())
                            ? 'Jatuh Tempo · ' . $record->expected_return_date->translatedFormat('d M Y')
                            : $record->expected_return_date->translatedFormat('d M Y'))
                        : '-')
                    ->badge(fn (InventoryLoan $record): bool => (bool) ($record->expected_return_date?->lt(today())))
                    ->color(fn (InventoryLoan $record): ?string => $record->expected_return_date?->lt(today()) ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(fn (InventoryLoan $record) => WhatsAppLinkService::buildUrl(
                        $record->phone,
                        "Halo {$record->borrower_name}, mengingatkan peminjaman {$record->inventory?->name} ({$record->loan_code}) dari HIMADIRA dengan batas kembali {$record->expected_return_date?->translatedFormat('d M Y')}. Terima kasih!"
                    ), shouldOpenInNewTab: true),
            ])
            ->paginated(false);
    }
}
