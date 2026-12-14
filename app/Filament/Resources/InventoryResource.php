<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryResource\Pages;
use App\Models\Inventory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InventoryResource extends Resource
{
    protected static ?string $model = Inventory::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cube';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'Data Inventaris';

    protected static ?string $modelLabel = 'Inventaris';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode Barang')->helperText('Otomatis jika dikosongkan'),
            TextInput::make('name')->label('Nama Barang')->required()->maxLength(255),
            TextInput::make('category')->label('Kategori')->datalist(['Elektronik', 'Audio', 'Komunikasi', 'Perlengkapan Event', 'ATK'])->default('Umum'),
            Select::make('condition')->label('Kondisi')->options([
                'baik' => 'Baik',
                'rusak_ringan' => 'Rusak Ringan',
                'rusak_berat' => 'Rusak Berat',
            ])->default('baik')->required(),
            TextInput::make('total_stock')->label('Stok Total')->numeric()->default(1)->minValue(0)->required(),
            TextInput::make('available_stock')->label('Stok Tersedia')->numeric()->default(1)->minValue(0)->lte('total_stock')->required(),
            Toggle::make('is_borrowable')->label('Boleh Dipinjam Publik')->default(true)->columnSpanFull(),
            Textarea::make('description')->label('Deskripsi / Kelengkapan')->rows(2)->columnSpanFull(),
            FileUpload::make('image')
                ->label('Foto Barang')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['4:3', '1:1', '16:9', null])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('inventories')
                ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable(),
                TextColumn::make('name')->label('Nama Barang')->searchable()->weight('semibold'),
                TextColumn::make('category')->label('Kategori')->badge(),
                TextColumn::make('available_stock')
                    ->label('Stok')
                    ->formatStateUsing(fn (Inventory $record) => "{$record->available_stock} / {$record->total_stock}")
                    ->badge()
                    ->color(fn (Inventory $record) => $record->available_stock > 0 ? 'success' : 'danger'),
                TextColumn::make('condition')->label('Kondisi')->badge()->color(fn (string $state) => match ($state) {
                    'baik' => 'success',
                    'rusak_ringan' => 'warning',
                    default => 'danger',
                }),
                IconColumn::make('is_borrowable')->label('Pinjam Publik')->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => Pages\ManageInventories::route('/'),
        ];
    }
}
