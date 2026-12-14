<?php

namespace App\Filament\Resources\EventResource\RelationManagers;

use App\Models\Cabinet;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $title = 'Rincian Anggaran & Pengeluaran Event';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Tipe')->options([
                'income' => 'Pemasukan',
                'expense' => 'Pengeluaran',
            ])->default('expense')->required(),
            TextInput::make('category')->label('Kategori')->default('Program Kerja')->required(),
            TextInput::make('amount')->label('Nominal (Rp)')->numeric()->minValue(1)->prefix('Rp')->required(),
            DatePicker::make('transaction_date')->label('Tanggal')->default(now())->required(),
            Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transaction_date')->label('Tanggal')->date('d M Y'),
                TextColumn::make('type')->label('Tipe')->badge()->color(fn (string $state) => $state === 'income' ? 'success' : 'danger'),
                TextColumn::make('category')->label('Kategori'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn (int $state) => 'Rp ' . number_format($state, 0, ',', '.')),
                TextColumn::make('description')->label('Keterangan')->limit(40),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Catat Transaksi Event')
                    ->mutateDataUsing(function (array $data): array {
                        $data['cabinet_id'] = $this->getOwnerRecord()->cabinet_id ?? Cabinet::active()?->id;
                        $data['created_by'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
