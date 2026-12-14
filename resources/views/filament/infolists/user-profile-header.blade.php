@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $record->loadMissing(['division', 'roles', 'meetingAttendances.meeting', 'cashDues']);

    $avatarUrl = $record->getFilamentAvatarUrl();
    $initials = collect(explode(' ', trim((string) $record->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $attendanceRate = (float) ($record->attendance_rate ?? 0);
    $attendedCount = $record->meetingAttendances->where('status', 'hadir')->count();
    $totalDues = $record->cashDues->count();
    $paidDues = $record->cashDues->where('status', 'paid')->count();
    $roleNames = $record->getRoleNames()->all();
@endphp

<style>
    .sd-prof-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        overflow: hidden;
        font-family: inherit;
    }
    .dark .sd-prof-card {
        border-color: rgba(255, 255, 255, 0.1);
        background: #18181b;
    }
    .sd-prof-banner {
        height: 86px;
        background: linear-gradient(120deg, #001529 0%, #003a6b 58%, #005DA3 100%);
        position: relative;
    }
    .sd-prof-banner::after {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 86% 24%, rgba(250, 204, 21, 0.22) 0%, transparent 55%);
    }
    .sd-prof-body {
        padding: 0 24px 22px;
    }
    .sd-prof-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 18px;
        margin-top: -42px;
        position: relative;
        z-index: 2;
    }
    .sd-prof-id {
        display: flex;
        align-items: flex-end;
        gap: 18px;
        min-width: 0;
    }
    .sd-prof-avatar-wrap {
        position: relative;
        width: 92px;
        height: 92px;
        border-radius: 18px;
        border: 4px solid #ffffff;
        background: #005DA3;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 10px 25px -10px rgba(0, 21, 41, 0.35);
    }
    .dark .sd-prof-avatar-wrap {
        border-color: #18181b;
    }
    .sd-prof-avatar-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 22%;
    }
    .sd-prof-status-dot {
        position: absolute;
        right: 4px;
        bottom: 4px;
        width: 14px;
        height: 14px;
        border-radius: 9999px;
        border: 2px solid #ffffff;
        background: {{ $record->is_active ? '#10b981' : '#ef4444' }};
    }
    .dark .sd-prof-status-dot {
        border-color: #18181b;
    }
    .sd-prof-meta {
        padding-bottom: 4px;
    }
    .sd-prof-name {
        margin: 0;
        font-size: 21px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        letter-spacing: -0.02em;
    }
    .dark .sd-prof-name {
        color: #f8fafc;
    }
    .sd-prof-sub {
        margin: 4px 0 0;
        font-size: 13px;
        color: #475569;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .dark .sd-prof-sub {
        color: #a1a1aa;
    }
    .sd-prof-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }
    .sd-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.4;
    }
    .sd-badge-blue { background: #e0f2fe; color: #0369a1; }
    .dark .sd-badge-blue { background: rgba(0, 93, 163, 0.28); color: #7dd3fc; }
    .sd-badge-green { background: #dcfce7; color: #15803d; }
    .dark .sd-badge-green { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
    .sd-badge-red { background: #fee2e2; color: #b91c1c; }
    .dark .sd-badge-red { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
    .sd-badge-gray { background: #f1f5f9; color: #334155; }
    .dark .sd-badge-gray { background: rgba(255, 255, 255, 0.08); color: #d4d4d8; }

    .sd-prof-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-top: 20px;
        padding-top: 18px;
        border-top: 1px solid #e2e8f0;
    }
    .dark .sd-prof-kpis {
        border-top-color: rgba(255, 255, 255, 0.08);
    }
    @media (max-width: 768px) {
        .sd-prof-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .sd-kpi-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        background: #f8fafc;
    }
    .dark .sd-kpi-box {
        border-color: rgba(255, 255, 255, 0.08);
        background: rgba(255, 255, 255, 0.03);
    }
    .sd-kpi-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .dark .sd-kpi-label { color: #a1a1aa; }
    .sd-kpi-val {
        margin-top: 4px;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
    }
    .dark .sd-kpi-val { color: #f8fafc; }
    .sd-kpi-bar {
        margin-top: 6px;
        height: 5px;
        border-radius: 9999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .dark .sd-kpi-bar { background: rgba(255, 255, 255, 0.12); }
    .sd-kpi-bar-fill {
        height: 100%;
        border-radius: 9999px;
        background: {{ $attendanceRate >= 75 ? '#10b981' : ($attendanceRate >= 50 ? '#f59e0b' : '#ef4444') }};
        width: {{ min(100, max(0, $attendanceRate)) }}%;
    }
</style>

<div class="sd-prof-card">
    <div class="sd-prof-banner"></div>
    <div class="sd-prof-body">
        <div class="sd-prof-top">
            <div class="sd-prof-id">
                <div class="sd-prof-avatar-wrap">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $record->name }}">
                    @else
                        <span>{{ $initials ?: 'HM' }}</span>
                    @endif
                    <span class="sd-prof-status-dot" title="{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}"></span>
                </div>
                <div class="sd-prof-meta">
                    <h2 class="sd-prof-name">{{ $record->name }}</h2>
                    <p class="sd-prof-sub">
                        @if ($record->username)
                            <span style="font-family: ui-monospace, monospace; font-weight: 600;">{{ '@' . $record->username }}</span>
                            <span>·</span>
                        @endif
                        <span>{{ $record->position ?: 'Pengurus HIMADIRA' }}</span>
                        @if ($record->division)
                            <span>·</span>
                            <strong style="color: #005DA3;">{{ $record->division->name }}</strong>
                        @endif
                    </p>
                    <div class="sd-prof-badges">
                        @if ($record->nim)
                            <span class="sd-badge sd-badge-gray" style="font-family: ui-monospace, monospace;">NIM {{ $record->nim }}</span>
                        @endif
                        <span class="sd-badge {{ $record->is_active ? 'sd-badge-green' : 'sd-badge-red' }}">
                            {{ $record->is_active ? 'Pengurus Aktif' : 'Nonaktif' }}
                        </span>
                        @foreach ($roleNames as $roleName)
                            <span class="sd-badge {{ $roleName === 'super_admin' ? 'sd-badge-red' : 'sd-badge-blue' }}">
                                {{ $roleName }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="sd-prof-kpis">
            <div class="sd-kpi-box">
                <div class="sd-kpi-label">Keaktifan Rapat</div>
                <div class="sd-kpi-val">{{ $attendanceRate }}%</div>
                <div class="sd-kpi-bar"><div class="sd-kpi-bar-fill"></div></div>
            </div>
            <div class="sd-kpi-box">
                <div class="sd-kpi-label">Presensi Hadir</div>
                <div class="sd-kpi-val">{{ $attendedCount }} <span style="font-size: 12px; font-weight: 600; opacity: 0.65;">rapat</span></div>
            </div>
            <div class="sd-kpi-box">
                <div class="sd-kpi-label">Iuran Kas Lunas</div>
                <div class="sd-kpi-val">{{ $paidDues }} <span style="font-size: 12px; font-weight: 600; opacity: 0.65;">/ {{ $totalDues }} tagihan</span></div>
            </div>
            <div class="sd-kpi-box">
                <div class="sd-kpi-label">Akses Panel Admin</div>
                <div class="sd-kpi-val" style="font-size: 15px;">
                    {{ $record->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')) ? 'Diizinkan' : 'Portal Saja' }}
                </div>
            </div>
        </div>
    </div>
</div>
