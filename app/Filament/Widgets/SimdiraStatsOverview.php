<?php

namespace App\Filament\Widgets;

use App\Services\BackendApiClient;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SimdiraStatsOverview extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $overview = BackendApiClient::get('dashboard/overview');
        $stats = $overview['stats'] ?? [];
        $cabinetName = $overview['cabinet_name'] ?? 'HIMADIRA';
        $balance = (int) ($stats['balance'] ?? 0);
        $activeEvents = (int) ($stats['active_events'] ?? 0);
        $totalRegistrants = (int) ($stats['total_registrants'] ?? 0);
        $borrowedItems = (int) ($stats['borrowed_items'] ?? 0);
        $unpaidDues = (int) ($stats['unpaid_dues'] ?? 0);
        $openAspirations = (int) ($stats['open_aspirations'] ?? 0);

        return [
            Stat::make('Saldo Kas Kabinet', 'Rp ' . number_format($balance, 0, ',', '.'))
                ->description($unpaidDues > 0 ? "{$cabinetName} · {$unpaidDues} tagihan kas belum lunas" : "{$cabinetName} · Seluruh kas lancar")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($balance >= 0 ? 'success' : 'danger'),

            Stat::make('Proker Aktif & Pending', (string) $activeEvents)
                ->description("{$totalRegistrants} peserta terdaftar di event")
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('Inventaris Dipinjam', "{$borrowedItems} Unit")
                ->description($borrowedItems > 0 ? 'Unit aktif sedang dipinjam / menunggu pengembalian' : 'Seluruh unit inventaris tersedia di sekretariat')
                ->descriptionIcon('heroicon-m-cube')
                ->color($borrowedItems > 0 ? 'warning' : 'success'),

            Stat::make('Aspirasi Menunggu', (string) $openAspirations)
                ->description('Masukan mahasiswa perlu ditindaklanjuti')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color($openAspirations > 0 ? 'danger' : 'success'),
        ];
    }
}
