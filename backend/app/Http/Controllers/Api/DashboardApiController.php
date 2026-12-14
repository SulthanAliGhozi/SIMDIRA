<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\InventoryLoan;
use App\Models\Transaction;

class DashboardApiController extends Controller
{
    public function overview()
    {
        $cabinet = Cabinet::active();
        $balance = Transaction::currentBalance($cabinet?->id);
        $activeEvents = Event::where('cabinet_id', $cabinet?->id)
            ->whereIn('status', ['approved', 'pending'])
            ->whereHas('scheduleTag', fn ($q) => $q->where('is_blackout', false))
            ->count();
        $totalRegistrants = EventRegistration::whereIn('payment_status', ['free', 'paid'])
            ->when($cabinet, fn ($q) => $q->whereHas('event', fn ($eq) => $eq->where('cabinet_id', $cabinet->id)))
            ->count();
        $borrowedItems = (int) InventoryLoan::where('status', 'borrowed')->sum('quantity');
        $unpaidDues = CashDue::where('cabinet_id', $cabinet?->id)
            ->where('month', (int) now()->format('n'))
            ->where('year', (int) now()->format('Y'))
            ->where('status', '!=', 'paid')
            ->count();
        $openAspirations = Aspiration::whereIn('status', ['received', 'reviewed'])->count();

        $labels = [];
        $incomes = [];
        $expenses = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->translatedFormat('M Y');
            $incomes[] = (int) Transaction::where('cabinet_id', $cabinet?->id)
                ->where('type', 'income')
                ->whereYear('transaction_date', $month->year)
                ->whereMonth('transaction_date', $month->month)
                ->sum('amount');
            $expenses[] = (int) Transaction::where('cabinet_id', $cabinet?->id)
                ->where('type', 'expense')
                ->whereYear('transaction_date', $month->year)
                ->whereMonth('transaction_date', $month->month)
                ->sum('amount');
        }

        return response()->json([
            'cabinet_name' => $cabinet?->name ?? 'Belum ada kabinet aktif',
            'stats' => [
                'balance' => $balance,
                'active_events' => $activeEvents,
                'total_registrants' => $totalRegistrants,
                'borrowed_items' => $borrowedItems,
                'unpaid_dues' => $unpaidDues,
                'open_aspirations' => $openAspirations,
            ],
            'chart' => [
                'labels' => $labels,
                'incomes' => $incomes,
                'expenses' => $expenses,
            ],
        ]);
    }
}
