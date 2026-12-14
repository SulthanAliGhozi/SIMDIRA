<x-filament-panels::page>
    <style>
        .sd-kpi-bar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; }
        .sd-kpi-card { border:1px solid #DCE7F2; border-radius:14px; background:#fff; overflow:hidden; }
        .dark .sd-kpi-card { border-color:rgba(56,189,248,0.16); background:#071F36; }
        .sd-kpi-tbl { width:100%; border-collapse:collapse; font-size:13px; }
        .sd-kpi-tbl th {
            text-align:left; padding:10px 12px; font-size:11px; text-transform:uppercase;
            letter-spacing:0.04em; background:#F0F6FC; color:#001D36; border-bottom:1px solid #DCE7F2;
        }
        .dark .sd-kpi-tbl th { background:#0B2742; color:#E2E8F0; border-bottom-color:rgba(56,189,248,0.16); }
        .sd-kpi-tbl td { padding:10px 12px; border-bottom:1px solid #EEF2F6; vertical-align:middle; }
        .dark .sd-kpi-tbl td { border-bottom-color:rgba(255,255,255,0.06); }
        .sd-grade-a { background:#DCFCE7; color:#166534; padding:3px 9px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .sd-grade-b { background:#E0F2FE; color:#0369A1; padding:3px 9px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .sd-grade-c { background:#FEF3C7; color:#92400E; padding:3px 9px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
        .sd-grade-d { background:#FEE2E2; color:#991B1B; padding:3px 9px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
    </style>

    @php
        $rows = $this->rows;
        $avgScore = count($rows) > 0 ? round(collect($rows)->avg('score'), 1) : 0;
        $countA = collect($rows)->filter(fn ($r) => $r['score'] >= 85)->count();
    @endphp

    <div class="sd-kpi-bar">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <label style="font-size:12.5px;font-weight:700;">Periode Kabinet:</label>
            <select wire:model.live="selectedCabinetId"
                    style="padding:7px 12px;border-radius:8px;border:1px solid #CBD5E1;font-size:13px;background:transparent;">
                @foreach ($this->cabinets as $cab)
                    <option value="{{ $cab->id }}">{{ $cab->name }} {{ $cab->is_active ? '(Aktif)' : '' }}</option>
                @endforeach
            </select>
            <span style="padding:5px 11px;border-radius:9999px;background:#E6F1FA;color:#005DA3;font-size:12px;font-weight:700;">
                Rata-rata KPI: {{ $avgScore }} / 100 · Predikat A: {{ $countA }} Pengurus
            </span>
        </div>

        <div style="display:flex;gap:8px;">
            <x-filament::button tag="a"
                href="{{ route('pdf.pengurus-kpi', ['cabinet_id' => $selectedCabinetId]) }}"
                target="_blank"
                icon="heroicon-o-printer"
                size="sm"
                color="primary">
                Cetak Rapor KPI PDF
            </x-filament::button>
            <x-filament::button tag="a"
                href="{{ route('excel.pengurus-kpi', ['cabinet_id' => $selectedCabinetId]) }}"
                target="_blank"
                icon="heroicon-o-table-cells"
                size="sm"
                color="success">
                Export Excel (.xlsx)
            </x-filament::button>
        </div>
    </div>

    <div class="sd-kpi-card">
        <div style="overflow-x:auto;">
            <table class="sd-kpi-tbl">
                <thead>
                    <tr>
                        <th style="width:50px;">Rank</th>
                        <th>Pengurus</th>
                        <th>Biro / Departemen</th>
                        <th>Kehadiran Rapat (50%)</th>
                        <th>Ketepatan Kas (35%)</th>
                        <th>Skor KPI</th>
                        <th>Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $idx => $r)
                        @php
                            $gClass = $r['score'] >= 85 ? 'sd-grade-a' : ($r['score'] >= 70 ? 'sd-grade-b' : ($r['score'] >= 50 ? 'sd-grade-c' : 'sd-grade-d'));
                        @endphp
                        <tr>
                            <td style="font-weight:800;color:#005DA3;">#{{ $idx + 1 }}</td>
                            <td>
                                <a href="{{ url('/admin/users/' . $r['id']) }}" style="font-weight:700;text-decoration:none;color:inherit;">
                                    {{ $r['name'] }}
                                </a>
                                <br>
                                <span style="font-size:11px;color:#64748B;">{{ $r['position'] }} · {{ $r['nim'] }}</span>
                            </td>
                            <td><span style="font-size:12px;font-weight:600;">{{ $r['division_code'] }}</span></td>
                            <td>{{ $r['att_pct'] }}% <span style="font-size:11px;color:#64748B;">({{ $r['attended'] }}/{{ $r['total_meetings'] }})</span></td>
                            <td>{{ $r['kas_pct'] }}% <span style="font-size:11px;color:#64748B;">({{ $r['dues_paid'] }}/{{ $r['dues_total'] }})</span></td>
                            <td style="font-weight:800;font-size:14px;">{{ $r['score'] }}</td>
                            <td><span class="{{ $gClass }}">{{ $r['grade'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
