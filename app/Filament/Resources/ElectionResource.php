<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ElectionResource\Pages;
use App\Models\Cabinet;
use App\Models\Election;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ElectionResource extends Resource
{
    protected static ?string $model = Election::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    protected static string | UnitEnum | null $navigationGroup = 'Rekrutmen & Aspirasi';

    protected static ?string $navigationLabel = 'Pemira E-Voting';

    protected static ?string $modelLabel = 'Pemilihan Umum Raya';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Jadwal & Pengaturan Pemira HIMADIRA')
                ->columns(2)
                ->schema([
                    Select::make('cabinet_id')
                        ->label('Periode Kabinet')
                        ->relationship('cabinet', 'name')
                        ->default(fn () => Cabinet::active()?->id),
                    TextInput::make('title')->label('Judul Pemira')->required()->maxLength(255),
                    DateTimePicker::make('start_at')->label('Mulai Pemungutan Suara')->seconds(false)->required(),
                    DateTimePicker::make('end_at')->label('Batas Akhir Pemungutan Suara')->seconds(false)->required()->after('start_at'),
                    Textarea::make('description')->label('Deskripsi / Tata Tertib Pemira')->rows(2)->columnSpanFull(),
                    Select::make('voter_scope')
                        ->label('Hak Pilih (DPT)')
                        ->options([
                            'all' => 'Semua Mahasiswa & Pengurus Aktif',
                            'pengurus_only' => 'Khusus Pengurus Aktif HIMADIRA',
                        ])
                        ->default('all')
                        ->required(),
                    Toggle::make('is_active')->label('Aktifkan di Portal /pemira')->default(true),
                    Toggle::make('show_live_results')->label('Tampilkan Quick Count Real-Time')->default(true),
                ]),

            Section::make('Daftar Pasangan Calon (Paslon Kahim & Wakahim)')
                ->schema([
                    Repeater::make('candidates')
                        ->relationship()
                        ->label('Pasangan Calon')
                        ->columns(2)
                        ->schema([
                            TextInput::make('candidate_number')->label('No. Urut')->numeric()->required()->default(1),
                            TextInput::make('tagline')->label('Tagline / Nama Kabinet Usungan')->maxLength(255),
                            TextInput::make('chair_name')->label('Calon Ketua Himpunan')->required(),
                            TextInput::make('vice_name')->label('Calon Wakil Ketua Himpunan')->required(),
                            FileUpload::make('photo')
                                ->label('Foto Paslon')
                                ->image()
                                ->maxSize(4096)
                                ->imageEditor()
                                ->imageEditorAspectRatios(['4:3', '1:1', '3:4', null])
                                ->disk('public')
                                ->openable()
                                ->downloadable()
                                ->directory('himadira/pemira')
                                ->columnSpanFull(),
                            Textarea::make('vision')->label('Visi')->rows(2)->columnSpanFull(),
                            Textarea::make('mission')->label('Misi')->rows(3)->columnSpanFull(),
                            TagsInput::make('work_programs')->label('Program Kerja Unggulan Paslon')->placeholder('Tambah proker unggulan lalu Enter')->columnSpanFull(),
                        ])
                        ->defaultItems(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul Pemira')->searchable()->weight('semibold'),
                TextColumn::make('start_at')->label('Mulai')->dateTime('d M Y H:i'),
                TextColumn::make('end_at')->label('Selesai')->dateTime('d M Y H:i'),
                TextColumn::make('candidates_count')->label('Paslon')->counts('candidates')->badge()->color('info'),
                TextColumn::make('votes_count')->label('Suara Masuk')->counts('votes')->badge()->color('success'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageElections::route('/'),
        ];
    }
}
