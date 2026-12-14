<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchandiseProductResource\Pages;
use App\Models\MerchandiseProduct;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MerchandiseProductResource extends Resource
{
    protected static ?string $model = MerchandiseProduct::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'Katalog Dira Store';

    protected static ?string $modelLabel = 'Produk Dira Store';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Produk')->required()->maxLength(255),
            Select::make('category')->label('Kategori')->options([
                'PDH & Apparel' => 'PDH & Apparel',
                'Merchandise' => 'Merchandise',
                'Aksesoris' => 'Aksesoris',
                'Stiker & Pin' => 'Stiker & Pin',
            ])->default('Merchandise')->required(),
            TextInput::make('price')->label('Harga (Rp)')->numeric()->minValue(0)->prefix('Rp')->required(),
            TextInput::make('stock')->label('Stok Tersedia')->numeric()->minValue(0)->default(20)->required(),
            TagsInput::make('sizes')->label('Pilihan Ukuran (Opsional)')->placeholder('S, M, L, XL, XXL')->columnSpanFull(),
            Textarea::make('description')->label('Deskripsi Produk')->rows(3)->columnSpanFull(),
            FileUpload::make('image')
                ->label('Foto Produk')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['1:1', '4:3', '4:5', null])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('himadira/store')
                ->columnSpanFull(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
            Toggle::make('is_active')->label('Tampilkan di Dira Store')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Produk')->searchable()->weight('semibold'),
                TextColumn::make('category')->label('Kategori')->badge()->color('info'),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('stock')->label('Stok')->badge()->color(fn (int $state) => $state > 5 ? 'success' : ($state > 0 ? 'warning' : 'danger')),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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
            'index' => Pages\ManageMerchandiseProducts::route('/'),
        ];
    }
}
