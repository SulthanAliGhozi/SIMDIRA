@php
    $path = trim(request()->path(), '/');
    $segments = array_values(array_filter(explode('/', $path)));
    $section = $segments[1] ?? null;
    $sub = $segments[2] ?? null;
    $subAction = $segments[3] ?? null;

    $map = [
        'cabinets' => ['Manajemen Organisasi', 'Periode Kabinet'],
        'divisions' => ['Manajemen Organisasi', 'Biro & Departemen'],
        'users' => ['Manajemen Organisasi', 'Aparatur & Pengurus'],
        'master-calendar-page' => ['Kalender & Proker', 'Sinkronisasi Proker (MO)'],
        'schedule-tags' => ['Kalender & Proker', 'Tag & Prioritas Jadwal'],
        'events' => ['Kalender & Proker', 'Program Kerja & Event'],
        'qr-check-in-page' => ['Kalender & Proker', 'Scan QR Check-In'],
        'meetings' => ['Rapat & Evaluasi', 'Rapat, Presensi & Notulensi'],
        'pengurus-kpi-page' => ['Rapat & Evaluasi', 'Rapor KPI Pengurus (MO)'],
        'transactions' => ['Keuangan & Kas', 'Buku Besar Arus Kas'],
        'cash-dues' => ['Keuangan & Kas', 'Monitoring Iuran Kas'],
        'inventories' => ['Inventaris & Kesekretariatan', 'Data Inventaris'],
        'inventory-loans' => ['Inventaris & Kesekretariatan', 'Pinjam Inventaris (Ekraf)'],
        'letters' => ['Inventaris & Kesekretariatan', 'E-Persuratan'],
        'archives' => ['Inventaris & Kesekretariatan', 'Digitalisasi Arsip (Adkeu)'],
        'merchandise-products' => ['Inventaris & Kesekretariatan', 'Katalog Dira Store'],
        'merchandise-orders' => ['Inventaris & Kesekretariatan', 'Pesanan Dira Store'],
        'oprec-batches' => ['Rekrutmen & Aspirasi', 'Gelombang Oprec'],
        'oprec-applications' => ['Rekrutmen & Aspirasi', 'Seleksi Pelamar Oprec'],
        'aspirations' => ['Rekrutmen & Aspirasi', 'Lapor Dira (Aspirasi)'],
        'elections' => ['Rekrutmen & Aspirasi', 'Pengaturan Pemira'],
        'pemira-dashboard-page' => ['Rekrutmen & Aspirasi', 'Dashboard Live Pemira'],
        'hero-slides' => ['Konten & Keamanan', 'Hero Carousel Beranda'],
        'galleries' => ['Konten & Keamanan', 'Galeri Dokumentasi'],
        'posts' => ['Konten & Keamanan', 'Berita & Dokumentasi'],
        'organization-setting-page' => ['Konten & Keamanan', 'Pengaturan Himpunan'],
        'activity-logs' => ['Konten & Keamanan', 'Audit Log Sistem'],
        'shield' => ['Filament Shield', 'Peran & Hak Akses'],
        'profile' => [null, 'Profil Saya'],
    ];

    $groupLabel = null;
    $pageLabel = null;
    $pageUrl = null;
    $detailLabel = null;

    if ($section && isset($map[$section])) {
        [$groupLabel, $pageLabel] = $map[$section];
        $pageUrl = url('/admin/' . $section);
        if ($sub === 'create') {
            $detailLabel = 'Tambah Baru';
        } elseif ($subAction === 'edit' || $sub === 'edit') {
            $detailLabel = 'Ubah Data';
        } elseif ($sub === 'roles') {
            $pageLabel = 'Peran & Hak Akses';
            $pageUrl = url('/admin/shield/roles');
            if ($subAction === 'create') {
                $detailLabel = 'Tambah Peran';
            } elseif (isset($segments[4]) && $segments[4] === 'edit') {
                $detailLabel = 'Ubah Peran';
            }
        }
    } elseif ($section) {
        $pageLabel = \Illuminate\Support\Str::headline($section);
    }
@endphp

