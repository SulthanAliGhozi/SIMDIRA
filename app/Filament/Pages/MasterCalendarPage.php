<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CabinetCalendarWidget;
use App\Models\Cabinet;
use App\Models\ScheduleTag;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Pages\Page;
use UnitEnum;

class MasterCalendarPage extends Page
{
    use HasPageShield;
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string | UnitEnum | null $navigationGroup = 'Kalender & Proker';

    protected static ?string $navigationLabel = 'Sinkronisasi Proker (MO)';

    protected static ?string $title = 'Master Kalender & Sinkronisasi Proker Kabinet Resonansi';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.master-calendar-page';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_event')
                ->label('Ajukan Proker / Blackout Date')
                ->icon('heroicon-o-plus-circle')
                ->url(url('/admin/events/create')),
            Action::make('add_meeting')
                ->label('Jadwalkan Rapat')
                ->icon('heroicon-o-user-group')
                ->color('warning')
                ->url(url('/admin/meetings/create')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CabinetCalendarWidget::class,
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/master-calendar-page') => 'Sinkronisasi Proker (MO)',
        ];
    }

    public function getActiveCabinet(): ?Cabinet
    {
        return Cabinet::active();
    }

    public function getScheduleTags()
    {
        return ScheduleTag::orderBy('id')->get();
    }
}
