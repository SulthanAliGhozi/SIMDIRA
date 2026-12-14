<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OprecApplicationResource\Pages;
use App\Models\OprecApplication;
use App\Models\OprecBatch;
use App\Services\WhatsAppLinkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OprecApplicationResource extends Resource
{
    protected static ?string $model = OprecApplication::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-plus';

    protected static string | UnitEnum | null $navigationGroup = 'Rekrutmen & Aspirasi';

    protected static ?string $navigationLabel = 'Seleksi Pelamar Oprec';

    protected static ?string $modelLabel = 'Pelamar Oprec';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['application_code', 'name', 'nim', 'committee_division_choice'];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = OprecApplication::whereIn('status', ['submitted', 'document_passed', 'interview'])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    /** @var array<int, OprecBatch|null> */
    protected static array $batchCache = [];

    protected static function resolveBatch(mixed $batchId): ?OprecBatch
    {
        if (! $batchId) {
            return null;
        }

        $id = (int) $batchId;
        if (! array_key_exists($id, self::$batchCache)) {
            self::$batchCache[$id] = OprecBatch::find($id);
        }

        return self::$batchCache[$id];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('oprec_batch_id')
                ->label('Gelombang')
                ->relationship('batch', 'title')
                ->live()
                ->required(),
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('nim')->label('NIM')->required(),
            TextInput::make('email')->label('Email')->email()->required(),
            TextInput::make('phone')->label('No. WA')->required(),
            Select::make('committee_division_choice')
                ->label('Pilihan Divisi Kepanitiaan')
                ->options(function (Get $get): array {
                    $divs = static::resolveBatch($get('oprec_batch_id'))?->committee_divisions ?? [];

                    return is_array($divs) ? array_combine($divs, $divs) : [];
                })
                ->searchable()
                ->visible(fn (Get $get): bool => static::resolveBatch($get('oprec_batch_id'))?->oprec_type === 'kepanitiaan'),
            Select::make('first_division_id')
                ->label('Pilihan Divisi 1')
                ->relationship('firstDivision', 'name')
                ->visible(fn (Get $get): bool => (static::resolveBatch($get('oprec_batch_id'))?->oprec_type ?? 'pengurus') === 'pengurus'),
            Select::make('second_division_id')
                ->label('Pilihan Divisi 2')
                ->relationship('secondDivision', 'name')
                ->visible(fn (Get $get): bool => (static::resolveBatch($get('oprec_batch_id'))?->oprec_type ?? 'pengurus') === 'pengurus'),
            Select::make('accepted_division_id')
                ->label('Divisi Penempatan')
                ->relationship('acceptedDivision', 'name')
                ->visible(fn (Get $get): bool => (static::resolveBatch($get('oprec_batch_id'))?->oprec_type ?? 'pengurus') === 'pengurus'),
            Select::make('status')->label('Tahap Seleksi')->options([
                'submitted' => 'Daftar Masuk',
                'document_passed' => 'Lolos Berkas',
                'interview' => 'Wawancara',
                'accepted' => 'Diterima',
                'rejected' => 'Ditolak',
            ])->required(),
            TextInput::make('interview_score')->label('Skor Wawancara (0-100)')->numeric()->minValue(0)->maxValue(100),
            Textarea::make('motivation')->label('Motivasi')->rows(2)->columnSpanFull(),
            Textarea::make('interview_notes')->label('Catatan Wawancara')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->recordUrl(fn (OprecApplication $record): string => static::getUrl('view', ['record' => $record]))
            ->modifyQueryUsing(fn ($query) => $query->with(['batch', 'firstDivision', 'promotedUser']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('application_code')->label('Kode')->fontFamily('mono')->searchable(),
                TextColumn::make('name')->label('Pelamar')->searchable()->weight('semibold'),
                TextColumn::make('nim')->label('NIM')->searchable(),
                TextColumn::make('batch.oprec_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'kepanitiaan' ? 'Kepanitiaan' : 'Pengurus')
                    ->color(fn (?string $state) => $state === 'kepanitiaan' ? 'info' : 'primary'),
                TextColumn::make('target_division')
                    ->label('Pilihan Unit / Divisi')
                    ->state(fn (OprecApplication $record): string => ($record->batch?->oprec_type === 'kepanitiaan')
                        ? ($record->committee_division_choice ?: '-')
                        : ($record->firstDivision?->code ?: '-'))
                    ->description(fn (OprecApplication $record): ?string => ($record->batch?->oprec_type === 'kepanitiaan')
                        ? 'Divisi Kepanitiaan'
                        : ($record->firstDivision?->name ? 'Biro/Dept · ' . $record->firstDivision->name : null))
                    ->badge()
                    ->color(fn (OprecApplication $record) => $record->batch?->oprec_type === 'kepanitiaan' ? 'info' : 'primary'),
                TextColumn::make('interview_score')->label('Skor')->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state) => match ($state) {
                    'accepted' => 'success',
                    'interview' => 'primary',
                    'document_passed' => 'info',
                    'submitted' => 'warning',
                    default => 'danger',
                }),
                TextColumn::make('promotedUser.name')->label('Akun Pengurus')->placeholder('Belum')->badge()->color('success'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'submitted' => 'Daftar Masuk',
                    'document_passed' => 'Lolos Berkas',
                    'interview' => 'Wawancara',
                    'accepted' => 'Diterima',
                    'rejected' => 'Ditolak',
                ]),
                SelectFilter::make('oprec_batch_id')
                    ->label('Gelombang Oprec')
                    ->relationship('batch', 'title'),
            ])
            ->recordActions([
                Action::make('promote')
                    ->label('Jadikan Pengurus')
                    ->icon('heroicon-o-academic-cap')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Jadikan Pendaftar Sebagai Pengurus Aktif?')
                    ->modalDescription('Sistem akan otomatis mengaktifkan akun pengurus baru, menetapkan role "pengurus", dan mengirim kredensial via Brevo Email API.')
                    ->visible(fn (OprecApplication $record) => $record->status === 'accepted'
                        && ! $record->promoted_user_id
                        && ($record->batch?->oprec_type ?? 'pengurus') === 'pengurus'
                        && (auth()->user()?->can('Update:OprecApplication') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:OprecApplication') ?? false)
                    ->action(function (OprecApplication $record) {
                        $res = \App\Services\BackendApiClient::post("oprec/{$record->id}/promote");
                        $plainPassword = $res['initial_password'] ?? '-';

                        Notification::make()
                            ->title("{$record->name} berhasil diaktifkan sebagai Pengurus via Backend API (:8001)!")
                            ->body("Password awal: {$plainPassword} (juga masuk antrean email Brevo)")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(fn (OprecApplication $record) => WhatsAppLinkService::buildUrl(
                        $record->phone,
                        "Halo {$record->name}, terkait pendaftaran Oprec HIMADIRA ({$record->application_code})."
                    ), shouldOpenInNewTab: true),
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(12)
            ->components([
                ViewEntry::make('dossier_header')
                    ->view('filament.infolists.oprec-dossier-header')
                    ->columnSpanFull(),

                Grid::make(1)
                    ->columnSpan(['default' => 12, 'lg' => 8])
                    ->schema([
                        Section::make('Motivasi & Esai Pendaftaran')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                TextEntry::make('motivation')
                                    ->hiddenLabel()
                                    ->placeholder('Pelamar belum mengisi uraian motivasi.')
                                    ->prose(),
                            ]),

                        Section::make('Hasil Evaluasi & Catatan Wawancara')
                            ->icon('heroicon-o-star')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('status')
                                    ->label('Status Seleksi Saat Ini')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state) => match ($state) {
                                        'submitted' => 'Daftar Masuk',
                                        'document_passed' => 'Lolos Berkas',
                                        'interview' => 'Wawancara',
                                        'accepted' => 'Diterima',
                                        'rejected' => 'Ditolak',
                                        default => strtoupper($state),
                                    })
                                    ->color(fn (string $state) => match ($state) {
                                        'accepted' => 'success',
                                        'interview' => 'primary',
                                        'document_passed' => 'info',
                                        'submitted' => 'warning',
                                        default => 'danger',
                                    }),
                                TextEntry::make('interview_score')
                                    ->label('Skor Wawancara')
                                    ->formatStateUsing(fn ($state) => $state !== null ? "{$state} / 100" : 'Belum dinilai')
                                    ->weight('bold'),
                                TextEntry::make('interview_notes')
                                    ->label('Catatan Pewawancara')
                                    ->placeholder('Belum ada catatan wawancara dari pewawancara.')
                                    ->columnSpanFull(),
                                TextEntry::make('promotedUser.name')
                                    ->label('Akun Pengurus Terhubung')
                                    ->badge()
                                    ->color('success')
                                    ->placeholder('Belum dipromosikan menjadi akun pengurus')
                                    ->url(fn (OprecApplication $record): ?string => $record->promoted_user_id
                                        ? UserResource::getUrl('view', ['record' => $record->promoted_user_id])
                                        : null)
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Berkas & Lampiran Pelamar (CV & KTM)')
                            ->icon('heroicon-o-paper-clip')
                            ->schema([
                                ViewEntry::make('documents_preview')
                                    ->view('filament.infolists.oprec-documents'),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(['default' => 12, 'lg' => 4])
                    ->schema([
                        Section::make('Biodata & Kontak Pelamar')
                            ->icon('heroicon-o-user-circle')
                            ->schema([
                                TextEntry::make('application_code')
                                    ->label('Kode Pendaftaran')
                                    ->fontFamily('mono')
                                    ->weight('bold')
                                    ->copyable(),
                                TextEntry::make('nim')
                                    ->label('NIM')
                                    ->fontFamily('mono')
                                    ->copyable(),
                                TextEntry::make('email')
                                    ->label('Email')
                                    ->icon('heroicon-o-envelope')
                                    ->copyable(),
                                TextEntry::make('phone')
                                    ->label('Nomor WhatsApp')
                                    ->icon('heroicon-o-phone')
                                    ->copyable(),
                                TextEntry::make('created_at')
                                    ->label('Tanggal Mendaftar')
                                    ->icon('heroicon-o-clock')
                                    ->dateTime('d F Y, H:i'),
                            ]),

                        Section::make('Gelombang & Pilihan Unit')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema([
                                TextEntry::make('batch.title')
                                    ->label('Gelombang Oprec')
                                    ->weight('semibold'),
                                TextEntry::make('batch.oprec_type')
                                    ->label('Jenis Rekrutmen')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state) => $state === 'kepanitiaan' ? 'Kepanitiaan Proker' : 'Pengurus Kabinet')
                                    ->color(fn (?string $state) => $state === 'kepanitiaan' ? 'info' : 'primary'),
                                TextEntry::make('committee_division_choice')
                                    ->label('Pilihan Divisi Kepanitiaan')
                                    ->badge()
                                    ->color('info')
                                    ->visible(fn (OprecApplication $record) => ($record->batch?->oprec_type ?? 'pengurus') === 'kepanitiaan')
                                    ->placeholder('-'),
                                TextEntry::make('firstDivision.name')
                                    ->label('Pilihan Biro/Dept 1')
                                    ->badge()
                                    ->color('primary')
                                    ->visible(fn (OprecApplication $record) => ($record->batch?->oprec_type ?? 'pengurus') === 'pengurus')
                                    ->placeholder('-'),
                                TextEntry::make('secondDivision.name')
                                    ->label('Pilihan Biro/Dept 2')
                                    ->badge()
                                    ->color('gray')
                                    ->visible(fn (OprecApplication $record) => ($record->batch?->oprec_type ?? 'pengurus') === 'pengurus')
                                    ->placeholder('-'),
                                TextEntry::make('acceptedDivision.name')
                                    ->label('Penempatan Final')
                                    ->badge()
                                    ->color('success')
                                    ->visible(fn (OprecApplication $record) => ($record->batch?->oprec_type ?? 'pengurus') === 'pengurus')
                                    ->placeholder('Belum ditentukan'),
                            ]),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageOprecApplications::route('/'),
            'view' => Pages\ViewOprecApplication::route('/{record}'),
            'edit' => Pages\EditOprecApplication::route('/{record}/edit'),
        ];
    }
}
