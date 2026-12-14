@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $attendances = $record->meetingAttendances()->with('meeting')->latest('checked_in_at')->limit(20)->get();
@endphp

<style>
    .sd-mini-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .sd-mini-table th {
        text-align: left;
        padding: 9px 12px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
    }
    .dark .sd-mini-table th { color: #a1a1aa; border-bottom-color: rgba(255,255,255,0.1); }
    .sd-mini-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }
    .dark .sd-mini-table td { border-bottom-color: rgba(255,255,255,0.06); color: #e4e4e7; }
    .sd-pill-ok { display:inline-block; padding:2px 8px; border-radius:9999px; font-size:11px; font-weight:700; background:#dcfce7; color:#15803d; }
    .dark .sd-pill-ok { background:rgba(16,185,129,0.2); color:#6ee7b7; }
    .sd-pill-warn { display:inline-block; padding:2px 8px; border-radius:9999px; font-size:11px; font-weight:700; background:#fef3c7; color:#b45309; }
    .dark .sd-pill-warn { background:rgba(245,158,11,0.2); color:#fcd34d; }
    .sd-pill-no { display:inline-block; padding:2px 8px; border-radius:9999px; font-size:11px; font-weight:700; background:#fee2e2; color:#b91c1c; }
    .dark .sd-pill-no { background:rgba(239,68,68,0.2); color:#fca5a5; }
</style>

@if ($attendances->isNotEmpty())
    <div style="overflow-x: auto;">
        <table class="sd-mini-table">
            <thead>
                <tr>
                    <th>Agenda Rapat</th>
                    <th>Status</th>
                    <th>Waktu Presensi</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attendances as $att)
                    @php
                        $st = strtolower((string) $att->status);
                        $cls = $st === 'hadir' ? 'sd-pill-ok' : ($st === 'izin' ? 'sd-pill-warn' : 'sd-pill-no');
                    @endphp
                    <tr>
                        <td><strong>{{ $att->meeting?->title ?? 'Rapat Internal' }}</strong></td>
                        <td><span class="{{ $cls }}">{{ strtoupper($att->status ?: 'HADIR') }}</span></td>
                        <td>{{ $att->checked_in_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</td>
                        <td style="opacity: 0.8;">{{ $att->notes ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p style="font-size: 13px; color: #64748b; padding: 8px 0;">Belum ada riwayat presensi rapat tercatat untuk akun ini.</p>
@endif
