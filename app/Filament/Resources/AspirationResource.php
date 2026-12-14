<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AspirationResource\Pages;
use App\Models\Aspiration;
use App\Services\GeminiAiService;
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
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AspirationResource extends Resource
{
    protected static ?string $model = Aspiration::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string | UnitEnum | null $navigationGroup = 'Rekrutmen & Aspirasi';

    protected static ?string $navigationLabel = 'Lapor Dira (Aspirasi)';

    protected static ?string $modelLabel = 'Lapor Dira';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['ticket_code', 'title', 'sender_name', 'ai_category'];
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Aspiration::whereIn('status', ['received', 'reviewed'])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ticket_code')->label('Kode Tiket')->disabled(),
            Toggle::make('is_anonymous')->label('Anonim'),
            TextInput::make('sender_name')->label('Nama Pengirim'),
            TextInput::make('sender_email')->label('Email Pengirim')->email(),
            TextInput::make('title')->label('Judul Aspirasi')->required()->columnSpanFull(),
            Textarea::make('content')->label('Isi Aspirasi')->rows(4)->required()->columnSpanFull(),
            TextInput::make('ai_category')->label('Kategori (AI)'),
            TextInput::make('ai_sentiment')->label('Sentimen (AI)'),
            TextInput::make('ai_urgency')->label('Urgensi (AI)'),
            Select::make('status')->label('Status Penanganan')->options([
                'received' => 'Masuk',
                'reviewed' => 'Ditinjau',
                'escalated' => 'Diteruskan ke Prodi/Kampus',
                'resolved' => 'Selesai',
            ])->required(),
            Textarea::make('official_response')->label('Tanggapan Resmi HIMADIRA (Tampil di Portal Pelacakan)')->rows(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('ticket_code')->label('Tiket')->fontFamily('mono')->searchable()->copyable(),
                TextColumn::make('display_sender')->label('Pengirim'),
                TextColumn::make('title')->label('Judul')->searchable()->weight('semibold')->limit(32),
                TextColumn::make('ai_category')->label('Kategori AI')->badge()->color('info')->placeholder('Proses...'),
                TextColumn::make('ai_urgency')->label('Urgensi AI')->badge()->color(fn (?string $state) => match ($state) {
                    'Tinggi' => 'danger',
                    'Sedang' => 'warning',
                    default => 'success',
                })->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state) => match ($state) {
                    'resolved' => 'success',
                    'escalated' => 'primary',
                    'reviewed' => 'warning',
                    default => 'gray',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'received' => 'Masuk',
                    'reviewed' => 'Ditinjau',
                    'escalated' => 'Diteruskan ke Prodi',
                    'resolved' => 'Selesai',
                ]),
                SelectFilter::make('ai_urgency')->label('Urgensi AI')->options([
                    'Tinggi' => 'Tinggi',
                    'Sedang' => 'Sedang',
                    'Rendah' => 'Rendah',
                ]),
            ])
            ->recordActions([
                Action::make('respond')
                    ->label('Tanggapi')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('Update:Aspiration') ?? false)
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Aspiration') ?? false)
                    ->form([
                        Select::make('status')->label('Update Status')->options([
                            'reviewed' => 'Ditinjau',
                            'escalated' => 'Diteruskan ke Prodi/Kampus',
                            'resolved' => 'Selesai',
                        ])->default('resolved')->required(),
                        Textarea::make('official_response')->label('Tanggapan Resmi HIMADIRA')->rows(4)->required(),
                    ])
                    ->action(function (Aspiration $record, array $data) {
                        $record->update([
                            'status' => $data['status'],
                            'official_response' => $data['official_response'],
                            'responded_by' => auth()->id(),
                            'responded_at' => now(),
                        ]);
                        Notification::make()->title('Tanggapan resmi tersimpan & dapat dilihat mahasiswa via kode tiket.')->success()->send();
                    }),
                Action::make('reanalyze_ai')
                    ->label('AI Analisis')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->visible(fn (): bool => auth()->user()?->can('Update:Aspiration') ?? false)
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Aspiration') ?? false)
                    ->action(function (Aspiration $record) {
                        $res = \App\Services\BackendApiClient::post("aspirations/{$record->id}/ai-analyze");
                        Notification::make()->title("Hasil AI (:8001): {$res['category']} | {$res['sentiment']} | Urgensi {$res['urgency']}")->success()->send();
                    }),
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (Aspiration $record): string => route('pdf.aspiration-ticket', $record->ticket_code))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ManageAspirations::route('/'),
        ];
    }
}
