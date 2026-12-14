<?php

namespace App\Filament\Resources;

use App\Events\InventoryLoanStatusChanged;
use App\Filament\Resources\InventoryLoanResource\Pages;
use App\Models\Inventory;
use App\Models\InventoryLoan;
use App\Services\WhatsAppLinkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class InventoryLoanResource extends Resource
{
    protected static ?string $model = InventoryLoan::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'Pinjam Inventaris (Ekraf)';

    protected static ?string $modelLabel = 'Peminjaman Inventaris';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'loan_code';

    public static function getGloballySearchableAttributes(): array
    {
        return ['loan_code', 'borrower_name', 'organization', 'purpose'];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = InventoryLoan::where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('inventory_id')
                ->label('Barang')
                ->relationship('inventory', 'name')
                ->searchable()
                ->preload()
                ->disabled(fn (?InventoryLoan $record): bool => (bool) ($record && in_array($record->status, ['borrowed', 'returned'], true)))
                ->required(),
            TextInput::make('quantity')
                ->label('Jumlah Unit')
                ->numeric()
                ->minValue(1)
                ->default(1)
                ->disabled(fn (?InventoryLoan $record): bool => (bool) ($record && in_array($record->status, ['borrowed', 'returned'], true)))
                ->required(),
            TextInput::make('borrower_name')->label('Nama Peminjam')->required(),
            TextInput::make('organization')->label('Instansi / Ormawa / NIM')->required(),
            TextInput::make('email')->label('Email Peminjam')->email()->required(),
            TextInput::make('phone')->label('No. WhatsApp')->required(),
            DatePicker::make('loan_date')->label('Tanggal Pinjam')->default(now())->required(),
            DatePicker::make('expected_return_date')->label('Rencana Kembali')->default(now()->addDays(2))->afterOrEqual('loan_date')->required(),
            Textarea::make('purpose')->label('Keperluan')->rows(2)->columnSpanFull(),
            Textarea::make('notes')->label('Catatan Logistik')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('loan_code')->label('Kode Pinjam')->fontFamily('mono')->searchable()->copyable(),
                TextColumn::make('inventory.name')->label('Barang')->searchable()->weight('semibold'),
                TextColumn::make('quantity')->label('Qty')->badge(),
                TextColumn::make('borrower_name')->label('Peminjam')->searchable(),
                TextColumn::make('organization')->label('Instansi'),
                TextColumn::make('expected_return_date')
                    ->label('Batas Kembali')
                    ->date('d M Y')
                    ->color(fn (InventoryLoan $record) => $record->is_overdue ? 'danger' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'info',
                        'borrowed' => 'primary',
                        'returned' => 'success',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Disetujui',
                    'borrowed' => 'Sedang Dipinjam',
                    'returned' => 'Dikembalikan',
                    'rejected' => 'Ditolak',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn (InventoryLoan $record) => $record->status === 'pending' && (auth()->user()?->can('Update:InventoryLoan') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:InventoryLoan') ?? false)
                    ->action(function (InventoryLoan $record) {
                        \App\Services\BackendApiClient::post("inventory-loans/{$record->id}/approve");
                        Notification::make()->title('Pengajuan disetujui via Backend API (:8001) & email terkirim.')->success()->send();
                    }),
                Action::make('handover')
                    ->label('Serahkan (Kurangi Stok)')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (InventoryLoan $record) => in_array($record->status, ['pending', 'approved']) && (auth()->user()?->can('Update:InventoryLoan') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:InventoryLoan') ?? false)
                    ->action(function (InventoryLoan $record) {
                        \App\Services\BackendApiClient::post("inventory-loans/{$record->id}/handover");
                        Notification::make()->title('Barang diserahkan via Backend API (:8001) — stok otomatis berkurang!')->success()->send();
                    }),
                Action::make('return_item')
                    ->label('Konfirmasi Kembali')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn (InventoryLoan $record) => $record->status === 'borrowed' && (auth()->user()?->can('Update:InventoryLoan') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:InventoryLoan') ?? false)
                    ->form([
                        Select::make('return_condition')->label('Kondisi Saat Kembali')->options([
                            'baik' => 'Baik / Lengkap',
                            'rusak_ringan' => 'Rusak Ringan',
                            'rusak_berat' => 'Rusak Berat',
                        ])->default('baik')->required(),
                        Textarea::make('notes')->label('Catatan Pengembalian'),
                    ])
                    ->action(function (InventoryLoan $record, array $data) {
                        \App\Services\BackendApiClient::post("inventory-loans/{$record->id}/return", $data);
                        Notification::make()->title('Barang dikembalikan via Backend API (:8001) — stok otomatis bertambah!')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (InventoryLoan $record) => $record->status === 'pending' && (auth()->user()?->can('Update:InventoryLoan') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:InventoryLoan') ?? false)
                    ->form([
                        Textarea::make('notes')->label('Alasan Penolakan')->required(),
                    ])
                    ->action(function (InventoryLoan $record, array $data) {
                        \App\Services\BackendApiClient::post("inventory-loans/{$record->id}/reject", $data);
                        Notification::make()->title('Peminjaman ditolak via Backend API (:8001).')->warning()->send();
                    }),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (InventoryLoan $record) => route('pdf.inventory-loan', $record->loan_code), shouldOpenInNewTab: true),
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(fn (InventoryLoan $record) => WhatsAppLinkService::buildUrl(
                        $record->phone,
                        "Halo {$record->borrower_name}, terkait peminjaman {$record->inventory?->name} ({$record->loan_code}) di HIMADIRA."
                    ), shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (InventoryLoan $record): bool => $record->status !== 'borrowed'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageInventoryLoans::route('/'),
        ];
    }
}
