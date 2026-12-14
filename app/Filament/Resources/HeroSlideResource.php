<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeroSlideResource\Pages;
use App\Models\HeroSlide;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View as ViewComponent;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HeroSlideResource extends Resource
{
    protected static ?string $model = HeroSlide::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-photo';

    protected static string | UnitEnum | null $navigationGroup = 'Konten & Keamanan';

    protected static ?string $navigationLabel = 'Hero Carousel Beranda';

    protected static ?string $modelLabel = 'Slide Hero';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Judul Slide')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('subtitle')
                ->label('Subjudul / Deskripsi Singkat')
                ->rows(2)
                ->live(onBlur: true)
                ->columnSpanFull(),
            FileUpload::make('image_path')
                ->label('Foto Latar Hero (Klik ikon pensil/crop untuk memotong area foto)')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios([
                    '21:9',
                    '16:9',
                    '3:2',
                    null,
                ])
                ->imageEditorViewportWidth('1600')
                ->imageEditorViewportHeight('900')
                ->disk('public')
                ->openable()->downloadable()->directory('himadira/teams')
                ->helperText('Klik ikon pensil pada gambar untuk crop & zoom bebas seperti edit foto profil (disarankan rasio 16:9 atau 21:9).')
                ->required()
                ->columnSpanFull(),
            TextInput::make('focal_x')
                ->label('Posisi Fokus Horizontal (0% Kiri - 100% Kanan)')
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->default(50)
                ->suffix('%')
                ->live(onBlur: true)
                ->required(),
            TextInput::make('focal_y')
                ->label('Posisi Fokus Vertikal (0% Kepala/Atas - 100% Kaki/Bawah)')
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->default(38)
                ->suffix('%')
                ->helperText('Tips: 25%–40% ideal agar seluruh kepala baris atas hingga baris depan terlihat utuh.')
                ->live(onBlur: true)
                ->required(),
            ViewComponent::make('filament.hero-crop-preview')
                ->columnSpanFull(),
            TextInput::make('cta_label')
                ->label('Teks Tombol CTA')
                ->placeholder('Mis. Lihat Profil Kabinet')
                ->maxLength(60),
            TextInput::make('cta_url')
                ->label('URL Tujuan CTA')
                ->placeholder('Mis. /kabinet atau /event')
                ->maxLength(255),
            TextInput::make('sort_order')
                ->label('Urutan Tampil')
                ->numeric()
                ->minValue(1)
                ->default(1)
                ->required(),
            Toggle::make('is_active')
                ->label('Aktif di Beranda')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Preview')
                    ->disk('public')
                    ->height(48)
                    ->width(84),
                TextColumn::make('title')
                    ->label('Judul Slide')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(42),
                TextColumn::make('focal_label')
                    ->label('Fokus Crop')
                    ->state(fn (HeroSlide $record): string => ($record->focal_x ?? 50) . '% · ' . ($record->focal_y ?? 38) . '%')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('cta_label')
                    ->label('Tombol CTA')
                    ->placeholder('-')
                    ->badge()
                    ->color('info'),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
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
            'index' => Pages\ManageHeroSlides::route('/'),
        ];
    }
}
