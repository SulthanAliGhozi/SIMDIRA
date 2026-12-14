@php
    $orgMap = \App\Models\OrganizationSetting::allMap();
    $activeCab = \App\Models\Cabinet::active();
    $apiCabName = is_array($cabinet ?? null) ? ($cabinet['name'] ?? null) : null;
    $apiCabLogo = is_array($cabinet ?? null) ? ($cabinet['logo_path'] ?? null) : null;
    $apiSettings = is_array($settings ?? null) ? $settings : [];

    $extractShortCab = static function (?string $name): ?string {
        if (blank($name)) {
            return null;
        }
        foreach (['·', '—'] as $sep) {
            if (str_contains($name, $sep)) {
                $parts = array_map('trim', explode($sep, $name));
                return end($parts) ?: $name;
            }
        }
        return trim($name);
    };

    $orgAppName = $orgMap['app_name'] ?? 'SIMDIRA';
    $orgShortName = $apiSettings['org_name'] ?? ($orgMap['org_name'] ?? 'HIMADIRA');
    $orgFullName = $apiSettings['org_full_name'] ?? ($orgMap['org_full_name'] ?? 'Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi');
    $orgInstitution = $orgMap['institution_name'] ?? 'Universitas Telkom · Fakultas Ilmu Terapan';
    $orgCabinetName = $extractShortCab($apiCabName) ?: ($activeCab?->short_name ?: ($orgMap['cabinet_name'] ?? 'Kabinet Aktif'));
    $orgLogoHimadira = \App\Models\OrganizationSetting::mediaUrl('logo_himadira', 'himadira/logos/logo-himadira.png');
    $cabLogoRaw = $apiCabLogo ?: ($activeCab?->logo_path ?: ($orgMap['logo_cabinet'] ?? 'himadira/logos/logo-resonansi.png'));
    $orgLogoCabinet = (str_starts_with((string) $cabLogoRaw, 'http') || str_starts_with((string) $cabLogoRaw, '/'))
        ? $cabLogoRaw
        : '/storage/' . ltrim((string) $cabLogoRaw, '/');
    $orgLogoUniversity = \App\Models\OrganizationSetting::mediaUrl('logo_university', 'himadira/logos/logo-telu.png');
    $orgLogoProgram = \App\Models\OrganizationSetting::mediaUrl('logo_program', 'himadira/logos/logo-rpla.png');
    $orgEmail = $apiSettings['email'] ?? ($orgMap['email'] ?? 'himadiraofficial@gmail.com');
    $orgInstagram = $apiSettings['instagram'] ?? ($orgMap['instagram'] ?? '@himadiraofficial');
    $orgYoutube = $apiSettings['youtube'] ?? ($orgMap['youtube'] ?? 'HIMADIRA Telkom University');
    $orgTiktok = $apiSettings['tiktok'] ?? ($orgMap['tiktok'] ?? '@himadiratelu');
    $orgLinkedin = $orgMap['linkedin'] ?? null;
    $orgCopyright = $orgMap['footer_copyright'] ?? ($orgShortName . ' Telkom University · ' . $orgCabinetName);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $orgAppName . ' · ' . $orgShortName . ' ' . $orgCabinetName)</title>
    <meta name="description" content="@yield('meta_description', 'Sistem Informasi Manajemen ' . $orgShortName . ' — ' . $orgFullName . ', ' . $orgInstitution)">
    <link rel="icon" type="image/png" href="{{ $orgLogoHimadira }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('js-soa');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased flex flex-col">
    {{-- Top Scroll Progress Bar (2.5px, #005DA3 -> #FACC15) + SPA Navigation Progress --}}
    <div id="scroll-progress-bar" class="scroll-progress-bar" aria-hidden="true"></div>
    <div id="spa-loading-bar"
         aria-hidden="true"
         class="pointer-events-none fixed top-0 left-0 z-[70] h-[3px] w-0 bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15] opacity-0 transition-all duration-200"></div>

    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#005DA3] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten utama
    </a>

    @php
        $portalUser = session('portal_user');
        $firstName = '';
        if (! empty($portalUser['name'])) {
            $firstName = explode(' ', trim((string) $portalUser['name']))[0];
        }
        $isPengurus = ! empty($portalUser['is_pengurus']);
        $currentPath = '/' . ltrim(request()->path(), '/');
        if ($currentPath !== '/') {
            $currentPath = rtrim($currentPath, '/');
        }

        $isNavMatch = static function (string $targetPath) use ($currentPath): bool {
            $normTarget = '/' . ltrim($targetPath, '/');
            if ($normTarget !== '/') {
                $normTarget = rtrim($normTarget, '/');
            }
            if ($normTarget === '/') {
                return $currentPath === '/';
            }
            return $currentPath === $normTarget || str_starts_with($currentPath, $normTarget . '/');
        };

        $navItems = [
            ['route' => 'portal.home', 'path' => '/', 'label' => 'Beranda'],
            ['route' => 'portal.cabinet', 'path' => '/kabinet', 'label' => 'Kabinet'],
            ['route' => 'portal.galleries', 'path' => '/galeri', 'label' => 'Galeri'],
            ['route' => 'portal.calendar', 'path' => '/kalender', 'label' => 'Kalender'],
            ['route' => 'portal.events', 'path' => '/event', 'label' => 'Event'],
            ['route' => 'portal.inventories', 'path' => '/inventaris', 'label' => 'Inventaris'],
            ['route' => 'portal.oprec', 'path' => '/oprec', 'label' => 'Oprec'],
            ['route' => 'portal.aspirations', 'path' => '/aspirasi', 'label' => 'Lapor Dira'],
            ['route' => 'portal.attendance', 'path' => '/presensi', 'label' => 'Presensi'],
        ];
        $moreNavItems = [
            ['route' => 'portal.store', 'path' => '/toko', 'label' => 'Dira Store', 'desc' => 'PDH & Merchandise Ekraf'],
            ['route' => 'portal.pemira', 'path' => '/pemira', 'label' => 'Pemira E-Voting', 'desc' => 'Pemilihan Kahim & Wakahim'],
            ['route' => 'portal.posts', 'path' => '/berita', 'label' => 'Berita & Publikasi', 'desc' => 'Kabar resmi & info lomba'],
            ['route' => 'portal.certificate.form', 'path' => '/verifikasi-sertifikat', 'label' => 'Cek E-Sertifikat', 'desc' => 'Verifikasi keaslian sertifikat'],
        ];
        $moreActive = collect($moreNavItems)->contains(fn ($m) => $isNavMatch($m['path']));
    @endphp

    {{-- Top Navigation: ONLY Logo HIMADIRA on top-left (Morph jadi Kapsul Melayang saat scroll) --}}
    <header id="portal-navbar-shell" class="portal-navbar-shell sticky top-0 z-40">
        <div id="portal-navbar" class="portal-navbar">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 sm:px-6 lg:px-7">
                <a href="{{ route('portal.home') }}" class="flex min-h-[44px] shrink-0 items-center gap-3">
                    <img src="{{ $orgLogoHimadira }}"
                         alt="Logo {{ $orgShortName }}"
                         width="40"
                         height="40"
                         class="h-10 w-10 shrink-0 object-contain">
                    <div class="leading-tight">
                        <span class="block text-base font-extrabold tracking-tight text-[#005DA3]">{{ $orgAppName }}</span>
                        <span class="block text-[11px] font-medium text-slate-600">{{ $orgShortName }} · {{ $orgCabinetName }}</span>
                    </div>
                </a>

                <nav aria-label="Navigasi utama" class="hidden items-center gap-0.5 lg:flex">
                    @foreach ($navItems as $item)
                        @php $active = $isNavMatch($item['path']); @endphp
                        <a href="{{ route($item['route']) }}"
                           data-nav-link="desktop"
                           data-nav-path="{{ $item['path'] }}"
                           @if ($active) aria-current="page" @endif
                           class="nav-link-animated inline-flex min-h-[42px] items-center px-2.5 text-sm transition {{ $active ? 'font-semibold text-[#005DA3]' : 'font-medium text-slate-700 hover:text-[#005DA3]' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    {{-- Dropdown Menu Tambahan (Dira Store, Pemira, Berita, Cek Sertifikat) --}}
                    <div class="group relative">
                        <button type="button"
                                id="nav-more-btn"
                                data-nav-more-paths="{{ implode(',', array_column($moreNavItems, 'path')) }}"
                                class="nav-link-animated inline-flex min-h-[42px] items-center gap-1 px-2.5 text-sm transition {{ $moreActive ? 'font-semibold text-[#005DA3]' : 'font-medium text-slate-700 hover:text-[#005DA3]' }}">
                            <span>Lainnya</span>
                            <svg class="h-3.5 w-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                            </svg>
                        </button>
                        <div class="invisible absolute right-0 top-full z-50 w-64 pt-2 opacity-0 transition-all duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                            <div class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                                @foreach ($moreNavItems as $mItem)
                                    @php $mActive = $isNavMatch($mItem['path']); @endphp
                                    <a href="{{ route($mItem['route']) }}"
                                       data-nav-link="dropdown"
                                       data-nav-path="{{ $mItem['path'] }}"
                                       @if ($mActive) aria-current="page" @endif
                                       class="block rounded-xl px-3.5 py-2.5 transition {{ $mActive ? 'bg-[#EDF4FA] text-[#005DA3]' : 'text-slate-900 hover:bg-[#EDF4FA]' }}">
                                        <span class="block text-sm font-bold {{ $mActive ? 'text-[#005DA3]' : 'text-slate-900' }}">{{ $mItem['label'] }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ $mItem['desc'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </nav>

                {{-- Desktop Auth Actions (rounded-full harmonis dengan kapsul navbar) --}}
                <div class="hidden items-center gap-2 lg:flex">
                    @if (! empty($portalUser))
                        @php
                            $initials = strtoupper(substr(trim((string) ($portalUser['name'] ?? 'U')), 0, 1));
                            $avatarRaw = (string) ($portalUser['avatar'] ?? '');
                            $avatarUrl = $avatarRaw !== ''
                                ? ((str_starts_with($avatarRaw, 'http://') || str_starts_with($avatarRaw, 'https://') || str_starts_with($avatarRaw, '/'))
                                    ? $avatarRaw
                                    : asset('storage/' . ltrim($avatarRaw, '/')))
                                : '';
                        @endphp
                        <a href="{{ route('portal.profile') }}"
                           class="btn-press inline-flex min-h-[42px] items-center gap-2.5 rounded-full border {{ request()->routeIs('portal.profile') ? 'border-[#005DA3] bg-[#EDF4FA]' : 'border-transparent hover:border-slate-200 hover:bg-slate-50/80' }} px-2.5 py-1 transition">
                            @if ($avatarUrl !== '')
                                <img src="{{ $avatarUrl }}"
                                     alt="{{ $firstName }}"
                                     width="32"
                                     height="32"
                                     class="h-8 w-8 rounded-full border border-slate-200 object-cover object-top">
                            @else
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#005DA3] text-xs font-bold text-white">
                                    {{ $initials }}
                                </span>
                            @endif
                            <div class="pr-1 text-left leading-tight">
                                <span class="block text-sm font-semibold text-slate-900">{{ $firstName }}</span>
                                <span class="block text-[11px] font-medium text-[#005DA3]">{{ $isPengurus ? 'Pengurus' : 'Mahasiswa' }}</span>
                            </div>
                        </a>
                        <form method="POST" action="{{ route('portal.logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="btn-press inline-flex min-h-[40px] items-center rounded-full border border-slate-300 bg-white/90 px-4 text-sm font-semibold text-slate-700 hover:border-slate-400 hover:bg-slate-50">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('portal.login') }}"
                           class="btn-press inline-flex min-h-[40px] items-center rounded-full border border-slate-300 bg-white/90 px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                            Masuk
                        </a>
                        <a href="{{ route('portal.register') }}"
                           class="btn-press inline-flex min-h-[40px] items-center rounded-full bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Daftar
                        </a>
                    @endif
                </div>

                {{-- Mobile Menu Button --}}
                <button type="button"
                        id="mobile-nav-toggle"
                        aria-expanded="false"
                        aria-controls="mobile-nav-drawer"
                        aria-label="Buka menu navigasi"
                        class="inline-flex min-h-[42px] min-w-[42px] items-center justify-center rounded-full border border-slate-200 text-slate-700 hover:bg-slate-50 lg:hidden">
                    <svg id="mobile-nav-icon-open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg id="mobile-nav-icon-close" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6l-12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation Drawer (panel melayang rapi di bawah kapsul) --}}
        <div id="mobile-nav-drawer" class="mx-auto mt-2 hidden max-w-7xl rounded-2xl border border-slate-200 bg-white shadow-xl lg:hidden">
            <nav aria-label="Navigasi seluler" class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
                <div class="grid grid-cols-2 gap-1.5">
                    @foreach (array_merge($navItems, $moreNavItems) as $item)
                        @php $active = $isNavMatch($item['path']); @endphp
                        <a href="{{ route($item['route']) }}"
                           data-nav-link="mobile"
                           data-nav-path="{{ $item['path'] }}"
                           @if ($active) aria-current="page" @endif
                           class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm transition {{ $active ? 'bg-[#EDF4FA] font-semibold text-[#005DA3]' : 'font-medium text-slate-700 hover:bg-slate-50' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="mt-3 border-t border-slate-200 pt-3">
                    @if (! empty($portalUser))
                        <div class="mb-3 flex items-center justify-between px-1">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $firstName }}</p>
                                <p class="text-xs font-medium text-[#005DA3]">{{ $isPengurus ? 'Pengurus HIMADIRA' : 'Akun Mahasiswa' }}</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <a href="{{ route('portal.profile') }}"
                               class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                Profil Saya &amp; Riwayat
                            </a>
                            <form method="POST" action="{{ route('portal.logout') }}">
                                @csrf
                                <button type="submit"
                                        class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('portal.login') }}"
                               class="btn-press inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                Masuk
                            </a>
                            <a href="{{ route('portal.register') }}"
                               class="btn-press inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                Daftar
                            </a>
                        </div>
                    @endif
                </div>
            </nav>
        </div>
    </header>

    {{-- Flash Alerts (diperbarui otomatis saat navigasi SPA) --}}
    <div id="portal-flash-wrap">
        @if (session('success') || session('error') || $errors->any())
            <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8" role="status" aria-live="polite">
                @if (session('success'))
                    <div class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Main Content (transisi halus SPA tanpa full reload) --}}
    <main id="main-content" class="flex-1 transition-opacity duration-200">
        @yield('content')
    </main>

    {{-- Institutional Footer (#001D36 ground + 4 Official HD Logos) --}}
    <footer class="border-t border-slate-800 bg-[#001D36] text-slate-200">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-8 lg:flex-row lg:items-start">
                <div class="max-w-lg">
                    <div class="inline-flex items-center gap-3 rounded-lg bg-white px-3.5 py-2">
                        <img src="{{ $orgLogoUniversity }}" alt="Universitas" width="32" height="32" class="h-8 w-8 object-contain" loading="lazy">
                        <img src="{{ $orgLogoProgram }}" alt="Program Studi" width="32" height="32" class="h-8 w-8 object-contain" loading="lazy">
                        <img src="{{ $orgLogoHimadira }}" alt="{{ $orgShortName }}" width="32" height="32" class="h-8 w-8 object-contain" loading="lazy">
                        <img src="{{ $orgLogoCabinet }}" alt="{{ $orgCabinetName }}" width="32" height="32" class="h-8 w-8 object-contain" loading="lazy">
                    </div>
                    <p class="mt-4 text-base font-bold text-white">{{ $orgAppName }} · {{ $orgShortName }} {{ $orgCabinetName }}</p>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-300">
                        {{ $orgFullName }}, {{ $orgInstitution }}.
                    </p>
                </div>

                <div class="grid gap-8 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Layanan Portal</p>
                        <ul class="mt-3 space-y-1.5 text-sm">
                            <li><a href="{{ route('portal.cabinet') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Profil Kabinet</a></li>
                            <li><a href="{{ route('portal.galleries') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Galeri Dokumentasi</a></li>
                            <li><a href="{{ route('portal.posts') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Berita &amp; Publikasi</a></li>
                            <li><a href="{{ route('portal.calendar') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Kalender Proker</a></li>
                            <li><a href="{{ route('portal.events') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Event dan E-Tiket</a></li>
                            <li><a href="{{ route('portal.inventories') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Inventaris Ekraf</a></li>
                            <li><a href="{{ route('portal.store') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Dira Store</a></li>
                            <li><a href="{{ route('portal.pemira') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Pemira E-Voting</a></li>
                            <li><a href="{{ route('portal.oprec') }}" class="focus-ring-light inline-flex min-h-[36px] items-center text-slate-200 hover:text-white hover:underline">Open Recruitment</a></li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kontak Resmi</p>
                        <ul class="mt-3 space-y-2 text-sm text-slate-200">
                            @if ($orgInstagram)
                                <li>Instagram: <span class="font-medium text-white">{{ $orgInstagram }}</span></li>
                            @endif
                            @if ($orgYoutube)
                                <li>YouTube: <span class="font-medium text-white">{{ $orgYoutube }}</span></li>
                            @endif
                            @if ($orgTiktok)
                                <li>TikTok: <span class="font-medium text-white">{{ $orgTiktok }}</span></li>
                            @endif
                            @if ($orgLinkedin)
                                <li>LinkedIn: <span class="font-medium text-white">{{ $orgLinkedin }}</span></li>
                            @endif
                            <li>
                                Email:
                                <a href="mailto:{{ $orgEmail }}" class="focus-ring-light font-medium text-white underline-offset-2 hover:underline">
                                    {{ $orgEmail }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-2 border-t border-white/10 pt-6 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $orgCopyright }}.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('portal.certificate.form') }}" class="focus-ring-light hover:text-white">Verifikasi E-Sertifikat</a>
                    <a href="{{ route('portal.aspirations') }}" class="focus-ring-light hover:text-white">Lapor Dira</a>
                    <a href="{{ route('portal.attendance') }}" class="focus-ring-light hover:text-white">Presensi Rapat</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating Chatbot Widget (Matte, High-Contrast #005DA3, Zero Glow/Pulse) --}}
    <div id="simdira-chatbot" class="fixed bottom-4 right-4 z-50 sm:bottom-6 sm:right-6">
        <div id="chat-panel"
             role="dialog"
             aria-label="Asisten Informasi SIMDIRA"
             class="mb-3 hidden w-[calc(100vw-2rem)] max-w-[380px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between bg-[#001D36] px-4 py-3 text-white">
                <div class="flex items-center gap-2.5">
                    <img src="{{ $orgLogoHimadira }}" alt="{{ $orgShortName }}" width="32" height="32" class="h-8 w-8 rounded-md bg-white p-0.5 object-contain">
                    <div class="leading-tight">
                        <p class="text-sm font-semibold">Bantuan SIMDIRA</p>
                        <p class="text-[11px] text-slate-300">Jadwal proker, inventaris, dan tiket</p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button"
                            id="chat-reset-btn"
                            title="Bersihkan riwayat percakapan"
                            class="focus-ring-light inline-flex min-h-[34px] items-center rounded-md border border-white/20 px-2.5 text-[11px] font-semibold text-slate-200 hover:bg-white/10 hover:text-white">
                        Reset
                    </button>
                    <button type="button"
                            id="chat-close-btn"
                            aria-label="Tutup panel bantuan"
                            class="focus-ring-light inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg text-slate-200 hover:bg-white/10 hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6l-12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div id="chat-messages" class="h-72 space-y-3 overflow-y-auto bg-[#F4F7FA] p-4 text-sm">
                <div class="rounded-lg border border-slate-200 bg-white p-3 text-slate-800">
                    Halo mahasiswa D3 RPLA. Tanyakan jadwal proker, stok inventaris Departemen Ekraf, info Oprec aktif, atau lacak kode <code>INV-...</code> dan <code>ASP-...</code> di sini.
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5 border-t border-slate-200 bg-white px-3 py-2.5">
                <button type="button" data-quick-chat="Event terdekat apa saja?" class="min-h-[34px] rounded-md border border-slate-200 bg-[#EDF4FA] px-2.5 text-xs font-medium text-[#005DA3] hover:bg-sky-100 disabled:opacity-50">Proker terdekat</button>
                <button type="button" data-quick-chat="Cek stok inventaris proyektor dan HT" class="min-h-[34px] rounded-md border border-slate-200 bg-[#EDF4FA] px-2.5 text-xs font-medium text-[#005DA3] hover:bg-sky-100 disabled:opacity-50">Stok Ekraf</button>
                <button type="button" data-quick-chat="Info Oprec aktif saat ini" class="min-h-[34px] rounded-md border border-slate-200 bg-[#EDF4FA] px-2.5 text-xs font-medium text-[#005DA3] hover:bg-sky-100 disabled:opacity-50">Info Oprec</button>
                <button type="button" data-quick-chat="Bagaimana cara kirim Lapor Dira?" class="min-h-[34px] rounded-md border border-slate-200 bg-[#EDF4FA] px-2.5 text-xs font-medium text-[#005DA3] hover:bg-sky-100 disabled:opacity-50">Lapor Dira</button>
            </div>

            <form id="chat-form" class="flex items-center gap-2 border-t border-slate-200 bg-white p-3">
                <label for="chat-input" class="sr-only">Tulis pertanyaan</label>
                <input id="chat-input"
                       type="text"
                       maxlength="500"
                       placeholder="Tulis pertanyaan Anda..."
                       required
                       class="min-h-[44px] flex-1 rounded-lg border border-slate-300 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                <button type="submit"
                        id="chat-submit-btn"
                        class="btn-press min-h-[44px] rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A] disabled:opacity-50">
                    Kirim
                </button>
            </form>
        </div>

        <div class="flex flex-col items-end gap-2">
            <button type="button"
                    id="back-to-top-btn"
                    aria-label="Kembali ke atas halaman"
                    title="Kembali ke atas"
                    class="back-to-top-btn btn-press inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 shadow-md hover:border-[#005DA3] hover:text-[#005DA3]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
            </button>

            <button type="button"
                    id="chat-launcher-btn"
                    aria-expanded="false"
                    aria-controls="chat-panel"
                    class="btn-press inline-flex min-h-[48px] items-center gap-2.5 rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white shadow-md hover:bg-[#00447A]">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72A7.74 7.74 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>Tanya SIMDIRA</span>
            </button>
        </div>
    </div>

    <script>
        (function () {
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // 1. Mobile Navigation Drawer
            const mobileToggle = document.getElementById('mobile-nav-toggle');
            const mobileDrawer = document.getElementById('mobile-nav-drawer');
            const iconOpen = document.getElementById('mobile-nav-icon-open');
            const iconClose = document.getElementById('mobile-nav-icon-close');

            function setMobileNav(open) {
                if (!mobileToggle || !mobileDrawer) return;
                mobileDrawer.classList.toggle('hidden', !open);
                mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                mobileToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                iconOpen?.classList.toggle('hidden', open);
                iconClose?.classList.toggle('hidden', !open);
            }

            mobileToggle?.addEventListener('click', function () {
                const isOpen = mobileToggle.getAttribute('aria-expanded') === 'true';
                setMobileNav(!isOpen);
                updateNavbarAndTopBtn();
            });

            // 2. Floating Chatbot Panel (Persistent via sessionStorage + Safe Controls)
            const CHAT_STORAGE_KEY = 'simdira_chat_history_v1';
            const chatPanel = document.getElementById('chat-panel');
            const chatLauncher = document.getElementById('chat-launcher-btn');
            const chatClose = document.getElementById('chat-close-btn');
            const chatReset = document.getElementById('chat-reset-btn');
            const chatMessages = document.getElementById('chat-messages');
            const chatForm = document.getElementById('chat-form');
            const chatInput = document.getElementById('chat-input');
            const chatSubmitBtn = document.getElementById('chat-submit-btn');
            const quickChatBtns = Array.from(document.querySelectorAll('[data-quick-chat]'));
            const welcomeHtml = chatMessages ? chatMessages.innerHTML : '';
            let chatBusy = false;
            let chatHistory = [];

            function loadChatHistory() {
                try {
                    const raw = sessionStorage.getItem(CHAT_STORAGE_KEY);
                    if (!raw) return;
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        chatHistory = parsed.slice(-30);
                        chatHistory.forEach(function (entry) {
                            appendChatBubble(entry.text, Boolean(entry.isUser), false);
                        });
                    }
                } catch (e) {}
            }

            function saveChatHistory() {
                try {
                    sessionStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(chatHistory.slice(-30)));
                } catch (e) {}
            }

            function setChatBusy(busy) {
                chatBusy = busy;
                if (chatSubmitBtn) {
                    chatSubmitBtn.disabled = busy;
                    chatSubmitBtn.textContent = busy ? '...' : 'Kirim';
                }
                if (chatInput) chatInput.disabled = busy;
                quickChatBtns.forEach(function (btn) { btn.disabled = busy; });
            }

            function setChatOpen(open) {
                if (!chatPanel || !chatLauncher) return;
                chatPanel.classList.toggle('hidden', !open);
                chatLauncher.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
                    chatInput?.focus();
                }
            }

            chatLauncher?.addEventListener('click', function () {
                const isOpen = !chatPanel.classList.contains('hidden');
                setChatOpen(!isOpen);
            });

            chatClose?.addEventListener('click', function () {
                setChatOpen(false);
                chatLauncher?.focus();
            });

            chatReset?.addEventListener('click', function () {
                if (chatBusy) return;
                chatHistory = [];
                try { sessionStorage.removeItem(CHAT_STORAGE_KEY); } catch (e) {}
                if (chatMessages) {
                    chatMessages.innerHTML = welcomeHtml;
                    chatMessages.scrollTop = 0;
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (chatPanel && !chatPanel.classList.contains('hidden')) {
                        setChatOpen(false);
                        chatLauncher?.focus();
                    }
                    if (mobileDrawer && !mobileDrawer.classList.contains('hidden')) {
                        setMobileNav(false);
                        mobileToggle?.focus();
                    }
                }
            });

            function appendChatBubble(text, isUser, persist) {
                if (!chatMessages) return null;
                const div = document.createElement('div');
                div.className = isUser
                    ? 'ml-8 rounded-lg bg-[#005DA3] p-3 text-white whitespace-pre-line'
                    : 'mr-4 rounded-lg border border-slate-200 bg-white p-3 text-slate-800 whitespace-pre-line';
                div.textContent = text;
                chatMessages.appendChild(div);
                chatMessages.scrollTop = chatMessages.scrollHeight;
                if (persist) {
                    chatHistory.push({ text: text, isUser: Boolean(isUser) });
                    saveChatHistory();
                }
                return div;
            }

            async function sendChatMessage(message) {
                if (chatBusy) return;
                const trimmed = String(message || '').trim().slice(0, 500);
                if (!trimmed) return;

                setChatBusy(true);
                appendChatBubble(trimmed, true, true);
                const loading = appendChatBubble('Mencari informasi...', false, false);

                let replyText = 'Maaf, terjadi kendala saat memproses pertanyaan.';
                try {
                    const res = await fetch('{{ route('api.chatbot') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ message: trimmed }),
                    });

                    if (res.status === 429) {
                        replyText = 'Terlalu banyak pertanyaan dalam waktu singkat. Silakan tunggu sebentar lalu coba lagi.';
                    } else if (!res.ok) {
                        const errData = await res.json().catch(function () { return {}; });
                        replyText = errData.reply || errData.message || 'Layanan bantuan sedang mengalami kendala (HTTP ' + res.status + ').';
                    } else {
                        const data = await res.json();
                        replyText = data.reply || data.message || replyText;
                    }
                } catch (err) {
                    replyText = 'Gagal terhubung ke layanan bantuan. Coba beberapa saat lagi.';
                } finally {
                    if (loading) {
                        loading.textContent = replyText;
                    }
                    chatHistory.push({ text: replyText, isUser: false });
                    saveChatHistory();
                    if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
                    setChatBusy(false);
                    chatInput?.focus();
                }
            }

            loadChatHistory();

            quickChatBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const msg = btn.getAttribute('data-quick-chat');
                    if (msg) sendChatMessage(msg);
                });
            });

            chatForm?.addEventListener('submit', function (e) {
                e.preventDefault();
                if (chatBusy) return;
                const text = chatInput?.value.trim() || '';
                if (!text) return;
                chatInput.value = '';
                sendChatMessage(text);
            });

            // 3. Hardware-Accelerated Motion Engine + Portal SPA Navigation Engine
            const portalNavbarShell = document.getElementById('portal-navbar-shell');
            const portalNavbar = document.getElementById('portal-navbar');
            const backToTopBtn = document.getElementById('back-to-top-btn');
            const progressBar = document.getElementById('scroll-progress-bar');
            const spaBar = document.getElementById('spa-loading-bar');

            let parallaxNodes = [];
            let activeSoaObserver = null;
            let activeCountObserver = null;
            window.__simdiraCleanups = window.__simdiraCleanups || [];

            function runPageCleanups() {
                while (window.__simdiraCleanups.length > 0) {
                    const fn = window.__simdiraCleanups.pop();
                    try { if (typeof fn === 'function') fn(); } catch (e) {}
                }
                if (activeSoaObserver) { activeSoaObserver.disconnect(); activeSoaObserver = null; }
                if (activeCountObserver) { activeCountObserver.disconnect(); activeCountObserver = null; }
            }

            // 3.0 Smart Direction-Aware Floating Capsule Navbar
            let lastScrollY = window.scrollY || window.pageYOffset || 0;
            function updateNavbarAndTopBtn() {
                const currentY = window.scrollY || window.pageYOffset || 0;
                const mobileMenuOpen = mobileDrawer && !mobileDrawer.classList.contains('hidden');

                if (portalNavbar && portalNavbarShell) {
                    if (currentY <= 16) {
                        portalNavbarShell.classList.remove('is-floating');
                        portalNavbar.classList.remove('is-scrolled-down', 'is-scrolled-up');
                    } else if (mobileMenuOpen) {
                        portalNavbarShell.classList.add('is-floating');
                        portalNavbar.classList.remove('is-scrolled-down');
                        portalNavbar.classList.add('is-scrolled-up');
                    } else if (currentY > lastScrollY + 4) {
                        portalNavbarShell.classList.add('is-floating');
                        portalNavbar.classList.add('is-scrolled-down');
                        portalNavbar.classList.remove('is-scrolled-up');
                    } else if (currentY < lastScrollY - 4) {
                        portalNavbarShell.classList.add('is-floating');
                        portalNavbar.classList.remove('is-scrolled-down');
                        portalNavbar.classList.add('is-scrolled-up');
                    }
                }

                if (backToTopBtn) {
                    backToTopBtn.classList.toggle('is-shown', currentY > 420);
                }

                lastScrollY = Math.max(0, currentY);
            }

            window.addEventListener('scroll', updateNavbarAndTopBtn, { passive: true });
            updateNavbarAndTopBtn();

            backToTopBtn?.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            });

            let scrollTicking = false;
            function updateScrollEffects() {
                scrollTicking = false;
                const scrollY = window.scrollY || window.pageYOffset || 0;
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;

                if (progressBar) {
                    const ratio = docHeight > 0 ? Math.min(1, Math.max(0, scrollY / docHeight)) : 0;
                    progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
                }

                if (!prefersReducedMotion && parallaxNodes.length > 0) {
                    const vh = window.innerHeight || 800;
                    parallaxNodes.forEach(function (el) {
                        const speed = parseFloat(el.getAttribute('data-parallax') || '0.16');
                        const parent = el.parentElement || el;
                        const rect = parent.getBoundingClientRect();
                        if (rect.bottom < -120 || rect.top > vh + 120) return;

                        const mode = el.getAttribute('data-parallax-mode') || 'section';
                        let offset = 0;
                        let scale = '1.06';
                        if (mode === 'hero') {
                            offset = Math.min(80, Math.max(0, scrollY * speed));
                        } else if (mode === 'frame') {
                            offset = Math.min(28, Math.max(-20, scrollY * speed));
                            scale = '1';
                        } else {
                            const centerDelta = (rect.top + rect.height * 0.5) - (vh * 0.5);
                            offset = Math.max(-28, Math.min(28, centerDelta * -speed));
                        }
                        el.style.transform = 'translate3d(0, ' + offset.toFixed(2) + 'px, 0) scale(' + scale + ')';
                    });
                }
            }

            function requestScrollTick() {
                if (!scrollTicking) {
                    scrollTicking = true;
                    window.requestAnimationFrame(updateScrollEffects);
                }
            }

            if (!prefersReducedMotion) {
                window.addEventListener('scroll', requestScrollTick, { passive: true });
                window.addEventListener('resize', requestScrollTick, { passive: true });
            }

            function initPageEffects() {
                parallaxNodes = Array.from(document.querySelectorAll('[data-parallax]'));
                const soaNodes = Array.from(document.querySelectorAll('[data-soa]'));
                const countUpNodes = Array.from(document.querySelectorAll('[data-count-up]'));

                updateNavbarAndTopBtn();
                updateScrollEffects();

                if (!prefersReducedMotion) {
                    if (soaNodes.length > 0 && 'IntersectionObserver' in window) {
                        activeSoaObserver = new IntersectionObserver(function (entries, observer) {
                            entries.forEach(function (entry) {
                                if (!entry.isIntersecting) return;
                                const el = entry.target;
                                const delay = parseInt(el.getAttribute('data-soa-delay') || '0', 10);
                                el.style.transitionDelay = delay > 0 ? delay + 'ms' : '0ms';
                                el.classList.add('is-visible');
                                observer.unobserve(el);
                            });
                        }, { threshold: 0.02, rootMargin: '0px 0px -16px 0px' });
                        soaNodes.forEach(function (el) { activeSoaObserver.observe(el); });
                    } else {
                        soaNodes.forEach(function (el) { el.classList.add('is-visible'); });
                    }

                    if (countUpNodes.length > 0 && 'IntersectionObserver' in window) {
                        activeCountObserver = new IntersectionObserver(function (entries, observer) {
                            entries.forEach(function (entry) {
                                if (!entry.isIntersecting) return;
                                const el = entry.target;
                                const target = parseInt(el.getAttribute('data-count-up') || '0', 10);
                                observer.unobserve(el);
                                if (!Number.isFinite(target) || target <= 0) {
                                    el.textContent = String(Number.isFinite(target) ? target : 0);
                                    return;
                                }
                                const duration = 900;
                                const startTime = performance.now();
                                function step(now) {
                                    const progress = Math.min(1, (now - startTime) / duration);
                                    const eased = 1 - Math.pow(1 - progress, 3);
                                    el.textContent = String(Math.round(eased * target));
                                    if (progress < 1) {
                                        window.requestAnimationFrame(step);
                                    } else {
                                        el.textContent = String(target);
                                    }
                                }
                                window.requestAnimationFrame(step);
                            });
                        }, { threshold: 0.35 });
                        countUpNodes.forEach(function (el) { activeCountObserver.observe(el); });
                    }
                } else {
                    soaNodes.forEach(function (el) { el.classList.add('is-visible'); });
                }
            }

            initPageEffects();

            // 4. SIMDIRA Portal SPA Navigation Engine (Zero Full Reload + AbortController + Safe Script Queue + Live Tab-Focus Sync)
            const spaCache = new Map();
            const inFlightPrefetch = new Set();
            const SPA_CACHE_TTL = 2500;
            const NO_CACHE_PREFIXES = ['/profil', '/pemira', '/kas/', '/event/tiket/', '/toko/pesanan/', '/presensi', '/login', '/register'];
            let activeNavController = null;
            let prefetchDebounceTimer = null;
            let lastHiddenAt = 0;
            let isSilentSyncing = false;

            function isDynamicNoCachePath(pathname) {
                const norm = pathname.replace(/\/+$/, '') || '/';
                return NO_CACHE_PREFIXES.some(function (prefix) {
                    const cleanPrefix = prefix.replace(/\/+$/, '');
                    return norm === cleanPrefix || norm.startsWith(cleanPrefix + '/');
                });
            }

            function isSpaEligibleLink(anchor) {
                if (!anchor || anchor.tagName !== 'A') return false;
                if (anchor.hasAttribute('download') || anchor.getAttribute('data-no-spa') === 'true') return false;
                const target = anchor.getAttribute('target');
                if (target && target !== '_self') return false;
                const rawHref = anchor.getAttribute('href');
                if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) return false;

                let url;
                try { url = new URL(anchor.href, window.location.href); } catch (e) { return false; }
                if (url.origin !== window.location.origin) return false;
                if (
                    url.pathname.startsWith('/admin') ||
                    url.pathname.startsWith('/pdf/') ||
                    url.pathname.startsWith('/excel/') ||
                    url.pathname.startsWith('/storage/') ||
                    url.pathname.startsWith('/api/')
                ) {
                    return false;
                }
                return true;
            }

            function fetchSpaHtml(urlStr, options) {
                const opts = options || {};
                let parsedUrl;
                try { parsedUrl = new URL(urlStr, window.location.href); } catch (e) { parsedUrl = null; }
                const skipCache = Boolean(opts.bypassCache) || (parsedUrl && isDynamicNoCachePath(parsedUrl.pathname));

                if (!skipCache) {
                    const cached = spaCache.get(urlStr);
                    if (cached && (Date.now() - cached.ts) < SPA_CACHE_TTL) {
                        return Promise.resolve({ html: cached.html, finalUrl: cached.finalUrl || urlStr });
                    }
                }

                const headers = { 'X-Requested-With': 'XMLHttpRequest', 'X-SIMDIRA-SPA': '1' };
                if (opts.prefetch) {
                    headers['X-Simdira-Prefetch'] = '1';
                }

                return fetch(urlStr, {
                    headers: headers,
                    credentials: 'same-origin',
                    signal: opts.signal,
                }).then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const ct = res.headers.get('content-type') || '';
                    if (!ct.includes('text/html')) throw new Error('Not HTML');
                    return res.text().then(function (html) {
                        const finalUrl = res.url || urlStr;
                        let finalPath = parsedUrl ? parsedUrl.pathname : '/';
                        try { finalPath = new URL(finalUrl, window.location.href).pathname; } catch (e) {}
                        if (!skipCache && !isDynamicNoCachePath(finalPath)) {
                            const entry = { html: html, finalUrl: finalUrl, ts: Date.now() };
                            spaCache.set(urlStr, entry);
                            spaCache.set(finalUrl, entry);
                        }
                        return { html: html, finalUrl: finalUrl };
                    });
                });
            }

            function pathMatches(normCurrent, targetPath) {
                const normTarget = (targetPath || '/').replace(/\/+$/, '') || '/';
                if (normTarget === '/') return normCurrent === '/';
                return normCurrent === normTarget || normCurrent.startsWith(normTarget + '/');
            }

            function syncNavActive(pathname) {
                const norm = pathname.replace(/\/+$/, '') || '/';
                document.querySelectorAll('[data-nav-link]').forEach(function (link) {
                    const mode = link.getAttribute('data-nav-link');
                    let linkPath = link.getAttribute('data-nav-path') || '/';
                    if (!link.hasAttribute('data-nav-path')) {
                        try { linkPath = new URL(link.href).pathname; } catch (e) {}
                    }
                    const isActive = pathMatches(norm, linkPath);

                    if (isActive) {
                        link.setAttribute('aria-current', 'page');
                    } else {
                        link.removeAttribute('aria-current');
                    }

                    if (mode === 'desktop') {
                        link.classList.toggle('font-semibold', isActive);
                        link.classList.toggle('text-[#005DA3]', isActive);
                        link.classList.toggle('font-medium', !isActive);
                        link.classList.toggle('text-slate-700', !isActive);
                    } else if (mode === 'mobile') {
                        link.classList.toggle('bg-[#EDF4FA]', isActive);
                        link.classList.toggle('font-semibold', isActive);
                        link.classList.toggle('text-[#005DA3]', isActive);
                        link.classList.toggle('font-medium', !isActive);
                        link.classList.toggle('text-slate-700', !isActive);
                    } else if (mode === 'dropdown') {
                        link.classList.toggle('bg-[#EDF4FA]', isActive);
                        link.classList.toggle('text-[#005DA3]', isActive);
                        const labelEl = link.querySelector('span:first-child');
                        if (labelEl) {
                            labelEl.classList.toggle('text-[#005DA3]', isActive);
                            labelEl.classList.toggle('text-slate-900', !isActive);
                        }
                    }
                });

                const moreBtn = document.getElementById('nav-more-btn');
                if (moreBtn) {
                    const rawPaths = (moreBtn.getAttribute('data-nav-more-paths') || '/toko,/pemira').split(',');
                    const moreIsActive = rawPaths.some(function (p) { return pathMatches(norm, p.trim()); });
                    moreBtn.classList.toggle('font-semibold', moreIsActive);
                    moreBtn.classList.toggle('text-[#005DA3]', moreIsActive);
                    moreBtn.classList.toggle('font-medium', !moreIsActive);
                    moreBtn.classList.toggle('text-slate-700', !moreIsActive);
                }
            }

            async function executeSpaScripts(newScriptsWrap) {
                const targetWrap = document.getElementById('portal-page-scripts');
                if (!targetWrap) return;
                targetWrap.innerHTML = '';
                if (!newScriptsWrap) return;

                const scripts = Array.from(newScriptsWrap.querySelectorAll('script'));
                for (let i = 0; i < scripts.length; i++) {
                    const oldScript = scripts[i];
                    const src = oldScript.getAttribute('src');

                    if (src) {
                        const isSnapScript = src.includes('midtrans.com/snap/snap.js');
                        if (isSnapScript && typeof window.snap !== 'undefined') {
                            continue;
                        }
                        const existingLoaded = document.head.querySelector('script[data-spa-ext-src="' + CSS.escape(src) + '"]');
                        if (existingLoaded && (!isSnapScript || typeof window.snap !== 'undefined')) {
                            continue;
                        }

                        await new Promise(function (resolve) {
                            const ext = document.createElement('script');
                            Array.from(oldScript.attributes).forEach(function (attr) {
                                ext.setAttribute(attr.name, attr.value);
                            });
                            ext.setAttribute('data-spa-ext-src', src);
                            ext.async = false;
                            ext.onload = function () { resolve(); };
                            ext.onerror = function () { resolve(); };
                            document.head.appendChild(ext);
                        });
                    } else {
                        const inline = document.createElement('script');
                        Array.from(oldScript.attributes).forEach(function (attr) {
                            inline.setAttribute(attr.name, attr.value);
                        });
                        inline.textContent = oldScript.textContent;
                        targetWrap.appendChild(inline);
                    }
                }
            }

            async function navigateSpa(urlStr, pushHistory) {
                const mainEl = document.getElementById('main-content');
                if (!mainEl) { window.location.href = urlStr; return; }

                if (activeNavController) {
                    activeNavController.abort();
                }
                const controller = new AbortController();
                activeNavController = controller;

                setMobileNav(false);
                if (spaBar) {
                    spaBar.style.opacity = '1';
                    spaBar.style.width = '45%';
                }
                mainEl.style.opacity = '0.55';

                try {
                    const result = await fetchSpaHtml(urlStr, { signal: controller.signal });
                    if (activeNavController !== controller) return;

                    const html = result.html;
                    const finalUrl = result.finalUrl || urlStr;

                    if (spaBar) spaBar.style.width = '82%';

                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const nextMain = doc.getElementById('main-content');
                    if (!nextMain) { window.location.href = finalUrl; return; }

                    runPageCleanups();

                    document.title = doc.title || document.title;
                    mainEl.innerHTML = nextMain.innerHTML;

                    const curFlash = document.getElementById('portal-flash-wrap');
                    const nextFlash = doc.getElementById('portal-flash-wrap');
                    if (curFlash && nextFlash) {
                        curFlash.innerHTML = nextFlash.innerHTML;
                    }

                    const curCsrf = document.querySelector('meta[name="csrf-token"]');
                    const nextCsrf = doc.querySelector('meta[name="csrf-token"]');
                    if (curCsrf && nextCsrf) {
                        curCsrf.setAttribute('content', nextCsrf.getAttribute('content') || '');
                    }

                    const parsedFinal = new URL(finalUrl, window.location.href);
                    if (pushHistory) {
                        window.history.pushState({ spa: true, url: parsedFinal.href }, '', parsedFinal.href);
                    }
                    syncNavActive(parsedFinal.pathname);

                    await executeSpaScripts(doc.getElementById('portal-page-scripts'));
                    if (activeNavController !== controller) return;

                    initPageEffects();

                    if (parsedFinal.hash) {
                        const targetEl = document.querySelector(parsedFinal.hash);
                        if (targetEl) targetEl.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
                        else window.scrollTo({ top: 0, behavior: 'auto' });
                    } else {
                        window.scrollTo({ top: 0, behavior: 'auto' });
                    }

                    mainEl.style.opacity = '1';
                    if (spaBar) {
                        spaBar.style.width = '100%';
                        setTimeout(function () {
                            spaBar.style.opacity = '0';
                            setTimeout(function () { spaBar.style.width = '0%'; }, 200);
                        }, 160);
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = urlStr;
                } finally {
                    if (activeNavController === controller) {
                        activeNavController = null;
                    }
                }
            }

            // Hover Prefetch dengan debounce 120ms & deduplikasi inFlightPrefetch
            document.addEventListener('pointerover', function (e) {
                const anchor = e.target && e.target.closest ? e.target.closest('a') : null;
                if (!isSpaEligibleLink(anchor)) return;
                const urlStr = anchor.href;
                if (urlStr === window.location.href) return;

                let parsed;
                try { parsed = new URL(urlStr, window.location.href); } catch (err) { return; }
                if (isDynamicNoCachePath(parsed.pathname)) return;

                const cached = spaCache.get(urlStr);
                if (cached && (Date.now() - cached.ts) < SPA_CACHE_TTL) return;
                if (inFlightPrefetch.has(urlStr)) return;

                clearTimeout(prefetchDebounceTimer);
                prefetchDebounceTimer = setTimeout(function () {
                    if (inFlightPrefetch.has(urlStr)) return;
                    inFlightPrefetch.add(urlStr);
                    fetchSpaHtml(urlStr, { prefetch: true })
                        .catch(function () {})
                        .finally(function () { inFlightPrefetch.delete(urlStr); });
                }, 120);
            }, { passive: true });

            // Intercept klik link internal untuk navigasi SPA tanpa full reload
            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                const anchor = e.target && e.target.closest ? e.target.closest('a') : null;
                if (!isSpaEligibleLink(anchor)) return;

                const targetUrl = new URL(anchor.href, window.location.href);
                if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) {
                    return;
                }

                e.preventDefault();
                navigateSpa(targetUrl.href, true);
            });

            // Dukungan tombol Back / Forward browser
            window.addEventListener('popstate', function () {
                navigateSpa(window.location.href, false);
            });

            // 5. Smart Live Tab-Focus Auto-Sync: saat kembali dari tab Admin Filament, halaman Portal otomatis sinkron tanpa F5
            function isUserEditingForm() {
                const el = document.activeElement;
                if (!el) return false;
                const tag = (el.tagName || '').toUpperCase();
                return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
            }

            async function silentSyncCurrentPage() {
                if (isSilentSyncing || activeNavController || isUserEditingForm()) return;
                const path = window.location.pathname || '/';
                if (path === '/login' || path === '/register' || path === '/lupa-password' || path.startsWith('/reset-password')) {
                    return;
                }
                const mainEl = document.getElementById('main-content');
                if (!mainEl) return;

                isSilentSyncing = true;
                spaCache.clear();
                try {
                    const res = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SIMDIRA-SPA': '1' },
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    if (!res.ok) return;
                    const ct = res.headers.get('content-type') || '';
                    if (!ct.includes('text/html')) return;
                    const html = await res.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const nextMain = doc.getElementById('main-content');
                    if (!nextMain) return;

                    // Cek juga apakah status login/kabinet di header berubah (misal login/logout atau ganti kabinet di tab Filament)
                    const curHeader = document.getElementById('portal-header');
                    const nextHeader = doc.getElementById('portal-header');
                    const headerChanged = curHeader && nextHeader && curHeader.innerHTML !== nextHeader.innerHTML;
                    const mainChanged = mainEl.innerHTML !== nextMain.innerHTML;

                    if (headerChanged) {
                        // Jika sesi auth / kabinet berubah di header, refresh halus penuh agar navbar & event listener 100% segar
                        window.location.reload();
                        return;
                    }

                    if (mainChanged && !isUserEditingForm()) {
                        const prevScrollY = window.scrollY;
                        runPageCleanups();
                        document.title = doc.title || document.title;
                        mainEl.innerHTML = nextMain.innerHTML;
                        await executeSpaScripts(doc.getElementById('portal-page-scripts'));
                        initPageEffects();
                        window.scrollTo({ top: prevScrollY, behavior: 'auto' });
                    }
                } catch (_) {
                    // Abaikan jika offline sementara
                } finally {
                    isSilentSyncing = false;
                }
            }

            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'hidden') {
                    lastHiddenAt = Date.now();
                    return;
                }
                if (document.visibilityState === 'visible' && lastHiddenAt > 0 && (Date.now() - lastHiddenAt) >= 1500) {
                    lastHiddenAt = 0;
                    silentSyncCurrentPage();
                }
            });
        })();
    </script>
    <div id="portal-page-scripts">@stack('scripts')</div>
</body>
</html>
