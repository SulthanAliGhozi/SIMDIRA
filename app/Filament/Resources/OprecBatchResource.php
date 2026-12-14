<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OprecBatchResource\Pages;
use App\Models\Cabinet;
use App\Models\OprecBatch;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OprecBatchResource extends Resource
{
    protected static ?string $model = OprecBatch::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static string | UnitEnum | null $navigationGroup = 'Rekrutmen & Aspirasi';

    protected static ?string $navigationLabel = 'Gelombang Oprec';

    protected static ?string $modelLabel = 'Gelombang Oprec';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('cabinet_id')
                ->label('Kabinet')
                ->relationship('cabinet', 'name')
                ->default(fn () => Cabinet::active()?->id)
                ->required(),
            TextInput::make('title')
                ->label('Judul Gelombang Oprec')
                ->required(),
            Select::make('oprec_type')
                ->label('Jenis Oprec')
                ->options([
                    'pengurus' => 'Pengurus / Staf Muda',
                    'kepanitiaan' => 'Kepanitiaan Proker',
                ])
                ->default('pengurus')
                ->live()
                ->required(),
            Select::make('audience')
                ->label('Target Pendaftar')
                ->options([
                    'semua_mahasiswa' => 'Semua Mahasiswa D3 RPLA',
                    'khusus_pengurus' => 'Khusus Pengurus Aktif HIMADIRA',
                ])
                ->default('semua_mahasiswa')
                ->required(),
            Select::make('pic_division_id')
                ->label('Biro / Departemen PIC')
                ->relationship('picDivision', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Select::make('pic_user_id')
                ->label('Staff / Pengurus PIC')
                ->relationship(
                    name: 'picUser',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn ($query) => $query->where('is_active', true)->whereNotNull('division_id')->orderBy('name')
                )
                ->searchable()
                ->preload()
                ->nullable(),
            Select::make('event_id')
                ->label('Proker Terkait (Opsional)')
                ->relationship('event', 'title')
                ->searchable()
                ->preload()
                ->nullable()
                ->columnSpanFull(),
            TagsInput::make('committee_divisions')
                ->label('Daftar Divisi Kepanitiaan')
                ->placeholder('Ketik nama divisi lalu tekan Enter (mis. Acara, Humas, PDD)')
                ->visible(fn (Get $get) => $get('oprec_type') === 'kepanitiaan')
                ->columnSpanFull(),
            DatePicker::make('start_date')->label('Tanggal Buka')->default(now())->required(),
            DatePicker::make('end_date')->label('Tanggal Tutup')->default(now()->addDays(14))->afterOrEqual('start_date')->required(),
            Toggle::make('is_active')->label('Aktif / Tampil di Portal')->default(true)->columnSpanFull(),
            Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
            Textarea::make('requirements')->label('Persyaratan')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Gelombang Oprec')->searchable()->weight('semibold')->limit(36),
                TextColumn::make('oprec_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'kepanitiaan' ? 'Kepanitiaan' : 'Pengurus')
                    ->color(fn (?string $state) => $state === 'kepanitiaan' ? 'info' : 'primary'),
                TextColumn::make('audience')
                    ->label('Peserta')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'khusus_pengurus' ? 'Khusus Pengurus' : 'Semua Mahasiswa')
                    ->color(fn (?string $state) => $state === 'khusus_pengurus' ? 'warning' : 'success'),
                TextColumn::make('picDivision.code')
                    ->label('Unit PIC')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('picUser.name')
                    ->label('Pengurus PIC')
                    ->placeholder('-')
                    ->limit(24),
                TextColumn::make('end_date')->label('Tutup')->date('d M Y'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('applications_count')->label('Pelamar')->counts('applications')->badge()->color('primary'),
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
            'index' => Pages\ManageOprecBatches::route('/'),
        ];
    }
}
