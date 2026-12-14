<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LetterResource\Pages;
use App\Models\Cabinet;
use App\Models\Letter;
use App\Services\GeminiAiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class LetterResource extends Resource
{
    protected static ?string $model = Letter::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-envelope-open';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'E-Persuratan';

    protected static ?string $modelLabel = 'Surat';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('cabinet_id')
                ->label('Kabinet')
                ->relationship('cabinet', 'name')
                ->default(fn () => Cabinet::active()?->id)
                ->required(),
            Select::make('type')->label('Jenis')->options([
                'outgoing' => 'Surat Keluar',
                'incoming' => 'Surat Masuk',
            ])->default('outgoing')->live()->required(),
            Select::make('category_code')->label('Kategori Surat')->options([
                'EXT' => 'EXT (Eksternal)',
                'INT' => 'INT (Internal)',
                'SK' => 'SK (Surat Keputusan)',
                'UND' => 'UND (Undangan)',
            ])->default('EXT')->required(),
            TextInput::make('letter_number')
                ->label('Nomor Surat')
                ->unique(ignoreRecord: true)
                ->required(fn (Get $get): bool => $get('type') === 'incoming')
                ->helperText(fn (Get $get): string => $get('type') === 'incoming'
                    ? 'Wajib isi nomor surat asli dari pengirim surat masuk.'
                    : 'Kosongkan agar sistem Auto-Generate (contoh: 001/EXT/HIMADIRA/XII/2026).'),
            TextInput::make('subject')->label('Perihal')->required()->columnSpanFull(),
            TextInput::make('sender_or_recipient')->label('Pengirim / Tujuan')->required(),
            DatePicker::make('letter_date')->label('Tanggal Surat')->default(now())->required(),
            Textarea::make('content')->label('Isi / Draf Surat')->rows(5)->columnSpanFull(),
            FileUpload::make('file_path')
                ->label('Scan / File PDF Surat')
                ->acceptedFileTypes([
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip',
                ])
                ->maxSize(10240)
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('letters')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('letter_date', 'desc')
            ->columns([
                TextColumn::make('letter_number')->label('No. Surat')->fontFamily('mono')->searchable()->copyable()->weight('semibold'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'outgoing' ? 'Keluar' : 'Masuk')
                    ->color(fn (string $state) => $state === 'outgoing' ? 'primary' : 'success'),
                TextColumn::make('subject')->label('Perihal')->searchable()->limit(36),
                TextColumn::make('sender_or_recipient')->label('Pengirim / Tujuan')->limit(26),
                TextColumn::make('letter_date')->label('Tanggal')->date('d M Y'),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
                SelectFilter::make('type')->options(['outgoing' => 'Surat Keluar', 'incoming' => 'Surat Masuk']),
                SelectFilter::make('category_code')->label('Kategori')->options(['EXT' => 'EXT', 'INT' => 'INT', 'SK' => 'SK', 'UND' => 'UND']),
            ])
            ->recordActions([
                Action::make('ai_draft')
                    ->label('AI Draf')
                    ->icon('heroicon-o-sparkles')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Buat Draf Isi Surat dengan AI?')
                    ->modalDescription('Isi draf surat saat ini akan diganti dengan draf resmi buatan AI berdasarkan perihal & tujuan surat.')
                    ->visible(fn (): bool => auth()->user()?->can('Update:Letter') ?? false)
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Letter') ?? false)
                    ->action(function (Letter $record) {
                        $res = \App\Services\BackendApiClient::post('ai/draft', [
                            'type' => 'letter',
                            'topic' => $record->subject,
                            'audience' => $record->sender_or_recipient,
                        ]);
                        $draft = trim((string) ($res['draft'] ?? ''));
                        if ($draft === '') {
                            Notification::make()->title('AI tidak mengembalikan draf. Isi surat sebelumnya dipertahankan.')->warning()->send();

                            return;
                        }
                        $record->update(['content' => $draft]);
                        Notification::make()->title('Draf surat resmi berhasil dibuat oleh AI Gemini via Backend API (:8001)!')->success()->send();
                    }),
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
            'index' => Pages\ManageLetters::route('/'),
        ];
    }
}
