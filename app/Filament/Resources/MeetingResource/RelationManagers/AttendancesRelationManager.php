<?php

namespace App\Filament\Resources\MeetingResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    protected static ?string $title = 'Daftar Hadir Pengurus';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Pengurus')
                ->relationship(
                    name: 'user',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query): Builder => $query
                        ->where('is_active', true)
                        ->whereNotNull('division_id')
                        ->orderBy('name')
                )
                ->unique(
                    table: 'meeting_attendances',
                    column: 'user_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('meeting_id', $this->getOwnerRecord()->id)
                )
                ->validationMessages([
                    'unique' => 'Pengurus ini sudah tercatat dalam daftar hadir rapat ini.',
                ])
                ->searchable()
                ->preload()
                ->required(),
            Select::make('status')->label('Kehadiran')->options([
                'hadir' => 'Hadir',
                'izin' => 'Izin',
                'sakit' => 'Sakit',
                'alfa' => 'Alfa',
            ])->default('hadir')->required(),
            TextInput::make('notes')->label('Keterangan'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.nim')->label('NIM')->fontFamily('mono'),
                TextColumn::make('user.name')->label('Nama Pengurus')->weight('semibold'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state) => match ($state) {
                    'hadir' => 'success',
                    'izin' => 'warning',
                    'sakit' => 'info',
                    default => 'danger',
                }),
                TextColumn::make('checked_in_at')->label('Waktu Absen')->dateTime('d M Y H:i'),
                TextColumn::make('notes')->label('Catatan'),
            ])
            ->headerActions([
                CreateAction::make()->label('Input Presensi Manual'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
