<?php

namespace App\Filament\Widgets;

use App\Services\BackendApiClient;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class CashFlowChartWidget extends ChartWidget
{
    use HasWidgetShield;
    protected ?string $heading = 'Arus Kas Kabinet (6 Bulan Terakhir — via Backend API :8001)';

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = '15s';

    protected int | string | array $columnSpan = 'full';

    protected function getData(): array
    {
        $overview = BackendApiClient::get('dashboard/overview');
        $chart = $overview['chart'] ?? ['labels' => [], 'incomes' => [], 'expenses' => []];

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan (Rp)',
                    'data' => $chart['incomes'] ?? [],
                    'backgroundColor' => 'rgba(16, 185, 129, 0.75)',
                    'borderColor' => '#10b981',
                ],
                [
                    'label' => 'Pengeluaran (Rp)',
                    'data' => $chart['expenses'] ?? [],
                    'backgroundColor' => 'rgba(244, 63, 94, 0.75)',
                    'borderColor' => '#f43f5e',
                ],
            ],
            'labels' => $chart['labels'] ?? [],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
