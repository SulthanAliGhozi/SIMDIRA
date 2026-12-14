<x-filament-panels::page>
    <style>
        .sd-live-dot {
            width: 9px; height: 9px; border-radius: 9999px; background: #22C55E; display: inline-block;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25);
        }
        .sd-pem-grid4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .sd-pem-grid12 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 18px; margin-top: 18px; }
        .sd-pem-col7 { grid-column: span 7 / span 7; }
        .sd-pem-col5 { grid-column: span 5 / span 5; }
        @media (max-width: 1024px) {
            .sd-pem-grid4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sd-pem-col7, .sd-pem-col5 { grid-column: span 12 / span 12; }
        }
        .sd-pem-card {
            border: 1px solid #DCE7F2; border-radius: 14px; background: #FFFFFF; padding: 18px 20px;
        }
        .dark .sd-pem-card { border-color: rgba(56, 189, 248, 0.16); background: #071F36; }
        .sd-pem-kpi-top { border-top: 3px solid #005DA3; }
        .sd-pem-kpi-yellow { border-top: 3px solid #FACC15; }
        .sd-pem-bar-track { height: 14px; border-radius: 9999px; background: #E2E8F0; overflow: hidden; }
        .dark .sd-pem-bar-track { background: rgba(255, 255, 255, 0.1); }
        .sd-pem-bar-fill {
            height: 100%; border-radius: 9999px;
            background: linear-gradient(90deg, #001D36 0%, #005DA3 65%, #38BDF8 100%);
            transition: width 500ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .sd-pem-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .sd-pem-tbl th {
            text-align: left; padding: 9px 12px; font-size: 11px; text-transform: uppercase;
            background: #F0F6FC; color: #001D36; border-bottom: 1px solid #DCE7F2;
        }
        .dark .sd-pem-tbl th { background: #0B2742; color: #E2E8F0; border-bottom-color: rgba(56,189,248,0.16); }
        .sd-pem-tbl td { padding: 9px 12px; border-bottom: 1px solid #EEF2F6; }
        .dark .sd-pem-tbl td { border-bottom-color: rgba(255,255,255,0.06); }
    </style>

    {{-- Auto-polling real-time setiap 3 detik! --}}
    <div wire:poll.3s>
        @php
            $election = $this->election;
            $stats = $this->stats;
        @endphp

        {{-- Control Toolbar --}}
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                <span style="display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:9999px;background:#ECFDF5;border:1px solid #86EFAC;color:#166534;font-size:11.5px;font-weight:800;">
                    <span class="sd-live-dot"></span>
                    LIVE QUICK COUNT · Update {{ now()->format('H:i:s') }} WIB
                </span>

                <select wire:model.live="selectedElectionId"
                        style="padding:7px 12px;border-radius:8px;border:1px solid #CBD5E1;font-size:13px;background:transparent;">
                    @foreach ($this->elections as $el)
                        <option value="{{ $el->id }}">{{ $el->title }} {{ $el->is_active ? '(Aktif)' : '(Nonaktif)' }}</option>
                    @endforeach
                </select>
            </div>

            @if ($election)
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <x-filament::button wire:click="toggleVotingOpen" size="sm" :color="$election->is_active ? 'danger' : 'success'" icon="heroicon-o-power">
                        {{ $election->is_active ? 'Tutup Voting' : 'Buka Voting' }}
                    </x-filament::button>
                    <x-filament::button wire:click="toggleLiveResults" size="sm" color="gray" icon="heroicon-o-eye">
                        {{ $election->show_live_results ? 'Sembunyikan Quick Count Publik' : 'Tampilkan Quick Count Publik' }}
                    </x-filament::button>
                    <x-filament::button tag="a" href="{{ route('pdf.pemira-report', $election->id) }}" target="_blank" size="sm" color="primary" icon="heroicon-o-printer">
                        Berita Acara PDF
                    </x-filament::button>
                    <x-filament::button tag="a" href="{{ route('excel.pemira-dpt', $election->id) }}" target="_blank" size="sm" color="success" icon="heroicon-o-table-cells">
                        DPT Hadir Excel
                    </x-filament::button>
                </div>
            @endif
        </div>

        @if (! $election)
            <div class="sd-pem-card" style="text-align:center;padding:36px;">
                <p style="font-size:14px;color:#64748B;">Belum ada Pemira yang dibuat. Silakan buat di menu <strong>Pemira E-Voting</strong>.</p>
            </div>
        @else
            {{-- 4 KPI Real-Time Cards --}}
            <div class="sd-pem-grid4">
                <div class="sd-pem-card sd-pem-kpi-top">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;">Total Suara Masuk</div>
                    <div style="margin-top:6px;font-size:26px;font-weight:800;color:#005DA3;">{{ $stats['total_votes'] }}</div>
                    <div style="margin-top:3px;font-size:11.5px;color:#64748B;">Suara sah terverifikasi</div>
                </div>

                <div class="sd-pem-card sd-pem-kpi-yellow">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;">Partisipasi Pemilih</div>
                    <div style="margin-top:6px;font-size:26px;font-weight:800;">{{ $stats['turnout_pct'] }}%</div>
                    <div class="sd-pem-bar-track" style="height:6px;margin-top:6px;">
                        <div class="sd-pem-bar-fill" style="width:{{ min(100, $stats['turnout_pct']) }}%;"></div>
                    </div>
                </div>

                <div class="sd-pem-card sd-pem-kpi-top">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;">Total DPT / Belum Memilih</div>
                    <div style="margin-top:6px;font-size:22px;font-weight:800;">
                        {{ $stats['total_dpt'] }} <span style="font-size:13px;font-weight:600;color:#64748B;">({{ $stats['remaining_dpt'] }} belum)</span>
                    </div>
                    <div style="margin-top:3px;font-size:11.5px;color:#64748B;">Scope: {{ $election->voter_scope === 'pengurus_only' ? 'Pengurus Aktif' : 'Semua Akun Aktif' }}</div>
                </div>

                <div class="sd-pem-card sd-pem-kpi-yellow">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;">Unggul Sementara</div>
                    @if ($stats['leader'])
                        <div style="margin-top:6px;font-size:17px;font-weight:800;color:#15803D;">
                            Paslon 0{{ $stats['leader']['number'] }} · {{ $stats['leader']['pct'] }}%
                        </div>
                        <div style="margin-top:3px;font-size:11.5px;color:#64748B;">
                            {{ $stats['leader']['chair_name'] }} (unggul +{{ $stats['lead_margin'] }} suara)
                        </div>
                    @else
                        <div style="margin-top:6px;font-size:16px;font-weight:700;color:#64748B;">Belum ada suara</div>
                    @endif
                </div>
            </div>

            {{-- Perolehan Suara per Paslon + Sebaran Unit --}}
            <div class="sd-pem-grid12">
                <div class="sd-pem-col7 sd-pem-card">
                    <h3 style="margin:0 0 14px;font-size:15px;font-weight:800;">Perolehan Suara Real-Time per Pasangan Calon</h3>
                    <div style="display:flex;flex-direction:column;gap:16px;">
                        @foreach ($stats['candidates'] as $c)
                            <div style="border:1px solid #E2E8F0;border-radius:12px;padding:14px;" class="dark:border-white/10">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        @if (! empty($c['photo']))
                                            <img src="/storage/{{ ltrim($c['photo'], '/') }}" alt="Paslon"
                                                 style="width:48px;height:48px;border-radius:10px;object-fit:cover;object-position:top;border:2px solid #005DA3;">
                                        @else
                                            <div style="width:48px;height:48px;border-radius:10px;background:#001D36;color:#FACC15;display:flex;align-items:center;justify-content:center;font-weight:800;">
                                                0{{ $c['number'] }}
                                            </div>
                                        @endif
                                        <div>
                                            <span style="display:inline-block;padding:1px 8px;border-radius:9999px;background:#FACC15;color:#001D36;font-size:10.5px;font-weight:800;">
                                                PASLON 0{{ $c['number'] }}
                                            </span>
                                            <div style="margin-top:2px;font-size:14.5px;font-weight:800;">
                                                {{ $c['chair_name'] }} &amp; {{ $c['vice_name'] }}
                                            </div>
                                            @if ($c['tagline'])
                                                <div style="font-size:11.5px;color:#64748B;">{{ $c['tagline'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div style="text-align:right;flex-shrink:0;">
                                        <div style="font-size:22px;font-weight:800;color:#005DA3;">{{ $c['pct'] }}%</div>
                                        <div style="font-size:12px;font-weight:700;color:#64748B;">{{ $c['votes'] }} suara</div>
                                    </div>
                                </div>
                                <div class="sd-pem-bar-track" style="margin-top:12px;">
                                    <div class="sd-pem-bar-fill" style="width:{{ min(100, $c['pct']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="sd-pem-col5 sd-pem-card">
                    <h3 style="margin:0 0 14px;font-size:15px;font-weight:800;">Sebaran Partisipasi Pemilih</h3>
                    @if (! empty($stats['unit_breakdown']))
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            @foreach ($stats['unit_breakdown'] as $ub)
                                @php $ubPct = $stats['total_votes'] > 0 ? round(($ub['count'] / $stats['total_votes']) * 100, 1) : 0; @endphp
                                <div>
                                    <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;margin-bottom:4px;">
                                        <span>{{ $ub['label'] }}</span>
                                        <span style="color:#005DA3;">{{ $ub['count'] }} pemilih ({{ $ubPct }}%)</span>
                                    </div>
                                    <div class="sd-pem-bar-track" style="height:8px;">
                                        <div class="sd-pem-bar-fill" style="width:{{ $ubPct }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p style="font-size:13px;color:#64748B;">Belum ada data partisipasi pemilih.</p>
                    @endif

                    <div style="margin-top:18px;padding:12px;border-radius:10px;background:#F0F6FC;border:1px solid #DCE7F2;font-size:11.5px;color:#001D36;">
                        <strong>Jaminan Asas Rahasia (LUBER JURDIL):</strong> Dashboard ini hanya menampilkan agregat suara per paslon dan daftar kehadiran DPT. Pilihan individu pemilih tidak pernah ditampilkan di log kehadiran.
                    </div>
                </div>
            </div>

            {{-- Log Kehadiran Pemilih Real-Time (Tanpa Pilihan Paslon) --}}
            <div class="sd-pem-card" style="margin-top:18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <div>
                        <h3 style="margin:0;font-size:15px;font-weight:800;">Log Kehadiran Pemilih Terbaru (DPT Hadir)</h3>
                        <p style="margin:2px 0 0;font-size:12px;color:#64748B;">Hanya menampilkan identitas pemilih &amp; kode struk bukti partisipasi (pilihan paslon dirahasiakan).</p>
                    </div>
                    <a href="{{ url('/pemira') }}" target="_blank" style="font-size:12px;font-weight:700;color:#005DA3;text-decoration:underline;">
                        Buka Halaman Voting Publik (/pemira) &rarr;
                    </a>
                </div>

                <div style="overflow-x:auto;">
                    <table class="sd-pem-tbl">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Bukti Partisipasi</th>
                                <th>Nama Pemilih</th>
                                <th>NIM</th>
                                <th>Status / Unit</th>
                                <th>Waktu Coblos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stats['recent_voters'] as $i => $v)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td style="font-family:ui-monospace,monospace;font-weight:700;color:#005DA3;">{{ $v->receipt_code ?: ('VOTE-' . $v->id) }}</td>
                                    <td><strong>{{ $v->voter_name }}</strong></td>
                                    <td style="font-family:ui-monospace,monospace;">{{ $v->voter_nim }}</td>
                                    <td>{{ $v->voter_unit ?: 'Mahasiswa D3 RPLA' }}</td>
                                    <td>{{ $v->voted_at?->translatedFormat('d M Y, H:i:s') }} WIB</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="text-align:center;padding:20px;color:#64748B;">Belum ada pemilih yang memberikan suara.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
