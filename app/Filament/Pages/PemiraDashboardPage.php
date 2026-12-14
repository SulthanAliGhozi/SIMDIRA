<?php

namespace App\Filament\Pages;

use App\Models\Election;
use App\Models\ElectionVote;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class PemiraDashboardPage extends Page
{
    use HasPageShield;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static string | UnitEnum | null $navigationGroup = 'Rekrutmen & Aspirasi';

    protected static ?string $navigationLabel = 'Dashboard Live Pemira';

    protected static ?string $title = 'Dashboard Real-Time Quick Count Pemira HIMADIRA';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.pemira-dashboard-page';

    public ?int $selectedElectionId = null;

    public function mount(): void
    {
        $this->selectedElectionId = Election::where('is_active', true)->latest('start_at')->value('id')
            ?? Election::latest('start_at')->value('id');
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/pemira-dashboard-page') => 'Dashboard Live Pemira',
        ];
    }

    public function toggleLiveResults(): void
    {
        abort_unless(auth()->user()?->can('Update:Election'), 403);
        if (! $this->election) {
            return;
        }
        $next = ! $this->election->show_live_results;
        $this->election->update(['show_live_results' => $next]);
        Notification::make()
            ->title($next ? 'Quick Count publik DIAKTIFKAN di /pemira.' : 'Quick Count publik DISEMBUNYIKAN sementara.')
            ->success()
            ->send();
    }

    public function toggleVotingOpen(): void
    {
        abort_unless(auth()->user()?->can('Update:Election'), 403);
        if (! $this->election) {
            return;
        }
        $next = ! $this->election->is_active;
        $this->election->update(['is_active' => $next]);
        Notification::make()
            ->title($next ? 'Pemungutan suara Pemira DIBUKA.' : 'Pemungutan suara Pemira DITUTUP.')
            ->warning()
            ->send();
    }

    public function getElectionsProperty()
    {
        return Election::orderByDesc('start_at')->get();
    }

    public function getElectionProperty(): ?Election
    {
        if (! $this->selectedElectionId) {
            return null;
        }

        return Election::with(['candidates' => fn ($q) => $q->withCount('votes')->orderBy('candidate_number')])
            ->find($this->selectedElectionId);
    }

    public function getStatsProperty(): array
    {
        $election = $this->election;
        if (! $election) {
            return [
                'total_votes' => 0,
                'total_dpt' => 0,
                'turnout_pct' => 0,
                'remaining_dpt' => 0,
                'leader' => null,
                'lead_margin' => 0,
                'candidates' => [],
                'unit_breakdown' => [],
                'recent_voters' => collect(),
            ];
        }

        $totalVotes = $election->votes()->count();
        $totalDpt = $election->voter_scope === 'pengurus_only'
            ? User::where('is_active', true)->whereNotNull('division_id')->count()
            : User::where('is_active', true)->count();
        $turnoutPct = $totalDpt > 0 ? round(($totalVotes / $totalDpt) * 100, 1) : 0.0;

        $candidates = $election->candidates->map(function ($c) use ($totalVotes) {
            $votes = (int) ($c->votes_count ?? 0);

            return [
                'id' => $c->id,
                'number' => $c->candidate_number,
                'chair_name' => $c->chair_name,
                'vice_name' => $c->vice_name,
                'tagline' => $c->tagline,
                'photo' => $c->photo,
                'votes' => $votes,
                'pct' => $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0.0,
            ];
        })->values()->all();

        $sorted = $candidates;
        usort($sorted, fn ($a, $b) => $b['votes'] <=> $a['votes']);
        $leader = ($sorted[0]['votes'] ?? 0) > 0 ? $sorted[0] : null;
        $runnerUpVotes = $sorted[1]['votes'] ?? 0;
        $leadMargin = $leader ? max(0, $leader['votes'] - $runnerUpVotes) : 0;

        $unitBreakdown = ElectionVote::where('election_id', $election->id)
            ->selectRaw("COALESCE(voter_unit, 'Mahasiswa D3 RPLA') as unit_label, COUNT(*) as cnt")
            ->groupBy('unit_label')
            ->orderByDesc('cnt')
            ->limit(8)
            ->get()
            ->map(fn ($r) => ['label' => $r->unit_label, 'count' => (int) $r->cnt])
            ->all();

        // Log kehadiran pemilih (TANPA kolom paslon — menjaga asas Rahasia LUBER JURDIL)
        $recentVoters = ElectionVote::where('election_id', $election->id)
            ->latest('voted_at')
            ->limit(20)
            ->get(['id', 'receipt_code', 'voter_name', 'voter_nim', 'voter_unit', 'voted_at']);

        return [
            'total_votes' => $totalVotes,
            'total_dpt' => $totalDpt,
            'turnout_pct' => $turnoutPct,
            'remaining_dpt' => max(0, $totalDpt - $totalVotes),
            'leader' => $leader,
            'lead_margin' => $leadMargin,
            'candidates' => $candidates,
            'unit_breakdown' => $unitBreakdown,
            'recent_voters' => $recentVoters,
        ];
    }
}
