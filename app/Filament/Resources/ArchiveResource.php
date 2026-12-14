<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveResource\Pages;
use App\Models\Archive;
use App\Models\Cabinet;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ArchiveResource extends Resource
{
    protected static ?string $model = Archive::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'Digitalisasi Arsip (Adkeu)';

    protected static ?string $modelLabel = 'Arsip Dokumen';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('cabinet_id')
                ->label('Periode Kabinet')
                ->relationship('cabinet', 'name')
                ->default(fn () => Cabinet::active()?->id)
                ->required(),
            Select::make('category')->label('Kategori Dokumen')->options([
                'AD/ART' => 'AD/ART',
                'GBHO' => 'GBHO',
                'Proposal' => 'Proposal',
                'LPJ' => 'LPJ',
                'MoU' => 'MoU / Kerja Sama',
                'Sertifikat' => 'Sertifikat',
                'Lainnya' => 'Lainnya',
            ])->required(),
            TextInput::make('title')->label('Judul Dokumen')->required()->columnSpanFull(),
            Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
            FileUpload::make('file_path')
                ->label('File Dokumen (PDF/DOCX/ZIP)')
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
                ->directory('archives')
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul Dokumen')->searchable()->weight('semibold'),
                TextColumn::make('category')->label('Kategori')->badge()->color('primary'),
                TextColumn::make('cabinet.name')->label('Kabinet')->limit(26),
                TextColumn::make('uploader.name')->label('Diunggah Oleh'),
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y'),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
                SelectFilter::make('category')->options([
                    'AD/ART' => 'AD/ART', 'GBHO' => 'GBHO', 'Proposal' => 'Proposal',
                    'LPJ' => 'LPJ', 'MoU' => 'MoU', 'Sertifikat' => 'Sertifikat', 'Lainnya' => 'Lainnya',
                ]),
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
            'index' => Pages\ManageArchives::route('/'),
        ];
    }
}
