<?php

namespace App\Filament\Widgets;

use App\Models\Cabinet;
use App\Models\Event;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingAgendaWidget extends TableWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Agenda & Proker Terdekat';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $activeCabinet = Cabinet::active();

        return $table
            ->poll('15s')
            ->query(
                Event::query()
                    ->with(['division', 'scheduleTag'])
                    ->when($activeCabinet, fn ($q) => $q->where('cabinet_id', $activeCabinet->id))
                    ->where(function ($q) {
                        $q->whereNull('schedule_tag_id')
                            ->orWhereHas('scheduleTag', fn ($tq) => $tq->where('is_blackout', false));
                    })
                    ->whereIn('status', ['approved', 'pending'])
                    ->where('end_at', '>=', now())
                    ->orderBy('start_at')
                    ->limit(6)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Kegiatan')
                    ->limit(36)
                    ->weight('semibold'),
                TextColumn::make('scheduleTag.name')
                    ->label('Tag')
                    ->badge(),
                TextColumn::make('start_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->paginated(false);
    }
}