<style>
    /* Sembunyikan wrapper + tombol panah collapse default Filament agar logo mepet kiri & pakai tombol panel-left + Ctrl+B */
    .fi-topbar-collapse-sidebar-btn-ctn,
    .fi-topbar-open-collapse-sidebar-btn,
    .fi-topbar-close-collapse-sidebar-btn {
        display: none !important;
    }

    @media (min-width: 1024px) {
        /* Sembunyikan hamburger/X mobile di desktop agar hanya ada 1 tombol panel-left collapsible */
        .fi-topbar-open-sidebar-btn,
        .fi-topbar-close-sidebar-btn {
            display: none !important;
        }
        .fi-topbar {
            padding-inline-start: 16px !important;
        }
        .fi-topbar-start {
            gap: 0 !important;
            padding-inline-start: 0 !important;
            margin-inline-start: 0 !important;
        }
    }

    .simdira-tb-wrap {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin-left: 18px;
        min-width: 0;
    }

    .simdira-tb-btn {
        display: none;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border-radius: 8px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: transparent;
        color: #475569;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .simdira-tb-btn:hover {
        background-color: rgba(0, 93, 163, 0.08);
        border-color: rgba(0, 93, 163, 0.45);
        color: #005DA3;
    }

    .dark .simdira-tb-btn {
        border-color: rgba(255, 255, 255, 0.14);
        background: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
    }

    .dark .simdira-tb-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(255, 255, 255, 0.28);
        color: #ffffff;
    }

    .simdira-tb-sep {
        display: none;
        width: 1px;
        height: 18px;
        background: rgba(148, 163, 184, 0.35);
        flex-shrink: 0;
    }

    .dark .simdira-tb-sep {
        background: rgba(255, 255, 255, 0.14);
    }

    .simdira-tb-bc {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        line-height: 1.2;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark .simdira-tb-bc {
        color: #94a3b8;
    }

    .simdira-tb-bc a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: inherit;
        text-decoration: none;
        font-weight: 500;
        transition: color 150ms ease;
    }

    .simdira-tb-bc a:hover {
        color: #005DA3;
    }

    .dark .simdira-tb-bc a:hover {
        color: #ffffff;
    }

    .simdira-tb-bc-cur {
        font-weight: 700;
        color: #0f172a;
    }

    .dark .simdira-tb-bc-cur {
        color: #f8fafc;
    }

    .simdira-tb-bc-group {
        display: none;
        color: #94a3b8;
    }

    .dark .simdira-tb-bc-group {
        color: #64748b;
    }

    .simdira-tb-chev {
        width: 13px;
        height: 13px;
        flex-shrink: 0;
        opacity: 0.55;
    }

    @media (min-width: 640px) {
        .simdira-tb-bc {
            display: inline-flex;
        }
    }

    @media (min-width: 1024px) {
        .simdira-tb-btn,
        .simdira-tb-sep {
            display: inline-flex;
        }
    }

    @media (min-width: 1280px) {
        .simdira-tb-bc-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    }
</style>

<div x-data
     x-on:keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'b') { $event.preventDefault(); $store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open(); }"
     class="simdira-tb-wrap">

    {{-- Tombol Toggle Sidebar gaya panel-left + shortcut Ctrl+B --}}
    <button type="button"
            x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
            title="Buka / Tutup Sidebar (Ctrl+B)"
            aria-label="Buka atau tutup sidebar"
            class="simdira-tb-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect width="18" height="18" x="3" y="3" rx="2" />
            <path d="M9 3v18" />
        </svg>
    </button>

    <span class="simdira-tb-sep" aria-hidden="true"></span>

    {{-- Breadcrumb Semantik di Topbar --}}
    <nav aria-label="Breadcrumb" class="simdira-tb-bc">
        <a href="{{ url('/admin') }}" class="{{ ! $section ? 'simdira-tb-bc-cur' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1V9.5z" />
            </svg>
            <span>Dashboard</span>
        </a>

        @if ($groupLabel)
            <span class="simdira-tb-bc-group">
                <svg class="simdira-tb-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
                </svg>
                <span>{{ $groupLabel }}</span>
            </span>
        @endif

        @if ($pageLabel)
            <svg class="simdira-tb-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
            </svg>
            @if ($detailLabel && $pageUrl)
                <a href="{{ $pageUrl }}">{{ $pageLabel }}</a>
                <svg class="simdira-tb-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" />
                </svg>
                <span class="simdira-tb-bc-cur">{{ $detailLabel }}</span>
            @else
                <span class="simdira-tb-bc-cur">{{ $pageLabel }}</span>
            @endif
        @endif
    </nav>
</div>
