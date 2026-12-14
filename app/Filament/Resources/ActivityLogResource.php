<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';

    protected static string | UnitEnum | null $navigationGroup = 'Konten & Keamanan';

    protected static ?string $navigationLabel = 'Audit Log Sistem';

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('log_name')->label('Modul'),
            TextInput::make('event')->label('Aksi'),
            TextInput::make('description')->label('Deskripsi')->columnSpanFull(),
            TextInput::make('subject_type')->label('Model'),
            TextInput::make('subject_id')->label('ID Data'),
            KeyValue::make('properties.attributes')->label('Data Baru')->columnSpanFull(),
            KeyValue::make('properties.old')->label('Data Sebelumnya')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('log_name')->label('Modul')->badge()->color('primary'),
                TextColumn::make('event')->label('Aksi')->badge()->color(fn (?string $state) => match ($state) {
                    'created' => 'success',
                    'updated' => 'warning',
                    'deleted' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('causer.name')->label('Pengguna')->placeholder('Sistem / Publik'),
                TextColumn::make('description')->label('Deskripsi')->searchable(),
                TextColumn::make('subject_type')->label('Model')->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '-'),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Modul')->options([
                    'keuangan' => 'Keuangan',
                    'iuran_kas' => 'Iuran Kas',
                    'proker' => 'Proker',
                    'rapat' => 'Rapat',
                    'peminjaman_inventaris' => 'Peminjaman Inventaris',
                    'inventaris' => 'Inventaris',
                    'persuratan' => 'Persuratan',
                    'arsip' => 'Arsip',
                    'dira_store' => 'Dira Store',
                    'oprec' => 'Oprec',
                    'aspirasi' => 'Aspirasi',
                    'pemira' => 'Pemira',
                    'galeri' => 'Galeri',
                    'kabinet' => 'Kabinet',
                    'divisi' => 'Divisi',
                    'pengurus' => 'Pengurus',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageActivityLogs::route('/'),
        ];
    }
}
