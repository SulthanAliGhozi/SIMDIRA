<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CabinetResource\Pages;
use App\Models\Cabinet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CabinetResource extends Resource
{
    protected static ?string $model = Cabinet::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Organisasi';

    protected static ?string $navigationLabel = 'Periode Kabinet';

    protected static ?string $modelLabel = 'Periode Kabinet';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas & Periode Kabinet')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Kabinet')
                        ->placeholder('HIMADIRA · Kabinet Resonansi')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    DatePicker::make('start_date')->label('Tanggal Mulai')->required(),
                    DatePicker::make('end_date')->label('Tanggal Selesai')->required()->after('start_date'),
                    Toggle::make('is_active')
                        ->label('Jadikan Kabinet Aktif Saat Ini')
                        ->helperText('Otomatis mengganti identitas kabinet aktif di Beranda, Profil Kabinet, Sidebar, dan Kop Surat PDF.')
                        ->default(true)
                        ->columnSpanFull(),
                    FileUpload::make('logo_path')
                        ->label('Logo Kabinet')
                        ->image()
                        ->maxSize(4096)
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1', '4:3', null])
                        ->disk('public')
                        ->directory('himadira/logos')
                        ->openable()
                        ->downloadable()
                        ->helperText('Logo kabinet tampil di Sidebar Admin, Footer Portal, Halaman /kabinet, dan Kop Surat PDF.')
                        ->columnSpanFull(),
                ]),

            Section::make('Visi, Misi & Filosofi Kabinet')
                ->schema([
                    Textarea::make('vision')->label('Visi')->rows(3)->columnSpanFull(),
                    Textarea::make('mission')->label('Misi')->rows(5)->columnSpanFull(),
                    Textarea::make('philosophy')->label('Filosofi Logo & Kabinet')->rows(5)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public')->circular(),
                TextColumn::make('name')->label('Nama Kabinet')->searchable()->weight('semibold'),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y'),
                TextColumn::make('end_date')->label('Selesai')->date('d M Y'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('events_count')->label('Jumlah Proker')->counts('events')->badge(),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Cabinet $record): bool => ! $record->is_active && (auth()->user()?->can('Update:Cabinet') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Cabinet') ?? false)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Cabinet $record): string => "Aktifkan {$record->name}?")
                    ->modalDescription('Kabinet lain akan dinonaktifkan otomatis, dan seluruh tampilan Portal Utama, Halaman Kabinet, Sidebar, serta Kop Surat PDF akan langsung beralih ke kabinet ini.')
                    ->action(function (Cabinet $record): void {
                        $record->update(['is_active' => true]);
                        Notification::make()
                            ->title("{$record->name} sekarang menjadi Kabinet Aktif!")
                            ->body('Halaman Utama, /kabinet, Sidebar Admin, dan Kop Surat PDF sudah otomatis diperbarui.')
                            ->success()
                            ->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCabinets::route('/'),
        ];
    }
}
