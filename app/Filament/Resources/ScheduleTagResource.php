<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScheduleTagResource\Pages;
use App\Models\ScheduleTag;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ScheduleTagResource extends Resource
{
    protected static ?string $model = ScheduleTag::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static string | UnitEnum | null $navigationGroup = 'Kalender & Proker';

    protected static ?string $navigationLabel = 'Tag & Prioritas Jadwal';

    protected static ?string $modelLabel = 'Tag Jadwal';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Tag')->required()->maxLength(255),
            ColorPicker::make('color')->label('Warna Kalender')->default('#2563eb')->required(),
            Toggle::make('is_full_day_lock')
                ->label('Kunci 1 Hari Penuh (Full Day Lock)')
                ->helperText('Jika aktif, tidak boleh ada kegiatan lain pada tanggal yang sama.'),
            Toggle::make('is_blackout')
                ->label('Blackout Date (Blokir Tanggal)')
                ->helperText('Gunakan untuk Minggu UTS/UAS/Libur Nasional agar tidak bisa diisi kegiatan.'),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')->label('Warna'),
                TextColumn::make('name')->label('Nama Tag')->searchable()->weight('semibold'),
                IconColumn::make('is_full_day_lock')->label('Full Day Lock')->boolean(),
                IconColumn::make('is_blackout')->label('Blackout Date')->boolean(),
                TextColumn::make('events_count')->label('Dipakai')->counts('events')->badge(),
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
            'index' => Pages\ManageScheduleTags::route('/'),
        ];
    }
}
