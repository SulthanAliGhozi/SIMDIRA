<x-filament-widgets::widget>
    <style>
        .sd-hero-banner {
            position: relative;
            overflow: hidden;
            border-radius: 14px;
            background: linear-gradient(122deg, #001D36 0%, #00447A 58%, #005DA3 100%);
            padding: 20px 24px;
            color: #FFFFFF;
            box-shadow: 0 14px 34px -18px rgba(0, 29, 54, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .sd-hero-banner::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #38BDF8 0%, #FACC15 100%);
        }
        .sd-hero-banner::after {
            content: "";
            position: absolute;
            top: -50px;
            right: -40px;
            width: 240px;
            height: 240px;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(250, 204, 21, 0.22) 0%, transparent 68%);
            pointer-events: none;
        }
        .sd-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }
        .sd-hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .sd-hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 150ms ease, transform 120ms ease, border-color 150ms ease;
            white-space: nowrap;
        }
        .sd-hero-btn:active { transform: scale(0.98); }
        .sd-hero-btn-yellow {
            background: #FACC15;
            color: #001D36;
            border: 1px solid #FACC15;
        }
        .sd-hero-btn-yellow:hover { background: #FDE047; }
        .sd-hero-btn-glass {
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
        .sd-hero-btn-glass:hover {
            background: rgba(255, 255, 255, 0.22);
            border-color: rgba(255, 255, 255, 0.36);
        }
        .sd-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.13);
            color: #F8FAFC;
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        .sd-dot-green { width: 7px; height: 7px; border-radius: 9999px; background: #4ADE80; display: inline-block; }
        .sd-dot-sky { width: 7px; height: 7px; border-radius: 9999px; background: #38BDF8; display: inline-block; }
        .sd-dot-yellow { width: 7px; height: 7px; border-radius: 9999px; background: #FACC15; display: inline-block; }
    </style>

    <div class="sd-hero-banner">
        <div class="sd-hero-inner">
            <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
                @if (! empty($avatarUrl))
                    <img src="{{ $avatarUrl }}"
                         alt="{{ $userName }}"
                         width="56"
                         height="56"
                         style="width: 56px; height: 56px; border-radius: 14px; object-fit: cover; object-position: top; border: 2px solid rgba(250, 204, 21, 0.75); flex-shrink: 0; background: #001529;">
                @else
                    <div style="width: 56px; height: 56px; border-radius: 14px; background: rgba(250, 204, 21, 0.2); border: 2px solid rgba(250, 204, 21, 0.75); color: #FACC15; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; flex-shrink: 0;">
                        {{ strtoupper(substr($userName, 0, 1)) }}
                    </div>
                @endif
                <div style="min-width: 0;">
                    <p style="margin: 0; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #FACC15;">
                        {{ $divisionName }} · {{ $position }}
                    </p>
                    <h2 style="margin: 3px 0 0; font-size: 18px; font-weight: 800; line-height: 1.25; color: #FFFFFF; letter-spacing: -0.01em;">
                        Selamat datang, {{ $userName }}
                    </h2>
                    <div style="margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px;">
                        <span class="sd-status-pill">
                            <span class="sd-dot-green"></span>
                            API :8001 Online
                        </span>
                        <span class="sd-status-pill">
                            <span class="sd-dot-sky"></span>
                            Gemini AI {{ $geminiReady ? 'Aktif' : 'Mode Lokal' }}
                        </span>
                        <span class="sd-status-pill">
                            <span class="sd-dot-yellow"></span>
                            Midtrans {{ $midtransReady ? 'Sandbox Aktif' : 'Belum Diatur' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="sd-hero-actions">
                <a href="{{ url('/admin/master-calendar-page') }}" class="sd-hero-btn sd-hero-btn-yellow">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    Master Kalender
                </a>
                <a href="{{ route('pdf.aspiration-report') }}" target="_blank" class="sd-hero-btn sd-hero-btn-glass">
                    Rekap Lapor Dira PDF
                </a>
                <a href="{{ route('pdf.financial-report') }}" target="_blank" class="sd-hero-btn sd-hero-btn-glass">
                    Laporan Kas PDF
                </a>
                <a href="{{ url('/admin/profile') }}" class="sd-hero-btn sd-hero-btn-glass">
                    Edit Profil
                </a>
                <a href="{{ url('/') }}" target="_blank" class="sd-hero-btn sd-hero-btn-glass">
                    Portal Publik
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
