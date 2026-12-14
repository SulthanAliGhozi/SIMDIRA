<?php

namespace App\Filament\Pages;

use App\Models\Cabinet;
use App\Models\Event;
use App\Models\Meeting;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use UnitEnum;

class PengurusKpiPage extends Page
{
    use HasPageShield;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string | UnitEnum | null $navigationGroup = 'Rapat & Evaluasi';

    protected static ?string $navigationLabel = 'Rapor KPI Pengurus (MO)';

    protected static ?string $title = 'Rapor Keaktifan & KPI Pengurus HIMADIRA';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.pengurus-kpi-page';

    public ?int $selectedCabinetId = null;

    public function mount(): void
    {
        $this->selectedCabinetId = Cabinet::active()?->id;
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/pengurus-kpi-page') => 'Rapor KPI Pengurus',
        ];
    }

    public static function computeKpiRows(?Cabinet $cabinet = null): array
    {
        $cabinet ??= Cabinet::active();
        $cabinetId = $cabinet?->id;

        $totalMeetings = Meeting::when($cabinetId, fn ($q) => $q->where('cabinet_id', $cabinetId))->count();

        $users = User::with([
            'division',
            'meetingAttendances' => fn ($q) => $q->whereHas('meeting', fn ($mq) => $mq->when($cabinetId, fn ($qq) => $qq->where('cabinet_id', $cabinetId))),
            'cashDues' => fn ($q) => $q->when($cabinetId, fn ($qq) => $qq->where('cabinet_id', $cabinetId)),
        ])
            ->where('is_active', true)
            ->whereNotNull('division_id')
            ->orderBy('division_id')
            ->orderBy('id')
            ->get();

        $divEventCounts = Event::when($cabinetId, fn ($q) => $q->where('cabinet_id', $cabinetId))
            ->where('status', 'approved')
            ->selectRaw('division_id, COUNT(*) as cnt')
            ->groupBy('division_id')
            ->pluck('cnt', 'division_id')
            ->all();

        $rows = [];
        foreach ($users as $u) {
            $attended = $u->meetingAttendances->where('status', 'hadir')->count();
            $attPct = $totalMeetings > 0 ? round(($attended / $totalMeetings) * 100, 1) : 100.0;

            $duesTotal = $u->cashDues->count();
            $duesPaid = $u->cashDues->where('status', 'paid')->count();
            $kasPct = $duesTotal > 0 ? round(($duesPaid / $duesTotal) * 100, 1) : 100.0;

            $divEvents = (int) ($divEventCounts[$u->division_id] ?? 0);
            $prokerPct = $divEvents > 0 ? 100.0 : 75.0;

            $score = round(($attPct * 0.50) + ($kasPct * 0.35) + ($prokerPct * 0.15), 1);
            $grade = match (true) {
                $score >= 85 => 'A · Sangat Aktif',
                $score >= 70 => 'B · Aktif',
                $score >= 50 => 'C · Cukup',
                default => 'D · Perlu Pembinaan',
            };

            $rows[] = [
                'id' => $u->id,
                'name' => $u->name,
                'nim' => $u->nim ?: '-',
                'position' => $u->position ?: 'Pengurus',
                'division' => $u->division?->name ?? '-',
                'division_code' => $u->division?->code ?? '-',
                'attended' => $attended,
                'total_meetings' => $totalMeetings,
                'att_pct' => $attPct,
                'dues_paid' => $duesPaid,
                'dues_total' => $duesTotal,
                'kas_pct' => $kasPct,
                'score' => $score,
                'grade' => $grade,
            ];
        }

        usort($rows, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $rows;
    }

    public function getRowsProperty(): array
    {
        $cab = $this->selectedCabinetId ? Cabinet::find($this->selectedCabinetId) : Cabinet::active();

        return self::computeKpiRows($cab);
    }

    public function getCabinetsProperty()
    {
        return Cabinet::orderByDesc('start_date')->get();
    }
}
