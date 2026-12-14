@php
    /** @var \App\Models\OprecApplication $record */
    $record = $getRecord();
    $record->loadMissing(['batch', 'firstDivision', 'secondDivision', 'acceptedDivision', 'promotedUser']);

    $initials = collect(explode(' ', trim((string) $record->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $isKepanitiaan = ($record->batch?->oprec_type ?? 'pengurus') === 'kepanitiaan';
    $status = $record->status ?? 'submitted';

    $steps = [
        ['key' => 'submitted', 'label' => 'Daftar Masuk', 'order' => 1],
        ['key' => 'document_passed', 'label' => 'Lolos Berkas', 'order' => 2],
        ['key' => 'interview', 'label' => 'Wawancara', 'order' => 3],
        ['key' => $status === 'rejected' ? 'rejected' : 'accepted', 'label' => $status === 'rejected' ? 'Ditolak' : 'Diterima', 'order' => 4],
    ];

    $currentOrder = match ($status) {
        'submitted' => 1,
        'document_passed' => 2,
        'interview' => 3,
        'accepted', 'rejected' => 4,
        default => 1,
    };

    $statusBadgeText = match ($status) {
        'submitted' => 'Daftar Masuk',
        'document_passed' => 'Lolos Berkas',
        'interview' => 'Tahap Wawancara',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
        default => strtoupper($status),
    };
@endphp

<style>
    .sd-ats-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        overflow: hidden;
    }
    .dark .sd-ats-card {
        border-color: rgba(255, 255, 255, 0.1);
        background: #18181b;
    }
    .sd-ats-top {
        background: linear-gradient(120deg, #001529 0%, #003a6b 60%, #005DA3 100%);
        padding: 22px 24px;
        color: #ffffff;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
    }
    .sd-ats-left {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .sd-ats-avatar {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.16);
        border: 1.5px solid rgba(255, 255, 255, 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 800;
        color: #ffffff;
        flex-shrink: 0;
    }
    .sd-ats-name {
        margin: 0;
        font-size: 20px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1.25;
    }
    .sd-ats-sub {
        margin: 4px 0 0;
        font-size: 12.5px;
        color: rgba(226, 232, 240, 0.92);
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    .sd-ats-chip {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.22);
    }
    .sd-ats-score-box {
        display: flex;
        align-items: center;
        gap: 14px;
        background: rgba(0, 0, 0, 0.24);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 12px;
        padding: 10px 16px;
    }
    .sd-ats-score-num {
        font-size: 26px;
        font-weight: 800;
        line-height: 1;
        color: #facc15;
    }
    .sd-ats-score-meta {
        font-size: 11px;
        color: rgba(226, 232, 240, 0.9);
        line-height: 1.35;
    }
    .sd-ats-stepper {
        padding: 18px 24px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    @media (max-width: 768px) {
        .sd-ats-stepper { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .sd-step {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .dark .sd-step {
        border-color: rgba(255, 255, 255, 0.08);
        background: rgba(255, 255, 255, 0.03);
    }
    .sd-step.is-done {
        border-color: #86efac;
        background: #f0fdf4;
    }
    .dark .sd-step.is-done {
        border-color: rgba(16, 185, 129, 0.35);
        background: rgba(16, 185, 129, 0.12);
    }
    .sd-step.is-current {
        border-color: #005DA3;
        background: #eff6ff;
    }
    .dark .sd-step.is-current {
        border-color: rgba(56, 189, 248, 0.45);
        background: rgba(0, 93, 163, 0.25);
    }
    .sd-step.is-rejected {
        border-color: #fca5a5;
        background: #fef2f2;
    }
    .dark .sd-step.is-rejected {
        border-color: rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.16);
    }
    .sd-step-num {
        width: 26px;
        height: 26px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        flex-shrink: 0;
        background: #e2e8f0;
        color: #475569;
    }
    .dark .sd-step-num { background: rgba(255, 255, 255, 0.12); color: #d4d4d8; }
    .sd-step.is-done .sd-step-num { background: #16a34a; color: #ffffff; }
    .sd-step.is-current .sd-step-num { background: #005DA3; color: #ffffff; }
    .sd-step.is-rejected .sd-step-num { background: #dc2626; color: #ffffff; }
    .sd-step-label {
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.25;
    }
    .dark .sd-step-label { color: #f4f4f5; }
    .sd-step-state {
        font-size: 10.5px;
        color: #64748b;
    }
    .dark .sd-step-state { color: #a1a1aa; }
</style>

<div class="sd-ats-card">
    <div class="sd-ats-top">
        <div class="sd-ats-left">
            <div class="sd-ats-avatar">{{ $initials ?: 'OP' }}</div>
            <div>
                <h2 class="sd-ats-name">{{ $record->name }}</h2>
                <div class="sd-ats-sub">
                    <span class="sd-ats-chip" style="font-family: ui-monospace, monospace;">{{ $record->application_code }}</span>
                    <span class="sd-ats-chip">{{ $isKepanitiaan ? 'Oprec Kepanitiaan' : 'Oprec Pengurus' }}</span>
                    <span>NIM {{ $record->nim }}</span>
                    @if ($record->batch)
                        <span>·</span>
                        <span>{{ $record->batch->title }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="sd-ats-score-box">
            <div class="sd-ats-score-num">{{ $record->interview_score !== null ? $record->interview_score : '-' }}</div>
            <div class="sd-ats-score-meta">
                <strong style="display: block; color: #ffffff; font-size: 12px;">{{ $statusBadgeText }}</strong>
                Skor Wawancara (0-100)
            </div>
        </div>
    </div>

    <div class="sd-ats-stepper">
        @foreach ($steps as $step)
            @php
                $isRejectedFinal = $status === 'rejected' && $step['order'] === 4;
                $isDone = ! $isRejectedFinal && ($step['order'] < $currentOrder || ($status === 'accepted' && $step['order'] === 4));
                $isCurrent = ! $isDone && ! $isRejectedFinal && $step['order'] === $currentOrder;
                $cls = $isRejectedFinal ? 'is-rejected' : ($isDone ? 'is-done' : ($isCurrent ? 'is-current' : ''));
                $subState = $isRejectedFinal ? 'Tidak lolos' : ($isDone ? 'Selesai' : ($isCurrent ? 'Tahap saat ini' : 'Menunggu'));
            @endphp
            <div class="sd-step {{ $cls }}">
                <div class="sd-step-num">{{ $step['order'] }}</div>
                <div>
                    <div class="sd-step-label">{{ $step['label'] }}</div>
                    <div class="sd-step-state">{{ $subState }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
