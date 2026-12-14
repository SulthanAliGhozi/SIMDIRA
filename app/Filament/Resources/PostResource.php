<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use App\Services\GeminiAiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-newspaper';

    protected static string | UnitEnum | null $navigationGroup = 'Konten & Keamanan';

    protected static ?string $navigationLabel = 'Berita & Dokumentasi';

    protected static ?string $modelLabel = 'Berita';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Judul Berita / Pengumuman')->required()->columnSpanFull(),
            Select::make('category')->label('Kategori')->options([
                'Berita' => 'Berita',
                'Pengumuman' => 'Pengumuman',
                'Dokumentasi' => 'Dokumentasi',
            ])->default('Berita')->required(),
            Toggle::make('is_published')->label('Terbitkan di Portal Publik')->default(true),
            FileUpload::make('thumbnail')
                ->label('Gambar Sampul')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios(['16:9', '3:2', '4:3', null])
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('posts')
                ->helperText('Klik ikon pensil pada gambar untuk crop/zoom manual.')
                ->columnSpanFull(),
            Textarea::make('content')->label('Isi Konten')->rows(6)->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->weight('semibold')->limit(45),
                TextColumn::make('category')->label('Kategori')->badge(),
                TextColumn::make('author.name')->label('Penulis'),
                IconColumn::make('is_published')->label('Terbit')->boolean(),
                TextColumn::make('published_at')->label('Tanggal')->date('d M Y'),
            ])
            ->recordActions([
                Action::make('ai_draft')
                    ->label('AI Tulis Ulang')
                    ->icon('heroicon-o-sparkles')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('Update:Post') ?? false)
                    ->authorize(fn (): bool => auth()->user()?->can('Update:Post') ?? false)
                    ->action(function (Post $record) {
                        $res = \App\Services\BackendApiClient::post('ai/draft', [
                            'type' => 'post',
                            'topic' => $record->title,
                            'audience' => 'Mahasiswa HIMADIRA',
                        ]);
                        $record->update(['content' => $res['draft'] ?? '']);
                        Notification::make()->title('Konten pengumuman berhasil dibuat oleh AI Gemini via Backend API (:8001)!')->success()->send();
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
            'index' => Pages\ManagePosts::route('/'),
        ];
    }
}
