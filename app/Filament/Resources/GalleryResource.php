<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GalleryResource\Pages;
use App\Models\Cabinet;
use App\Models\Division;
use App\Models\Event;
use App\Models\Gallery;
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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-camera';

    protected static string | UnitEnum | null $navigationGroup = 'Konten & Keamanan';

    protected static ?string $navigationLabel = 'Galeri Dokumentasi';

    protected static ?string $modelLabel = 'Album Galeri';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'category', 'location'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Judul Album / Kegiatan')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null)
                ->columnSpanFull(),
            TextInput::make('slug')
                ->label('Slug URL')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(200),
            Select::make('category')
                ->label('Kategori Dokumentasi')
                ->options([
                    'Kabinet' => 'Kabinet',
                    'Program Kerja' => 'Program Kerja',
                    'Kegiatan' => 'Kegiatan',
                    'Rapat & Internal' => 'Rapat & Internal',
                    'Pengabdian' => 'Pengabdian',
                    'Prestasi' => 'Prestasi',
                ])
                ->default('Program Kerja')
                ->required(),
            DatePicker::make('event_date')
                ->label('Tanggal Kegiatan')
                ->default(now()),
            TextInput::make('location')
                ->label('Lokasi')
                ->placeholder('Mis. Gedung FIT Telkom University')
                ->maxLength(160),
            Select::make('cabinet_id')
                ->label('Periode Kabinet')
                ->options(fn () => Cabinet::pluck('name', 'id'))
                ->default(fn () => Cabinet::active()?->id)
                ->searchable(),
            Select::make('division_id')
                ->label('Biro / Departemen Penyelenggara')
                ->options(fn () => Division::orderBy('sort_order')->pluck('name', 'id'))
                ->searchable()
                ->nullable(),
            Select::make('event_id')
                ->label('Tautkan ke Program Kerja (Opsional)')
                ->options(fn () => Event::orderByDesc('start_at')->pluck('title', 'id'))
                ->searchable()
                ->nullable(),
            TextInput::make('photographer')
                ->label('Fotografer / Kredit')
                ->default('Biro Media Informasi HIMADIRA')
                ->maxLength(120),
            TextInput::make('google_drive_url')
                ->label('Link Folder Google Drive Full HD (Opsional)')
                ->url()
                ->placeholder('https://drive.google.com/drive/folders/...')
                ->columnSpanFull(),
            Textarea::make('description')
                ->label('Deskripsi / Cerita Dokumentasi')
                ->rows(3)
                ->columnSpanFull(),
            FileUpload::make('cover_image')
                ->label('Foto Sampul Utama')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['4:3', '16:9', '3:2', '1:1', null])
                ->disk('public')
                ->openable()->downloadable()->directory('himadira/gallery')
                ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual.')
                ->required()
                ->columnSpanFull(),
            FileUpload::make('photos')
                ->label('Koleksi Foto Dokumentasi (Bisa Upload Banyak Sekaligus)')
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['4:3', '16:9', '3:2', '1:1', null])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('himadira/gallery')
                ->helperText('Unggah foto kegiatan dan klik ikon pensil pada tiap foto bila ingin crop manual. Semua foto tampil utuh di Lightbox /galeri.')
                ->columnSpanFull(),
            TextInput::make('sort_order')
                ->label('Urutan Tampil')
                ->numeric()
                ->default(0),
            Toggle::make('is_featured')
                ->label('Sorotan Utama')
                ->default(false),
            Toggle::make('is_published')
                ->label('Publikasikan ke Portal')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('event_date', 'desc')
            ->columns([
                ImageColumn::make('cover_image')
                    ->label('Sampul')
                    ->disk('public')
                    ->height(48)
                    ->width(72),
                TextColumn::make('title')
                    ->label('Album Dokumentasi')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(44),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('info'),
                TextColumn::make('division.code')
                    ->label('Unit')
                    ->placeholder('Kabinet')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('photos_count_label')
                    ->label('Jumlah Foto')
                    ->state(fn (Gallery $record): string => count($record->allPhotos()) . ' foto')
                    ->badge()
                    ->color('success'),
                TextColumn::make('event_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'Kabinet' => 'Kabinet',
                        'Program Kerja' => 'Program Kerja',
                        'Kegiatan' => 'Kegiatan',
                        'Rapat & Internal' => 'Rapat & Internal',
                        'Pengabdian' => 'Pengabdian',
                        'Prestasi' => 'Prestasi',
                    ]),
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
            'index' => Pages\ManageGalleries::route('/'),
        ];
    }
}
