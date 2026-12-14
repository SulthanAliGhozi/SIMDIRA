@php
    $primaryHex = \App\Models\OrganizationSetting::getValue('primary_color', '#005DA3') ?: '#005DA3';
    $accentHex = \App\Models\OrganizationSetting::getValue('accent_color', '#FACC15') ?: '#FACC15';
@endphp

<script>
    // Aktifkan tema terang resmi HIMADIRA (Putih + Biru + Biru Muda + Kuning) pada pemuatan pertama tema v2
    // User tetap bebas ganti ke mode Navy Gelap kapan saja lewat menu profil kanan atas.
    try {
        if (!localStorage.getItem('simdira_himadira_theme_v2')) {
            localStorage.setItem('theme', 'light');
            localStorage.setItem('simdira_himadira_theme_v2', '1');
            document.documentElement.classList.remove('dark');
        }
    } catch (e) {}
</script>

<style>
    :root {
        --himadira-primary: {{ $primaryHex }};
        --himadira-primary-dark: #00447A;
        --himadira-navy: #001D36;
        --himadira-sky: #E6F1FA;
        --himadira-sky-soft: #F4F7FA;
        --himadira-border: #DCE7F2;
        --himadira-yellow: {{ $accentHex }};
    }

    /* =====================================================================
       LIGHT MODE (DEFAULT): Putih Bersih + Biru HIMADIRA + Biru Muda + Kuning
       ===================================================================== */
    html:not(.dark) body.fi-body {
        background-color: var(--himadira-sky-soft) !important;
        color: #0F172A;
    }

    /* Garis Aksen Khas HIMADIRA (Biru -> Kuning Resonansi) di Puncak Topbar */
    .fi-topbar-ctn::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #001D36 0%, var(--himadira-primary) 65%, var(--himadira-yellow) 100%);
        z-index: 60;
        pointer-events: none;
    }

    html:not(.dark) .fi-topbar {
        background-color: #FFFFFF !important;
        border-bottom: 1px solid var(--himadira-border) !important;
        box-shadow: 0 1px 10px -4px rgba(0, 29, 54, 0.08) !important;
    }

    /* Sidebar Putih Bersih dengan Sentuhan Biru Muda & Aksen Kuning Resonansi */
    html:not(.dark) .fi-sidebar {
        background-color: #FFFFFF !important;
        border-right: 1px solid var(--himadira-border) !important;
    }

    html:not(.dark) .fi-sidebar-header {
        background-color: #FFFFFF !important;
        border-bottom: 1px solid var(--himadira-border) !important;
    }

    html:not(.dark) .fi-sidebar-group-label {
        color: var(--himadira-primary) !important;
        font-size: 0.7rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        opacity: 0.85;
    }

    html:not(.dark) .fi-sidebar-item-btn {
        border-radius: 0.625rem !important;
        transition: background-color 150ms ease, color 150ms ease;
    }

    html:not(.dark) .fi-sidebar-item-btn:hover {
        background-color: #EDF4FA !important;
    }

    html:not(.dark) .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: var(--himadira-primary) !important;
    }

    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background: linear-gradient(90deg, #E6F1FA 0%, #F0F7FF 100%) !important;
        box-shadow: inset 3.5px 0 0 0 var(--himadira-yellow) !important;
    }

    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label {
        color: var(--himadira-primary) !important;
        font-weight: 700 !important;
    }

    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon {
        color: var(--himadira-primary) !important;
    }

    /* Kartu Section, Widget, & Tabel Lebih Bersih dengan Border Biru Muda Halus */
    html:not(.dark) .fi-section,
    html:not(.dark) .fi-ta-ctn,
    html:not(.dark) .fi-wi-stats-overview-stat {
        background-color: #FFFFFF !important;
        border: 1px solid var(--himadira-border) !important;
        box-shadow: 0 4px 18px -12px rgba(0, 29, 54, 0.14) !important;
    }

    /* Garis Aksen Biru & Kuning pada Stat Cards Dashboard */
    html:not(.dark) .fi-wi-stats-overview-stat {
        position: relative;
        overflow: hidden;
        border-top: 3px solid var(--himadira-primary) !important;
    }

    html:not(.dark) .fi-wi-stats-overview-stat:nth-child(even) {
        border-top-color: var(--himadira-yellow) !important;
    }

    /* Header Tabel Bernuansa Biru Muda Lembut */
    html:not(.dark) .fi-ta-header-ctn {
        border-bottom: 1px solid var(--himadira-border) !important;
    }

    html:not(.dark) .fi-ta-table thead tr {
        background-color: #F0F6FC !important;
    }

    html:not(.dark) .fi-ta-header-cell-label {
        color: #001D36 !important;
        font-weight: 700 !important;
    }

    html:not(.dark) .fi-ta-row:hover {
        background-color: #F7FBFF !important;
    }

    /* Judul Halaman Lebih Tegas */
    html:not(.dark) .fi-header-heading {
        color: #001D36 !important;
        letter-spacing: -0.02em;
    }

    /* Halaman Login Admin (/admin/login) Bernuansa HIMADIRA */
    html:not(.dark) .fi-simple-layout {
        background: radial-gradient(circle at 18% 15%, #E6F1FA 0%, #F4F7FA 48%, #FFFFFF 100%) !important;
    }

    html:not(.dark) .fi-simple-main {
        border: 1px solid var(--himadira-border) !important;
        border-top: 4px solid var(--himadira-primary) !important;
        box-shadow: 0 20px 50px -24px rgba(0, 29, 54, 0.22) !important;
    }

    /* =====================================================================
       DARK MODE: Deep HIMADIRA Midnight Navy (Bukan Hitam Polos!)
       ===================================================================== */
    .dark body.fi-body {
        background-color: #001529 !important;
    }

    .dark .fi-topbar {
        background-color: #061D33 !important;
        border-bottom: 1px solid rgba(56, 189, 248, 0.16) !important;
    }

    .dark .fi-sidebar {
        background-color: #051A2E !important;
        border-right: 1px solid rgba(56, 189, 248, 0.14) !important;
    }

    .dark .fi-sidebar-header {
        background-color: #051A2E !important;
        border-bottom: 1px solid rgba(56, 189, 248, 0.14) !important;
    }

    .dark .fi-sidebar-group-label {
        color: #7DD3FC !important;
        font-size: 0.7rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
    }

    .dark .fi-sidebar-item-btn:hover {
        background-color: rgba(56, 189, 248, 0.1) !important;
    }

    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background: linear-gradient(90deg, rgba(0, 93, 163, 0.42) 0%, rgba(14, 165, 233, 0.15) 100%) !important;
        box-shadow: inset 3.5px 0 0 0 var(--himadira-yellow) !important;
    }

    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon {
        color: #FFFFFF !important;
        font-weight: 700 !important;
    }

    .dark .fi-section,
    .dark .fi-ta-ctn,
    .dark .fi-wi-stats-overview-stat,
    .dark .fi-simple-main {
        background-color: #071F36 !important;
        border: 1px solid rgba(56, 189, 248, 0.16) !important;
    }

    .dark .fi-wi-stats-overview-stat {
        border-top: 3px solid #38BDF8 !important;
    }

    .dark .fi-wi-stats-overview-stat:nth-child(even) {
        border-top-color: var(--himadira-yellow) !important;
    }

    .dark .fi-ta-table thead tr {
        background-color: #0B2742 !important;
    }

    .dark .fi-ta-row:hover {
        background-color: rgba(56, 189, 248, 0.06) !important;
    }

    .dark .fi-simple-layout {
        background: radial-gradient(circle at 20% 20%, #072A4D 0%, #001529 70%) !important;
    }
</style>
