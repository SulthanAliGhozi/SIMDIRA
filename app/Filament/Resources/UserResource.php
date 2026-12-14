<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\WhatsAppLinkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Organisasi';

    protected static ?string $navigationLabel = 'Aparatur & Pengurus';

    protected static ?string $modelLabel = 'Pengurus';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $count = User::where('is_active', true)->whereNotNull('division_id')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['division', 'roles']);
        $cabinetId = User::resolveActiveCabinetId();

        if ($cabinetId) {
            $query->withCount([
                'meetingAttendances as active_cabinet_attended_count' => fn (Builder $q) => $q
                    ->where('status', 'hadir')
                    ->whereHas('meeting', fn (Builder $mq) => $mq->where('cabinet_id', $cabinetId)),
            ]);
        }

        return $query;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'username', 'nim', 'email', 'position'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Pengurus')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(255),
                    TextInput::make('username')
                        ->label('Username')
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->helperText('Bisa dipakai untuk login selain email.'),
                    TextInput::make('nim')->label('NIM')->maxLength(30)->unique(ignoreRecord: true),
                    TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                    TextInput::make('phone')->label('No. WhatsApp')->tel()->maxLength(25),
                    Select::make('division_id')
                        ->label('Biro / Departemen')
                        ->relationship('division', 'name')
                        ->searchable()
                        ->preload(),
                    TextInput::make('position')->label('Jabatan')->maxLength(100),
                    FileUpload::make('avatar')
                        ->label('Foto Pengurus')
                        ->image()
                        ->maxSize(4096)
                        ->imageEditor()
                        ->imageEditorAspectRatios(['3:4', '1:1', '4:5', null])
                        ->disk('public')
                        ->openable()
                        ->downloadable()
                        ->directory('himadira/portraits')
                        ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual (disarankan rasio 3:4 untuk kartu profil kabinet).')
                        ->columnSpanFull(),
                    Select::make('roles')
                        ->label('Role Hak Akses')
                        ->relationship(
                            name: 'roles',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn (Builder $query): Builder => auth()->user()?->hasRole('super_admin')
                                ? $query
                                : $query->where('name', '!=', 'super_admin')
                        )
                        ->multiple()
                        ->preload()
                        ->visible(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'pimpinan']) ?? false)
                        ->dehydrated(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'pimpinan']) ?? false),
                    TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->dehydrated(fn (?string $state) => filled($state))
                        ->required(fn (string $operation) => $operation === 'create'),
                    Toggle::make('is_active')->label('Pengurus Aktif')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (User $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                ImageColumn::make('avatar')->label('Foto')->disk('public')->circular(),
                TextColumn::make('nim')->label('NIM')->searchable()->fontFamily('mono'),
                TextColumn::make('name')->label('Nama')->searchable()->weight('semibold')
                    ->description(fn (User $record): ?string => $record->username ? '@' . $record->username : null),
                TextColumn::make('username')->label('Username')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('division.code')->label('Unit')->badge()->color('primary')->placeholder('Mahasiswa'),
                TextColumn::make('position')->label('Jabatan')->searchable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'pimpinan' => 'primary',
                        'kepala_biro', 'ketua_departemen' => 'info',
                        'wakil_departemen' => 'warning',
                        'biro_adkeu', 'biro_mo', 'biro_minfo' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('attendance_rate')
                    ->label('Keaktifan Rapat')
                    ->formatStateUsing(fn ($state) => "{$state}%")
                    ->badge()
                    ->color(fn ($state) => $state >= 75 ? 'success' : ($state >= 50 ? 'warning' : 'danger')),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('division_id')->label('Biro / Departemen')->relationship('division', 'name'),
                SelectFilter::make('roles')->label('Role')->relationship('roles', 'name'),
            ])
            ->recordActions([
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->visible(fn (User $record) => filled($record->phone))
                    ->url(fn (User $record) => WhatsAppLinkService::buildUrl($record->phone, "Halo {$record->name}, "), shouldOpenInNewTab: true),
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
                ViewEntry::make('profile_header')
                    ->view('filament.infolists.user-profile-header')
                    ->columnSpanFull(),

                Tabs::make('Detail Aktivitas Pengurus')
                    ->columnSpan(['default' => 12, 'lg' => 8])
                    ->tabs([
                        Tab::make('Identitas & Kontak')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextEntry::make('name')
                                        ->label('Nama Lengkap')
                                        ->weight('bold'),
                                    TextEntry::make('username')
                                        ->label('Username Login')
                                        ->prefix('@')
                                        ->fontFamily('mono')
                                        ->copyable()
                                        ->placeholder('-'),
                                    TextEntry::make('nim')
                                        ->label('Nomor Induk Mahasiswa (NIM)')
                                        ->fontFamily('mono')
                                        ->copyable()
                                        ->placeholder('-'),
                                    TextEntry::make('email')
                                        ->label('Alamat Email')
                                        ->icon('heroicon-o-envelope')
                                        ->copyable(),
                                    TextEntry::make('phone')
                                        ->label('Nomor WhatsApp / HP')
                                        ->icon('heroicon-o-phone')
                                        ->copyable()
                                        ->placeholder('Belum diisi'),
                                    TextEntry::make('created_at')
                                        ->label('Terdaftar Sejak')
                                        ->icon('heroicon-o-calendar')
                                        ->dateTime('d F Y, H:i'),
                                ]),
                            ]),
                        Tab::make('Riwayat Presensi Rapat')
                            ->icon('heroicon-o-clipboard-document-check')
                            ->badge(fn (User $record) => (string) $record->meetingAttendances()->count())
                            ->schema([
                                ViewEntry::make('attendances_table')
                                    ->view('filament.infolists.user-attendances-list'),
                            ]),
                        Tab::make('Riwayat Iuran Kas')
                            ->icon('heroicon-o-banknotes')
                            ->badge(fn (User $record) => (string) $record->cashDues()->count())
                            ->schema([
                                ViewEntry::make('cash_dues_table')
                                    ->view('filament.infolists.user-cash-dues-list'),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(['default' => 12, 'lg' => 4])
                    ->schema([
                        Section::make('Unit Kerja & Jabatan')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                TextEntry::make('division.name')
                                    ->label('Biro / Departemen')
                                    ->badge()
                                    ->color('primary')
                                    ->placeholder('Mahasiswa / Non-Pengurus'),
                                TextEntry::make('division.code')
                                    ->label('Kode Unit')
                                    ->fontFamily('mono')
                                    ->placeholder('-'),
                                TextEntry::make('position')
                                    ->label('Jabatan Struktural')
                                    ->weight('semibold')
                                    ->placeholder('-'),
                            ]),

                        Section::make('Hak Akses & Keamanan')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                TextEntry::make('roles.name')
                                    ->label('Role Shield RBAC')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'super_admin' => 'danger',
                                        'pimpinan' => 'primary',
                                        'kepala_biro', 'ketua_departemen' => 'info',
                                        'wakil_departemen' => 'warning',
                                        default => 'gray',
                                    })
                                    ->placeholder('Belum ada role'),
                                IconEntry::make('is_active')
                                    ->label('Status Akun Aktif')
                                    ->boolean(),
                                TextEntry::make('permissions_count')
                                    ->label('Total Permission Aktif')
                                    ->state(fn (User $record): string => $record->hasRole('super_admin')
                                        ? 'Semua Hak Akses (Super Admin)'
                                        : $record->getAllPermissions()->count() . ' permission'),
                            ]),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
