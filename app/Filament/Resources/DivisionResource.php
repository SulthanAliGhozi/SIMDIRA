<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DivisionResource\Pages;
use App\Models\Division;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DivisionResource extends Resource
{
    protected static ?string $model = Division::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Organisasi';

    protected static ?string $navigationLabel = 'Biro & Departemen';

    protected static ?string $modelLabel = 'Biro / Departemen';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Biro / Departemen')->required()->maxLength(255),
            TextInput::make('code')->label('Kode Unit')->required()->maxLength(15),
            Select::make('unit_type')->label('Jenis Unit')->options([
                'pimpinan' => 'Pimpinan',
                'biro' => 'Biro (di bawah Sekjen)',
                'departemen' => 'Departemen',
            ])->default('departemen')->required(),
            TextInput::make('sort_order')->label('Urutan Tampil')->numeric()->default(10),
            Textarea::make('description')->label('Tupoksi / Deskripsi')->rows(3)->columnSpanFull(),
            TagsInput::make('work_programs')->label('Daftar Program Kerja Unit')->placeholder('Tambah nama proker lalu Enter')->columnSpanFull(),
            FileUpload::make('banner_photo')
                ->label('Foto Banner Tim')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['4:3', '16:9', '3:2', null])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('himadira/slides')
                ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual (disarankan rasio 4:3 atau 16:9).')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('unit_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => strtoupper($state))
                    ->color(fn (string $state) => match ($state) {
                        'pimpinan' => 'warning',
                        'biro' => 'info',
                        default => 'primary',
                    }),
                TextColumn::make('code')->label('Kode')->badge()->color('gray'),
                TextColumn::make('name')->label('Nama Biro / Departemen')->searchable()->weight('semibold'),
                TextColumn::make('users_count')->label('Pengurus')->counts('users')->badge()->color('success'),
                TextColumn::make('work_programs')
                    ->label('Jml Proker')
                    ->formatStateUsing(fn (Division $record) => count($record->work_programs ?? []) . ' proker')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('unit_type')->label('Tipe Unit')->options([
                    'pimpinan' => 'Pimpinan',
                    'biro' => 'Biro',
                    'departemen' => 'Departemen',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDivisions::route('/'),
        ];
    }
}
