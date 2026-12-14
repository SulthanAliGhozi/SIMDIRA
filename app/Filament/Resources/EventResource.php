<?php

namespace App\Filament\Resources;

use App\Events\EventApproved;
use App\Filament\Resources\EventResource\Pages;
use App\Filament\Resources\EventResource\RelationManagers;
use App\Models\Cabinet;
use App\Models\Event;
use App\Models\ScheduleTag;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Illuminate\Database\Eloquent\Collection;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-sparkles';

    protected static string | UnitEnum | null $navigationGroup = 'Kalender & Proker';

    protected static ?string $navigationLabel = 'Program Kerja & Event';

    protected static ?string $modelLabel = 'Program Kerja / Event';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'location', 'description'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withSum(['transactions as expense_realized' => fn ($q) => $q->where('type', 'expense')], 'amount');
    }

    public static function getNavigationBadge(): ?string
    {
        $activeCabinet = Cabinet::active();
        $pending = Event::where('status', 'pending')
            ->when($activeCabinet, fn ($q) => $q->where('cabinet_id', $activeCabinet->id))
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canApproveEvents(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can('Update:Event') && $user->hasAnyRole(['super_admin', 'pimpinan', 'kepala_biro', 'biro_mo']));
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Program Kerja / Agenda')
                ->columns(2)
                ->schema([
                    Select::make('cabinet_id')
                        ->label('Periode Kabinet')
                        ->relationship('cabinet', 'name')
                        ->default(fn () => Cabinet::active()?->id)
                        ->required(),
                    Select::make('division_id')
                        ->label('Divisi Pengaju')
                        ->relationship('division', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('schedule_tag_id')
                        ->label('Tag & Prioritas Jadwal')
                        ->relationship('scheduleTag', 'name')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $tag = ScheduleTag::find($state);
                            if ($tag && ($tag->is_full_day_lock || $tag->is_blackout)) {
                                $set('is_full_day', true);
                            }
                        }),
                    TextInput::make('title')
                        ->label('Judul Proker / Event / Blackout')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('location')
                        ->label('Lokasi')
                        ->maxLength(255),
                    Select::make('status')
                        ->label('Status Approval')
                        ->options([
                            'draft' => 'Draft',
                            'pending' => 'Menunggu Approval',
                            'approved' => 'Disetujui',
                            'revision' => 'Perlu Revisi',
                            'rejected' => 'Ditolak',
                            'completed' => 'Selesai',
                        ])
                        ->disableOptionWhen(fn (string $value, ?Event $record): bool => $value === 'approved' && $record?->status !== 'approved' && ! static::canApproveEvents())
                        ->default('pending')
                        ->required(),
                    Textarea::make('description')
                        ->label('Deskripsi Kegiatan')
                        ->rows(3)
                        ->columnSpanFull(),
                    FileUpload::make('poster')
                        ->label('Poster Event')
                        ->image()
                        ->maxSize(4096)
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:9', '4:3', '4:5', '1:1', null])
                        ->disk('public')->openable()->downloadable()->directory('posters')
                        ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual.')
                        ->columnSpanFull(),
                ]),

            Section::make('Jadwal Anti-Bentrok Kabinet')
                ->description('Sistem otomatis mengecek bentrok tanggal, jam, Full Day Lock, dan Blackout Date (UTS/UAS).')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('start_at')
                        ->label('Tanggal & Jam Mulai')
                        ->seconds(false)
                        ->required(),
                    DateTimePicker::make('end_at')
                        ->label('Tanggal & Jam Selesai')
                        ->seconds(false)
                        ->required()
                        ->after('start_at'),
                    Toggle::make('is_full_day')
                        ->label('Kunci 1 Hari Penuh (Full Day Lock)')
                        ->helperText('Otomatis aktif jika memilih Tag Proker Besar atau Blackout Date.')
                        ->columnSpanFull(),
                ]),

            Section::make('Pendaftaran, Kuota & Anggaran')
                ->columns(2)
                ->schema([
                    Toggle::make('is_public_registration')
                        ->label('Buka Pendaftaran Publik di Portal')
                        ->default(true),
                    TextInput::make('quota')
                        ->label('Kuota Peserta (0 = Tidak Dibatasi)')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                    TextInput::make('ticket_price')
                        ->label('HTM / Harga Tiket (Rp, 0 = Gratis)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->minValue(0),
                    TextInput::make('budget_proposed')
                        ->label('Estimasi Anggaran Proker (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->minValue(0),
                    Textarea::make('approval_notes')
                        ->label('Catatan Approval BPH')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('start_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Program Kerja / Event')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(38),
                TextColumn::make('division.code')
                    ->label('Divisi')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('scheduleTag.name')
                    ->label('Tag Jadwal')
                    ->badge(),
                TextColumn::make('start_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                IconColumn::make('is_full_day')
                    ->label('Full Day')
                    ->boolean(),
                TextColumn::make('ticket_price')
                    ->label('HTM')
                    ->formatStateUsing(fn (int $state) => $state > 0 ? 'Rp ' . number_format($state, 0, ',', '.') : 'Gratis'),
                TextColumn::make('registrations_count')
                    ->label('Peserta')
                    ->counts('registrations')
                    ->badge()
                    ->color('info'),
                TextColumn::make('rapbo_realization')
                    ->label('Realisasi RAPBO')
                    ->state(function (Event $record): string {
                        $used = (int) ($record->expense_realized ?? 0);
                        $pagu = (int) ($record->budget_proposed ?? 0);
                        if ($pagu <= 0 && $used <= 0) {
                            return '-';
                        }
                        if ($pagu <= 0) {
                            return 'Rp ' . number_format($used, 0, ',', '.');
                        }
                        $pct = round(($used / $pagu) * 100);

                        return 'Rp ' . number_format($used, 0, ',', '.') . " ({$pct}%)";
                    })
                    ->description(fn (Event $record): ?string => ($record->budget_proposed ?? 0) > 0
                        ? 'Pagu: Rp ' . number_format((int) $record->budget_proposed, 0, ',', '.')
                        : null)
                    ->color(fn (Event $record): ?string => ($record->budget_proposed ?? 0) > 0 && ((int) ($record->expense_realized ?? 0) > (int) $record->budget_proposed) ? 'danger' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'revision' => 'info',
                        'rejected' => 'danger',
                        'completed' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'pending' => 'Menunggu Approval',
                    'approved' => 'Disetujui',
                    'revision' => 'Perlu Revisi',
                    'rejected' => 'Ditolak',
                    'completed' => 'Selesai',
                ]),
                SelectFilter::make('division_id')->label('Divisi')->relationship('division', 'name'),
                SelectFilter::make('schedule_tag_id')->label('Tag Jadwal')->relationship('scheduleTag', 'name'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Program Kerja?')
                    ->modalDescription('Proker akan berstatus Disetujui, tampil di portal publik, dan memicu EventApproved (sinkronisasi Google Calendar & Email Brevo).')
                    ->visible(fn (Event $record) => in_array($record->status, ['pending', 'revision', 'draft']) && static::canApproveEvents())
                    ->authorize(fn (): bool => static::canApproveEvents())
                    ->action(function (Event $record) {
                        \App\Services\BackendApiClient::post("events/{$record->id}/approve");
                        Notification::make()
                            ->title('Proker disetujui via Backend API (:8001) & masuk antrean Google Calendar + Brevo Email')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('approval_notes')->label('Alasan Penolakan / Revisi')->required(),
                    ])
                    ->visible(fn (Event $record) => in_array($record->status, ['pending', 'revision']) && static::canApproveEvents())
                    ->authorize(fn (): bool => static::canApproveEvents())
                    ->action(function (Event $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'approval_notes' => $data['approval_notes'],
                        ]);
                        Notification::make()->title('Proker ditolak')->warning()->send();
                    }),
                Action::make('pdf_attendance')
                    ->label('PDF Hadir')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (Event $record) => route('pdf.event-attendance', $record), shouldOpenInNewTab: true),
                Action::make('excel_registrations')
                    ->label('Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->url(fn (Event $record) => route('excel.event-registrations', $record), shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Setujui Proker Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => static::canApproveEvents())
                        ->authorize(fn (): bool => static::canApproveEvents())
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $approved = 0;
                            foreach ($records as $record) {
                                if (in_array($record->status, ['pending', 'revision', 'draft'], true)) {
                                    \App\Services\BackendApiClient::post("events/{$record->id}/approve");
                                    $approved++;
                                }
                            }
                            Notification::make()
                                ->title("{$approved} program kerja berhasil disetujui!")
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RegistrationsRelationManager::class,
            RelationManagers\TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
