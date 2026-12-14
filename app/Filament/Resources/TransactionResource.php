<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Cabinet;
use App\Models\Transaction;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan & Kas';

    protected static ?string $navigationLabel = 'Dana & RAPBO (Adkeu)';

    protected static ?string $modelLabel = 'Transaksi Kas';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('cabinet_id')
                ->label('Periode Kabinet')
                ->relationship('cabinet', 'name')
                ->default(fn () => Cabinet::active()?->id)
                ->required(),
            Select::make('type')
                ->label('Tipe Transaksi')
                ->options([
                    'income' => 'Pemasukan (Kas Masuk)',
                    'expense' => 'Pengeluaran (Kas Keluar)',
                ])
                ->required(),
            TextInput::make('category')
                ->label('Kategori')
                ->datalist(['Dana Kemahasiswaan', 'Iuran Kas Pengurus', 'Tiket Event', 'Sponsor & Usaha', 'Program Kerja', 'Operasional Sekretariat'])
                ->required(),
            TextInput::make('amount')->label('Nominal (Rp)')->numeric()->prefix('Rp')->required()->minValue(1),
            DatePicker::make('transaction_date')->label('Tanggal Transaksi')->default(now())->required(),
            Select::make('event_id')
                ->label('Terkait Proker / Event (Opsional)')
                ->relationship('event', 'title')
                ->searchable()
                ->preload(),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
            FileUpload::make('receipt_image')
                ->label('Upload Foto Nota / Struk')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios([null, '3:4', '4:3', '1:1'])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('receipts')
                ->helperText('Klik ikon pensil pada gambar untuk crop/rapikan foto struk.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'income' ? 'Masuk' : 'Keluar')
                    ->color(fn (string $state) => $state === 'income' ? 'success' : 'danger'),
                TextColumn::make('category')->label('Kategori')->searchable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn (int $state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->weight('semibold')
                    ->sortable(),
                TextColumn::make('event.title')->label('Proker')->limit(24)->placeholder('-'),
                TextColumn::make('description')->label('Keterangan')->limit(36),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
                SelectFilter::make('type')->label('Tipe')->options([
                    'income' => 'Pemasukan',
                    'expense' => 'Pengeluaran',
                ]),
                SelectFilter::make('event_id')->label('Proker')->relationship('event', 'title'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Transaction $record): bool => blank($record->reference_type)),
                DeleteAction::make()
                    ->visible(fn (Transaction $record): bool => blank($record->reference_type)),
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
            'index' => Pages\ManageTransactions::route('/'),
        ];
    }
}
