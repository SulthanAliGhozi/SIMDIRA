<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MeetingResource\Pages;
use App\Filament\Resources\MeetingResource\RelationManagers;
use App\Models\Cabinet;
use App\Models\Meeting;
use App\Services\GeminiAiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MeetingResource extends Resource
{
    protected static ?string $model = Meeting::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string | UnitEnum | null $navigationGroup = 'Rapat & Evaluasi';

    protected static ?string $navigationLabel = 'Rapat, Presensi & Notulensi';

    protected static ?string $modelLabel = 'Rapat';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Jadwal Rapat (Terintegrasi Anti-Bentrok)')
                ->columns(2)
                ->schema([
                    Select::make('cabinet_id')
                        ->label('Periode Kabinet')
                        ->relationship('cabinet', 'name')
                        ->default(fn () => Cabinet::active()?->id)
                        ->required(),
                    TextInput::make('title')->label('Judul Rapat')->required()->maxLength(255),
                    TextInput::make('location')->label('Lokasi / Link Meeting')->maxLength(255),
                    TextInput::make('attendance_code')
                        ->label('Kode Presensi Unik')
                        ->helperText('Otomatis digenerate jika dikosongkan. Bagikan ke pengurus untuk absen di /presensi.'),
                    DateTimePicker::make('start_at')->label('Waktu Mulai')->seconds(false)->required(),
                    DateTimePicker::make('end_at')->label('Waktu Selesai')->seconds(false)->required()->after('start_at'),
                    DateTimePicker::make('attendance_expires_at')->label('Batas Waktu Presensi')->seconds(false),
                ]),
            Section::make('Notulensi & AI Meeting Summarizer (Google Gemini)')
                ->schema([
                    Textarea::make('raw_notes')
                        ->label('Catatan Mentah Rapat')
                        ->rows(4)
                        ->helperText('Tulis catatan rapat di sini, lalu klik tombol "Ringkas dengan AI" di halaman Edit atau tabel.'),
                    Textarea::make('ai_summary')
                        ->label('Ringkasan Notulensi (AI / Final)')
                        ->rows(4),
                    Repeater::make('action_items')
                        ->label('Action Items / Daftar Tugas Hasil Rapat')
                        ->schema([
                            TextInput::make('task')->label('Tugas')->required(),
                            TextInput::make('pic')->label('PIC / Penanggung Jawab')->required(),
                            TextInput::make('deadline')->label('Tenggat (YYYY-MM-DD)'),
                        ])
                        ->columns(3)
                        ->defaultItems(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('start_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul Rapat')->searchable()->weight('semibold')->limit(36),
                TextColumn::make('start_at')->label('Jadwal')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('location')->label('Lokasi')->limit(22),
                TextColumn::make('attendance_code')->label('Kode Presensi')->badge()->color('warning')->copyable(),
                TextColumn::make('attendances_count')->label('Presensi')->counts('attendances')->badge()->color('success'),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
            ])
            ->recordActions([
                Action::make('ai_summarize')
                    ->label('AI Ringkas')
                    ->icon('heroicon-o-sparkles')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Buat Ringkasan Notulensi Otomatis?')
                    ->modalDescription('Tindakan ini akan memperbarui Ringkasan Notulensi & Action Items berdasarkan Catatan Mentah Rapat.')
                    ->visible(fn (Meeting $record) => filled($record->raw_notes) && (auth()->user()?->can('Update:Meeting') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Meeting') ?? false)
                    ->action(function (Meeting $record) {
                        \App\Services\BackendApiClient::post("meetings/{$record->id}/ai-summarize");
                        Notification::make()
                            ->title('Notulensi berhasil dirangkum oleh AI Gemini via Backend API (:8001)!')
                            ->success()
                            ->send();
                    }),
                Action::make('pdf_minutes')
                    ->label('PDF Notulensi')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Meeting $record) => route('pdf.meeting-minutes', $record), shouldOpenInNewTab: true),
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

    public static function getRelations(): array
    {
        return [
            RelationManagers\AttendancesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMeetings::route('/'),
            'create' => Pages\CreateMeeting::route('/create'),
            'edit' => Pages\EditMeeting::route('/{record}/edit'),
        ];
    }
}
