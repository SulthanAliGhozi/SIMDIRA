@extends('layouts.portal')

@section('title', 'SIMDIRA · ' . ($cabinet['name'] ?? 'HIMADIRA'))

@section('content')
    @php
        $resolveMediaUrl = static function (?string $path, string $fallback = 'himadira/teams/kabinet-hero-1.jpg'): string {
            $value = trim((string) ($path ?: $fallback));
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '/')) {
                return $value;
            }
            return asset('storage/' . ltrim($value, '/'));
        };

        $orgName = $settings['org_name'] ?? \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA');
        $cabTitle = $cabinet['name'] ?? (\App\Models\Cabinet::active()?->name ?? $orgName);
        $cabShort = $cabTitle;
        foreach (['·', '—'] as $sep) {
            if (str_contains($cabTitle, $sep)) {
                $parts = array_map('trim', explode($sep, $cabTitle));
                $cabShort = end($parts) ?: $cabTitle;
                break;
            }
        }

        $defaultSlides = [[
            'title' => $cabTitle,
            'subtitle' => $cabinet['vision'] ?? $settings['about'] ?? 'Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi, Fakultas Ilmu Terapan, Telkom University.',
            'image_path' => 'himadira/teams/kabinet-hero-1.jpg',
            'cta_label' => 'Lihat Profil Kabinet',
            'cta_url' => route('portal.cabinet'),
        ]];

        $slides = ! empty($heroSlides) && is_array($heroSlides) ? array_values($heroSlides) : $defaultSlides;
        // Sinkronkan otomatis judul slide kabinet utama dengan nama Kabinet Aktif dari Filament
        foreach ($slides as $sIdx => $sItem) {
            $rawTitle = (string) ($sItem['title'] ?? '');
            if ($sIdx === 0 && preg_match('/^HIMADIRA\s+Kabinet\s+/i', $rawTitle)) {
                $slides[$sIdx]['title'] = ($settings['org_name'] ?? 'HIMADIRA') . ' ' . $cabShort;
            }
        }
        $firstSlide = $slides[0];
        $slideCount = count($slides);

        $oprecList = [];
        if (! empty($activeOprecs) && is_array($activeOprecs)) {
            $oprecList = array_values($activeOprecs);
        } elseif (! empty($activeOprec) && is_array($activeOprec)) {
            $oprecList = [$activeOprec];
        }

        $unitDivisions = array_values(array_filter($divisions ?? [], static function ($div) {
            return strtolower((string) ($div['unit_type'] ?? '')) !== 'pimpinan';
        }));

        $eventsList = array_values($upcomingEvents ?? []);
        $featuredEvent = $eventsList[0] ?? null;
        $agendaEvents = array_slice($eventsList, 1);

        $postsList = array_values($latestPosts ?? []);
        $leadPost = $postsList[0] ?? null;
        $secondaryPosts = array_slice($postsList, 1);

        $biroCount = (int) ($stats['biro'] ?? count(array_filter($unitDivisions, fn ($d) => strtolower((string) ($d['unit_type'] ?? '')) === 'biro')));
        $deptCount = (int) ($stats['departemen'] ?? count(array_filter($unitDivisions, fn ($d) => strtolower((string) ($d['unit_type'] ?? '')) === 'departemen')));
    @endphp

    {{-- Section 1: Full-Bleed Cabinet Background Carousel (Seluruh Pengurus Utuh + SOA) --}}
    <section id="hero-carousel"
             aria-label="Sorotan {{ $cabTitle }}"
             class="relative bg-[#001529] text-white">
        {{-- Full-Bleed Photographic Stage (terpisah dari strip fakta bawah agar kaki baris depan tidak tertutup) --}}
        <div class="relative flex min-h-[76vh] flex-col justify-end overflow-hidden lg:min-h-[82vh]">
            {{-- Background Cabinet Slides (posisi fokus X/Y dikontrol langsung dari Filament Hero Carousel) --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                @foreach ($slides as $idx => $slide)
                    @php
                        $fx = max(0, min(100, (int) ($slide['focal_x'] ?? 50)));
                        $fy = max(0, min(100, (int) ($slide['focal_y'] ?? 38)));
                    @endphp
                    <img src="{{ $resolveMediaUrl($slide['image_path'] ?? null) }}"
                         alt="{{ $slide['title'] ?? $cabTitle }}"
                         width="1616"
                         height="1080"
                         @if ($idx === 0) fetchpriority="high" @endif loading="eager"
                         data-hero-img="{{ $idx }}"
                         style="object-position: {{ $fx }}% {{ $fy }}%;"
                         class="hero-slide-layer absolute inset-0 h-full w-full object-cover {{ $idx === 0 ? 'opacity-100 is-active-slide' : 'opacity-0' }}">
                @endforeach
                {{-- Gradient hanya pekat di sisi tangga kiri & tepi bawah agar pengurus di tengah tetap cerah dan tajam --}}
                <div class="absolute inset-0 bg-gradient-to-r from-[#001529]/85 via-[#001529]/30 via-40% to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#001529]/80 via-transparent via-35% to-[#001529]/15"></div>
            </div>

            {{-- Foreground Editorial Copy (kiri) & Controls (kanan), menghindari wajah pengurus di tengah --}}
            <div class="relative z-10 mx-auto w-full max-w-7xl px-4 pt-24 pb-8 sm:px-6 lg:px-8 lg:pb-10">
                <div class="grid items-end gap-6 lg:grid-cols-12">
                    <div class="max-w-lg lg:col-span-5">
                        <p class="mb-2 inline-flex items-center rounded-full border border-[#FACC15]/40 bg-[#001529]/65 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#FACC15]">
                            {{ $cabTitle }}
                        </p>
                        <h1 id="hero-slide-title" class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-[2.75rem] lg:leading-[1.1] drop-shadow-sm">
                            {{ $firstSlide['title'] ?? $cabTitle }}
                        </h1>
                        <p id="hero-slide-subtitle" class="mt-3 text-sm leading-relaxed text-slate-100 sm:text-base drop-shadow-sm">
                            {{ $firstSlide['subtitle'] ?? '' }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a id="hero-slide-cta"
                               href="{{ $firstSlide['cta_url'] ?? route('portal.cabinet') }}"
                               class="focus-ring-light btn-press inline-flex min-h-[46px] items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                                {{ $firstSlide['cta_label'] ?? 'Lihat Profil Kabinet' }}
                            </a>
                            <a href="{{ route('portal.calendar') }}"
                               class="focus-ring-light btn-press inline-flex min-h-[46px] items-center justify-center rounded-lg border border-white/50 bg-[#001529]/55 px-5 text-sm font-semibold text-white hover:bg-white/15">
                                Jadwal Kalender
                            </a>
                        </div>
                    </div>

                    @if ($slideCount > 1)
                        <div class="flex flex-col items-start gap-3 lg:col-span-3 lg:col-start-10 lg:items-end">
                            <div class="flex items-center gap-3">
                                <span id="hero-slide-counter" class="text-xs font-bold tracking-wider text-slate-100 tabular-nums drop-shadow-sm">
                                    01 / {{ str_pad((string) $slideCount, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            id="hero-prev-btn"
                                            aria-label="Slide sebelumnya"
                                            class="focus-ring-light btn-press inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border border-white/35 bg-[#001529]/60 text-white hover:bg-white/15">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                    <button type="button"
                                            id="hero-next-btn"
                                            aria-label="Slide berikutnya"
                                            class="focus-ring-light btn-press inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border border-white/35 bg-[#001529]/60 text-white hover:bg-white/15">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                    <button type="button"
                                            id="hero-pause-btn"
                                            aria-pressed="false"
                                            aria-label="Jeda pergantian slide otomatis"
                                            class="focus-ring-light btn-press inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border border-white/35 bg-[#001529]/60 text-white hover:bg-white/15">
                                        <svg id="hero-icon-pause" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <rect x="6" y="5" width="4" height="14" rx="1" />
                                            <rect x="14" y="5" width="4" height="14" rx="1" />
                                        </svg>
                                        <svg id="hero-icon-play" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="flex w-full max-w-[220px] items-center gap-2 lg:justify-end" role="tablist" aria-label="Pilih slide sorotan">
                                @foreach ($slides as $idx => $slide)
                                    <button type="button"
                                            role="tab"
                                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                                            aria-label="Slide {{ $idx + 1 }}: {{ $slide['title'] ?? 'Sorotan' }}"
                                            data-hero-dot="{{ $idx }}"
                                            class="focus-ring-light group flex min-h-[36px] flex-1 items-center">
                                        <span class="block h-1 w-full overflow-hidden rounded-full bg-white/35">
                                            <span data-hero-bar="{{ $idx }}"
                                                  class="hero-progress-fill block h-full {{ $idx === 0 ? 'w-full bg-[#FACC15]' : 'w-0 bg-white' }}"></span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Quiet Bottom-Edge Real Key Facts Strip (with Count-Up) --}}
        <div class="relative z-10 border-t border-white/15 bg-[#001529]">
            <div class="mx-auto grid max-w-7xl grid-cols-2 divide-y divide-white/10 px-4 sm:grid-cols-4 sm:divide-x sm:divide-y-0 sm:px-6 lg:px-8">
                <div class="py-4 sm:pr-6">
                    <p class="text-2xl font-extrabold tracking-tight text-white tabular-nums" data-count-up="{{ (int) ($stats['pengurus'] ?? 0) }}">{{ (int) ($stats['pengurus'] ?? 0) }}</p>
                    <p class="mt-0.5 text-xs font-medium text-slate-300">Pengurus Aktif</p>
                </div>
                <div class="py-4 sm:px-6">
                    <p class="text-2xl font-extrabold tracking-tight text-white tabular-nums">
                        <span data-count-up="{{ $biroCount }}">{{ $biroCount }}</span> Biro · <span data-count-up="{{ $deptCount }}">{{ $deptCount }}</span> Dept
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-300">Struktur Kabinet</p>
                </div>
                <div class="py-4 sm:px-6">
                    <p class="text-2xl font-extrabold tracking-tight text-white tabular-nums" data-count-up="{{ (int) ($stats['proker'] ?? 0) }}">{{ (int) ($stats['proker'] ?? 0) }}</p>
                    <p class="mt-0.5 text-xs font-medium text-slate-300">Proker Terjadwal</p>
                </div>
                <div class="py-4 sm:pl-6">
                    <p class="text-2xl font-extrabold tracking-tight text-white tabular-nums" data-count-up="{{ (int) ($stats['inventaris'] ?? 0) }}">{{ (int) ($stats['inventaris'] ?? 0) }}</p>
                    <p class="mt-0.5 text-xs font-medium text-slate-300">Unit Inventaris</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Asymmetric Editorial Profile & Pimpinan Band (White Ground) --}}
    <section class="bg-white py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-12 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-5" data-soa="fade-right">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Profil Organisasi</p>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                        {{ $cabTitle }}
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-700">
                        {{ $cabinet['vision'] ?? $settings['about'] ?? 'Wadah pengembangan akademik, organisasi, dan karya mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi di Fakultas Ilmu Terapan, Telkom University.' }}
                    </p>
                    @if (! empty($cabinet['description']) && ($cabinet['description'] !== ($cabinet['vision'] ?? '')))
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">
                            {{ $cabinet['description'] }}
                        </p>
                    @endif

                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <a href="{{ route('portal.cabinet') }}"
                           class="btn-press inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Lihat Profil Kabinet
                        </a>
                        <a href="{{ route('portal.aspirations') }}"
                           class="inline-flex min-h-[44px] items-center border-b-2 border-slate-300 text-sm font-semibold text-slate-800 transition hover:border-[#005DA3] hover:text-[#005DA3]">
                            Sampaikan Aspirasi
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7" data-soa="fade-left" data-soa-delay="120">
                    @if (! empty($pimpinan))
                        <div class="grid gap-4 sm:grid-cols-12 sm:items-end">
                            @php
                                $primaryLeader = $pimpinan[0] ?? null;
                                $otherLeaders = array_slice($pimpinan, 1, 2);
                            @endphp
                            @if ($primaryLeader)
                                <div class="group relative overflow-hidden rounded-lg bg-slate-900 sm:col-span-5">
                                    <div class="aspect-[3/4] w-full overflow-hidden">
                                        <div class="parallax-layer h-full w-full" data-parallax="0.06">
                                            <img src="{{ $resolveMediaUrl($primaryLeader['avatar'] ?? null, 'himadira/portraits/pimpinan-ketua.png') }}"
                                                 alt="{{ $primaryLeader['position'] ?? 'Pimpinan HIMADIRA' }}"
                                                 width="480"
                                                 height="640"
                                                 loading="lazy"
                                                 class="photo-zoom h-full w-full object-cover object-top">
                                        </div>
                                    </div>
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#001529]/90 via-[#001529]/50 to-transparent px-4 pt-10 pb-4 text-white">
                                        <p class="text-sm font-bold leading-snug">{{ $primaryLeader['position'] ?? 'Ketua Himpunan' }}</p>
                                        @if (! empty($primaryLeader['name']) && strcasecmp((string) $primaryLeader['name'], (string) ($primaryLeader['position'] ?? '')) !== 0)
                                            <p class="mt-0.5 text-xs text-slate-200">{{ $primaryLeader['name'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if (! empty($otherLeaders))
                                <div class="grid grid-cols-2 gap-4 sm:col-span-7">
                                    @foreach ($otherLeaders as $leader)
                                        <div class="group relative overflow-hidden rounded-lg bg-slate-900">
                                            <div class="aspect-[3/4] w-full overflow-hidden">
                                                <img src="{{ $resolveMediaUrl($leader['avatar'] ?? null, 'himadira/portraits/pimpinan-wakil.png') }}"
                                                     alt="{{ $leader['position'] ?? 'Pimpinan HIMADIRA' }}"
                                                     width="400"
                                                     height="533"
                                                     loading="lazy"
                                                     class="photo-zoom h-full w-full object-cover object-top">
                                            </div>
                                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#001529]/90 via-[#001529]/50 to-transparent px-3.5 pt-10 pb-3.5 text-white">
                                                <p class="text-xs font-bold leading-snug sm:text-sm">{{ $leader['position'] ?? 'Pimpinan Inti' }}</p>
                                                @if (! empty($leader['name']) && strcasecmp((string) $leader['name'], (string) ($leader['position'] ?? '')) !== 0)
                                                    <p class="mt-0.5 text-[11px] text-slate-200">{{ $leader['name'] }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="overflow-hidden rounded-lg bg-[#001529]">
                            <img src="{{ asset('storage/himadira/teams/kabinet-hero-1.jpg') }}"
                                 alt="Keluarga Besar {{ $cabTitle }}"
                                 width="1616"
                                 height="1080"
                                 loading="lazy"
                                 class="aspect-[3/2] w-full object-contain">
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Section 3: Program Kerja & Event Terdekat (Featured Split + Agenda List on #F4F7FA) --}}
    <section class="border-y border-slate-200 bg-[#F4F7FA] py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" data-soa="fade-up">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Agenda Kegiatan</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Program Kerja dan Event Terdekat</h2>
                    <p class="mt-2 text-sm text-slate-600">Daftar langsung secara daring untuk memperoleh e-tiket QR kegiatan {{ $settings['org_name'] ?? 'HIMADIRA' }}.</p>
                </div>
                <a href="{{ route('portal.events') }}"
                   class="inline-flex min-h-[44px] items-center self-start border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A] sm:self-auto">
                    Lihat Semua Event
                </a>
            </div>

            @if ($featuredEvent)
                <div class="mt-10 grid gap-8 lg:grid-cols-12">
                    {{-- Left Featured Editorial Block --}}
                    <article data-soa="fade-right"
                             class="card-lift flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-7 sm:p-9 lg:col-span-6">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded bg-[#EDF4FA] px-2.5 py-1 text-xs font-bold text-[#005DA3]">
                                    {{ $featuredEvent['division_code'] ?? 'HIMADIRA' }}
                                </span>
                                <span class="text-xs font-bold {{ ($featuredEvent['ticket_price'] ?? 0) > 0 ? 'text-slate-900' : 'text-emerald-700' }}">
                                    {{ ($featuredEvent['ticket_price'] ?? 0) > 0 ? 'HTM Rp ' . number_format($featuredEvent['ticket_price'], 0, ',', '.') : 'Gratis' }}
                                </span>
                            </div>

                            <h3 class="mt-5 text-2xl font-extrabold leading-snug text-slate-900 sm:text-3xl">
                                {{ $featuredEvent['title'] }}
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                                {{ $featuredEvent['description'] }}
                            </p>

                            <dl class="mt-6 grid gap-3 border-t border-slate-200 pt-5 text-sm sm:grid-cols-3">
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">Jadwal</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $featuredEvent['start_label'] }} WIB</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">Lokasi</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $featuredEvent['location'] ?? 'Telkom University' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold text-slate-500">Kuota</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">
                                        {{ ($featuredEvent['quota'] ?? 0) > 0 ? $featuredEvent['remaining_quota'] . ' kursi tersisa' : 'Terbuka' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-8">
                            <a href="{{ route('portal.event.detail', $featuredEvent['slug']) }}"
                               class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-6 text-sm font-semibold text-white hover:bg-[#00447A] sm:w-auto">
                                Daftar Event
                            </a>
                        </div>
                    </article>

                    {{-- Right Typographic Schedule List --}}
                    <div class="flex flex-col justify-between lg:col-span-6" data-soa="fade-left" data-soa-delay="120">
                        @if (! empty($agendaEvents))
                            <div class="divide-y divide-slate-200 border-y border-slate-200">
                                @foreach ($agendaEvents as $event)
                                    <article class="flex flex-col justify-between gap-4 py-6 sm:flex-row sm:items-center">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                                <span class="font-bold text-[#005DA3]">{{ $event['division_code'] ?? 'HIMADIRA' }}</span>
                                                <span class="text-slate-400">·</span>
                                                <span class="font-medium text-slate-700">{{ $event['start_label'] }} WIB</span>
                                                <span class="text-slate-400">·</span>
                                                <span class="font-semibold {{ ($event['ticket_price'] ?? 0) > 0 ? 'text-slate-900' : 'text-emerald-700' }}">
                                                    {{ ($event['ticket_price'] ?? 0) > 0 ? 'HTM Rp ' . number_format($event['ticket_price'], 0, ',', '.') : 'Gratis' }}
                                                </span>
                                            </div>
                                            <h3 class="mt-1.5 text-lg font-bold text-slate-900">
                                                <a href="{{ route('portal.event.detail', $event['slug']) }}" class="hover:text-[#005DA3]">
                                                    {{ $event['title'] }}
                                                </a>
                                            </h3>
                                            <p class="mt-1 text-xs text-slate-600">
                                                {{ $event['location'] ?? 'Telkom University' }} ·
                                                {{ ($event['quota'] ?? 0) > 0 ? $event['remaining_quota'] . ' kursi tersisa' : 'Kuota terbuka' }}
                                            </p>
                                        </div>
                                        <a href="{{ route('portal.event.detail', $event['slug']) }}"
                                           class="btn-press inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                            Detail Event
                                        </a>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="flex h-full flex-col justify-between rounded-xl border border-slate-200 bg-white p-7">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Kalender Kegiatan</p>
                                    <h3 class="mt-2 text-xl font-bold text-slate-900">Pantau jadwal program kerja sepanjang periode</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                        Lihat tanggal pelaksanaan seluruh program kerja biro, departemen, dan rapat internal HIMADIRA secara terpadu di halaman kalender.
                                    </p>
                                </div>
                                <div class="mt-6">
                                    <a href="{{ route('portal.calendar') }}"
                                       class="btn-press inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                        Buka Kalender Proker
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-8 text-center" data-soa="fade-up">
                    <p class="text-base font-semibold text-slate-900">Belum ada event yang membuka pendaftaran saat ini.</p>
                    <p class="mt-1 text-sm text-slate-600">Jadwal program kerja mendatang tersedia di halaman kalender kegiatan.</p>
                    <a href="{{ route('portal.calendar') }}"
                       class="btn-press mt-5 inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Buka Kalender Kegiatan
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- Section 4: 3 Biro & 5 Departemen (Interactive Filterable Photographic Showcase) --}}
    <section class="bg-white py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 border-b border-slate-200 pb-4 md:flex-row md:items-end" data-soa="fade-up">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Struktur Kabinet</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ $biroCount }} Biro dan {{ $deptCount }} Departemen</h2>
                </div>

                <div class="flex items-center gap-6" role="tablist" aria-label="Filter unit kabinet">
                    <button type="button"
                            role="tab"
                            aria-selected="true"
                            data-unit-filter="all"
                            class="unit-filter-tab -mb-[17px] inline-flex min-h-[44px] items-center border-b-2 border-[#005DA3] px-1 text-sm font-semibold text-[#005DA3]">
                        Semua
                    </button>
                    <button type="button"
                            role="tab"
                            aria-selected="false"
                            data-unit-filter="biro"
                            class="unit-filter-tab -mb-[17px] inline-flex min-h-[44px] items-center border-b-2 border-transparent px-1 text-sm font-medium text-slate-600 hover:text-slate-900">
                        Biro
                    </button>
                    <button type="button"
                            role="tab"
                            aria-selected="false"
                            data-unit-filter="departemen"
                            class="unit-filter-tab -mb-[17px] inline-flex min-h-[44px] items-center border-b-2 border-transparent px-1 text-sm font-medium text-slate-600 hover:text-slate-900">
                        Departemen
                    </button>
                </div>
            </div>

            @if (! empty($unitDivisions))
                <div id="unit-showcase-grid" class="mt-8 grid gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($unitDivisions as $idx => $div)
                        @php
                            $unitType = strtolower((string) ($div['unit_type'] ?? 'departemen'));
                            $prokerCount = count($div['work_programs'] ?? []);
                            $delayMs = ($idx % 4) * 70;
                        @endphp
                        <a href="{{ route('portal.cabinet') }}#{{ $div['slug'] }}"
                           data-unit-card
                           data-unit-type="{{ $unitType }}"
                           data-soa="fade-up"
                           data-soa-delay="{{ $delayMs }}"
                           class="card-lift group block rounded-lg p-1.5 -m-1.5">
                            <div class="aspect-[4/3] w-full overflow-hidden rounded-lg bg-[#001529]">
                                @if (! empty($div['banner_photo']))
                                    <img src="{{ $resolveMediaUrl($div['banner_photo']) }}"
                                         alt="{{ $div['name'] }}"
                                         width="640"
                                         height="480"
                                         loading="lazy"
                                         class="photo-zoom h-full w-full object-contain">
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-[#001D36] px-4 text-center text-sm font-bold text-white">
                                        {{ $div['name'] }}
                                    </div>
                                @endif
                            </div>
                            <div class="mt-3 px-0.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#005DA3]">{{ ucfirst($unitType) }}</p>
                                <h3 class="mt-1 text-base font-bold text-slate-900 transition group-hover:text-[#005DA3]">
                                    {{ $div['name'] }}
                                </h3>
                                <p class="mt-1 text-xs text-slate-600">
                                    {{ $div['users_count'] ?? 0 }} pengurus · {{ $prokerCount }} proker
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
                <p id="unit-empty-filter" class="mt-8 hidden text-sm text-slate-600">
                    Tidak ada unit pada kategori yang dipilih.
                </p>
            @else
                <p class="mt-8 text-sm text-slate-600">Data biro dan departemen belum tersedia.</p>
            @endif

            <div class="mt-10" data-soa="fade-up">
                <a href="{{ route('portal.cabinet') }}"
                   class="inline-flex min-h-[44px] items-center border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A]">
                    Buka Direktori Lengkap Pengurus dan Proker
                </a>
            </div>
        </div>
    </section>

    {{-- Section 5: Open Recruitment Band (Solid #005DA3 Brand Band, ONLY shown if active Oprec exists) --}}
    @if (! empty($oprecList))
        <section class="bg-[#005DA3] py-16 text-white lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" data-soa="fade-up">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Rekrutmen Aktif</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-white">Open Recruitment HIMADIRA</h2>
                        <p class="mt-2 max-w-2xl text-sm text-sky-100">
                            Pendaftaran daring terbuka sesuai ketentuan masing-masing gelombang. Masuk menggunakan akun mahasiswa untuk melamar.
                        </p>
                    </div>
                    <a href="{{ route('portal.oprec.check') }}"
                       class="focus-ring-light inline-flex min-h-[44px] items-center self-start border-b-2 border-white/60 text-sm font-semibold text-white hover:border-white sm:self-auto">
                        Cek Status Kelulusan
                    </a>
                </div>

                <div class="mt-8 grid gap-5 {{ count($oprecList) > 1 ? 'lg:grid-cols-2' : '' }}">
                    @foreach ($oprecList as $oIdx => $oprec)
                        @php
                            $oprecType = strtolower((string) ($oprec['oprec_type'] ?? 'pengurus'));
                            $typeLabel = $oprecType === 'kepanitiaan' ? 'Oprec Kepanitiaan' : 'Oprec Pengurus';
                            $picStaff = $oprec['pic_user_name'] ?? $oprec['pic_staff_name'] ?? $oprec['pic_staff'] ?? null;
                            $picDivision = $oprec['pic_division_name'] ?? $oprec['pic_division'] ?? null;
                            $deadline = $oprec['end_date_label'] ?? $oprec['end_label'] ?? '-';
                            $rawAudience = (string) ($oprec['audience'] ?? $oprec['target_audience'] ?? 'semua_mahasiswa');
                            $audience = $oprec['audience_label']
                                ?? (in_array($rawAudience, ['khusus_pengurus', 'pengurus'], true)
                                    ? 'Khusus Pengurus'
                                    : 'Terbuka untuk Semua Mahasiswa');
                        @endphp
                        <div data-soa="fade-up"
                             data-soa-delay="{{ $oIdx * 100 }}"
                             class="card-lift flex flex-col justify-between gap-6 rounded-xl border border-white/20 bg-[#00447A] p-6 sm:p-7">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded bg-[#FACC15] px-2.5 py-1 font-bold text-[#001D36]">
                                        {{ $typeLabel }}
                                    </span>
                                    <span class="rounded border border-white/25 px-2.5 py-1 font-medium text-sky-100">
                                        {{ $audience }}
                                    </span>
                                </div>

                                <h3 class="mt-4 text-xl font-extrabold text-white">{{ $oprec['title'] }}</h3>

                                @if (! empty($oprec['description']))
                                    <p class="mt-2 text-sm leading-relaxed text-sky-100">{{ $oprec['description'] }}</p>
                                @endif

                                <div class="mt-4 space-y-1 text-xs text-sky-100">
                                    @if ($picStaff || $picDivision)
                                        <p>
                                            <span class="font-semibold text-white">PIC:</span>
                                            {{ $picStaff ?: 'Panitia Seleksi' }}{{ $picDivision ? ' (' . $picDivision . ')' : '' }}
                                        </p>
                                    @endif
                                    <p>
                                        <span class="font-semibold text-white">Batas pendaftaran:</span>
                                        {{ $deadline }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <a href="{{ route('portal.oprec', ['batch' => $oprec['id']]) }}"
                                   class="focus-ring-light btn-press inline-flex min-h-[44px] items-center justify-center rounded-lg bg-white px-5 text-sm font-bold text-[#005DA3] hover:bg-slate-100">
                                    Daftar Oprec
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Section 6: Dira Proud, Info Lomba & Berita Minfo (Editorial 2-Column Lead + List) --}}
    <section class="bg-white py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" data-soa="fade-up">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Publikasi Biro Minfo</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Dira Proud, Info Lomba, dan Berita Minfo</h2>
                    <p class="mt-2 text-sm text-slate-600">Dokumentasi kegiatan, informasi kompetisi mahasiswa, dan kabar resmi {{ $orgName }} Telkom University.</p>
                </div>
                <a href="{{ route('portal.posts') }}"
                   class="inline-flex min-h-[44px] items-center self-start border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A] sm:self-auto">
                    Lihat Semua Berita &rarr;
                </a>
            </div>

            @if ($leadPost)
                <div class="mt-10 grid gap-10 lg:grid-cols-12">
                    {{-- Lead Post --}}
                    <article class="group lg:col-span-7" data-soa="fade-right">
                        @if (! empty($leadPost['thumbnail']))
                            <a href="{{ route('portal.post', $leadPost['slug']) }}" class="block overflow-hidden rounded-xl bg-[#001529]">
                                <div class="parallax-frame" data-parallax="0.04" data-parallax-mode="frame">
                                    <img src="{{ $resolveMediaUrl($leadPost['thumbnail']) }}"
                                         alt="{{ $leadPost['title'] }}"
                                         width="1616"
                                         height="1080"
                                         loading="lazy"
                                         class="photo-zoom aspect-[3/2] w-full object-contain">
                                </div>
                            </a>
                        @endif
                        <div class="mt-5">
                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <span class="font-bold text-[#005DA3]">{{ $leadPost['category'] ?? 'Berita' }}</span>
                                @if (! empty($leadPost['published_label']))
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $leadPost['published_label'] }}</span>
                                @endif
                            </div>
                            <h3 class="mt-2 text-2xl font-extrabold leading-snug text-slate-900">
                                <a href="{{ route('portal.post', $leadPost['slug']) }}" class="hover:text-[#005DA3]">
                                    {{ $leadPost['title'] }}
                                </a>
                            </h3>
                            <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                                {{ strip_tags((string) ($leadPost['content'] ?? '')) }}
                            </p>
                            <a href="{{ route('portal.post', $leadPost['slug']) }}"
                               class="mt-4 inline-flex min-h-[44px] items-center border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A]">
                                Baca Selengkapnya
                            </a>
                        </div>
                    </article>

                    {{-- Secondary Stacked List --}}
                    <div class="lg:col-span-5" data-soa="fade-left" data-soa-delay="120">
                        @if (! empty($secondaryPosts))
                            <div class="divide-y divide-slate-200 border-t border-slate-200">
                                @foreach ($secondaryPosts as $post)
                                    <article class="group flex gap-4 py-5">
                                        @if (! empty($post['thumbnail']))
                                            <a href="{{ route('portal.post', $post['slug']) }}" class="h-24 w-28 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                                <img src="{{ $resolveMediaUrl($post['thumbnail']) }}"
                                                     alt="{{ $post['title'] }}"
                                                     width="224"
                                                     height="192"
                                                     loading="lazy"
                                                     class="photo-zoom h-full w-full object-cover object-center">
                                            </a>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                                <span class="font-bold text-[#005DA3]">{{ $post['category'] ?? 'Berita' }}</span>
                                                @if (! empty($post['published_label']))
                                                    <span aria-hidden="true">·</span>
                                                    <span>{{ $post['published_label'] }}</span>
                                                @endif
                                            </div>
                                            <h3 class="mt-1 text-base font-bold leading-snug text-slate-900">
                                                <a href="{{ route('portal.post', $post['slug']) }}" class="hover:text-[#005DA3]">
                                                    {{ $post['title'] }}
                                                </a>
                                            </h3>
                                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                                {{ strip_tags((string) ($post['content'] ?? '')) }}
                                            </p>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-6">
                                <p class="text-sm font-semibold text-slate-900">Punya prestasi atau informasi lomba?</p>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                    Kirimkan aspirasi, masukan, atau pengajuan publikasi prestasi mahasiswa D3 RPLA melalui layanan Lapor Dira.
                                </p>
                                <a href="{{ route('portal.aspirations') }}"
                                   class="btn-press mt-4 inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                    Buka Lapor Dira
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="mt-8 rounded-xl border border-slate-200 bg-[#F4F7FA] p-8 text-center" data-soa="fade-up">
                    <p class="text-sm font-semibold text-slate-900">Belum ada berita atau publikasi yang diterbitkan.</p>
                    <p class="mt-1 text-xs text-slate-600">Pantau kembali secara berkala untuk kabar terbaru dari Biro Minfo HIMADIRA.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- Section 7: Galeri Dokumentasi 1 Periode --}}
    @if (! empty($featuredGalleries))
        <section class="border-t border-slate-200 bg-[#F4F7FA] py-16 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" data-soa="fade-up">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Arsip Visual 1 Periode</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Galeri Dokumentasi {{ $settings['org_name'] ?? 'HIMADIRA' }}</h2>
                        <p class="mt-2 text-sm text-slate-600">Kumpulan album foto resmi kepengurusan dan kegiatan {{ $cabTitle }}.</p>
                    </div>
                    <a href="{{ route('portal.galleries') }}"
                       class="inline-flex min-h-[44px] items-center self-start border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A] sm:self-auto">
                        Lihat Semua Galeri
                    </a>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredGalleries as $gIdx => $album)
                        <a href="{{ route('portal.gallery.detail', $album['slug']) }}"
                           data-soa="fade-up"
                           data-soa-delay="{{ $gIdx * 80 }}"
                           class="card-lift group block overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#001529]">
                                <img src="{{ $resolveMediaUrl($album['cover_image'] ?? null) }}"
                                     alt="{{ $album['title'] }}"
                                     width="640"
                                     height="480"
                                     loading="lazy"
                                     class="photo-zoom h-full w-full object-contain">
                                <span class="absolute top-3 right-3 rounded bg-[#001529]/85 px-2.5 py-0.5 text-xs font-bold text-white">
                                    {{ (int) ($album['photos_count'] ?? 1) }} Foto
                                </span>
                            </div>
                            <div class="p-5">
                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                    <span class="font-bold text-[#005DA3]">{{ $album['category'] ?? 'Dokumentasi' }}</span>
                                    @if (! empty($album['event_date_label']))
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $album['event_date_label'] }}</span>
                                    @endif
                                </div>
                                <h3 class="mt-1.5 text-base font-bold leading-snug text-slate-900 group-hover:text-[#005DA3]">
                                    {{ $album['title'] }}
                                </h3>
                                @if (! empty($album['location']))
                                    <p class="mt-1 text-xs text-slate-600">{{ $album['location'] }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Hero Background Carousel with Ken Burns Restart & Pause Sync
        const slidesData = @json($slides);
        const heroSection = document.getElementById('hero-carousel');
        if (heroSection && Array.isArray(slidesData) && slidesData.length > 1) {
            const titleEl = document.getElementById('hero-slide-title');
            const subtitleEl = document.getElementById('hero-slide-subtitle');
            const ctaEl = document.getElementById('hero-slide-cta');
            const counterEl = document.getElementById('hero-slide-counter');
            const prevBtn = document.getElementById('hero-prev-btn');
            const nextBtn = document.getElementById('hero-next-btn');
            const pauseBtn = document.getElementById('hero-pause-btn');
            const iconPause = document.getElementById('hero-icon-pause');
            const iconPlay = document.getElementById('hero-icon-play');
            const imgLayers = Array.from(heroSection.querySelectorAll('[data-hero-img]'));
            const dotBtns = Array.from(heroSection.querySelectorAll('[data-hero-dot]'));
            const barEls = Array.from(heroSection.querySelectorAll('[data-hero-bar]'));

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const SLIDE_INTERVAL_MS = 5500;
            const fallbackSlideTitle = @json($cabTitle);
            const total = slidesData.length;
            let activeIndex = 0;
            let userPaused = prefersReduced;
            let hoverPaused = false;
            let focusPaused = false;
            let timerId = null;

            function isAutoPaused() {
                return userPaused || hoverPaused || focusPaused;
            }

            function pad2(n) {
                return String(n).padStart(2, '0');
            }

            function renderSlide(index) {
                activeIndex = ((index % total) + total) % total;
                const slide = slidesData[activeIndex] || {};

                imgLayers.forEach(function (img, idx) {
                    const isCurrent = idx === activeIndex;
                    img.classList.toggle('opacity-100', isCurrent);
                    img.classList.toggle('opacity-0', !isCurrent);
                    img.classList.remove('is-active-slide');
                    if (isCurrent) {
                        void img.offsetWidth;
                        img.classList.add('is-active-slide');
                    }
                });

                dotBtns.forEach(function (btn, idx) {
                    btn.setAttribute('aria-selected', idx === activeIndex ? 'true' : 'false');
                });

                const pausedNow = isAutoPaused();
                barEls.forEach(function (bar, idx) {
                    bar.style.transition = 'none';
                    if (idx === activeIndex) {
                        bar.classList.remove('bg-white');
                        bar.classList.add('bg-[#FACC15]');
                        bar.style.width = pausedNow ? '100%' : '0%';
                        if (!pausedNow) {
                            void bar.offsetWidth;
                            bar.style.transition = 'width ' + SLIDE_INTERVAL_MS + 'ms linear';
                            bar.style.width = '100%';
                        }
                    } else {
                        bar.classList.remove('bg-[#FACC15]');
                        bar.classList.add('bg-white');
                        bar.style.width = idx < activeIndex ? '100%' : '0%';
                    }
                });

                if (titleEl) titleEl.textContent = slide.title || fallbackSlideTitle;
                if (subtitleEl) subtitleEl.textContent = slide.subtitle || '';
                if (ctaEl) {
                    ctaEl.textContent = slide.cta_label || 'Lihat Profil Kabinet';
                    ctaEl.setAttribute('href', slide.cta_url || '{{ route('portal.cabinet') }}');
                }
                if (counterEl) {
                    counterEl.textContent = pad2(activeIndex + 1) + ' / ' + pad2(total);
                }
            }

            function syncPauseUi() {
                heroSection.classList.toggle('hero-carousel-paused', isAutoPaused());
                if (!pauseBtn) return;
                pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
                pauseBtn.setAttribute('aria-label', userPaused ? 'Putar pergantian slide otomatis' : 'Jeda pergantian slide otomatis');
                iconPause?.classList.toggle('hidden', userPaused);
                iconPlay?.classList.toggle('hidden', !userPaused);
            }

            function stopTimer() {
                if (timerId) {
                    clearInterval(timerId);
                    timerId = null;
                }
            }

            function startTimer() {
                stopTimer();
                syncPauseUi();
                const activeBar = barEls[activeIndex];
                if (isAutoPaused()) {
                    if (activeBar) {
                        activeBar.style.transition = 'none';
                        activeBar.style.width = '100%';
                    }
                    return;
                }
                if (activeBar) {
                    activeBar.style.transition = 'none';
                    activeBar.style.width = '0%';
                    void activeBar.offsetWidth;
                    activeBar.style.transition = 'width ' + SLIDE_INTERVAL_MS + 'ms linear';
                    activeBar.style.width = '100%';
                }
                timerId = setInterval(function () {
                    renderSlide(activeIndex + 1);
                }, SLIDE_INTERVAL_MS);
            }

            heroSection.addEventListener('mouseenter', function () {
                hoverPaused = true;
                startTimer();
            });

            heroSection.addEventListener('mouseleave', function () {
                hoverPaused = false;
                startTimer();
            });

            heroSection.addEventListener('focusin', function () {
                focusPaused = true;
                startTimer();
            });

            heroSection.addEventListener('focusout', function (e) {
                if (!heroSection.contains(e.relatedTarget)) {
                    focusPaused = false;
                    startTimer();
                }
            });

            prevBtn?.addEventListener('click', function () {
                renderSlide(activeIndex - 1);
                startTimer();
            });

            nextBtn?.addEventListener('click', function () {
                renderSlide(activeIndex + 1);
                startTimer();
            });

            pauseBtn?.addEventListener('click', function () {
                userPaused = !userPaused;
                if (userPaused) {
                    stopTimer();
                    syncPauseUi();
                    const activeBar = barEls[activeIndex];
                    if (activeBar) {
                        activeBar.style.transition = 'none';
                        activeBar.style.width = '100%';
                    }
                } else {
                    startTimer();
                }
            });

            dotBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const idx = Number(btn.getAttribute('data-hero-dot') || 0);
                    renderSlide(idx);
                    startTimer();
                });
            });

            syncPauseUi();
            startTimer();

            // Bersihkan interval carousel saat berpindah halaman via SPA router
            if (Array.isArray(window.__simdiraCleanups)) {
                window.__simdiraCleanups.push(stopTimer);
            }
        }

        // 2. Unit Filter Tabs (Semua / Biro / Departemen)
        const filterTabs = Array.from(document.querySelectorAll('.unit-filter-tab'));
        const unitCards = Array.from(document.querySelectorAll('[data-unit-card]'));
        const emptyFilterEl = document.getElementById('unit-empty-filter');

        filterTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const selected = tab.getAttribute('data-unit-filter') || 'all';

                filterTabs.forEach(function (btn) {
                    const isActive = btn === tab;
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    btn.classList.toggle('border-[#005DA3]', isActive);
                    btn.classList.toggle('text-[#005DA3]', isActive);
                    btn.classList.toggle('font-semibold', isActive);
                    btn.classList.toggle('border-transparent', !isActive);
                    btn.classList.toggle('text-slate-600', !isActive);
                    btn.classList.toggle('font-medium', !isActive);
                });

                let visibleCount = 0;
                unitCards.forEach(function (card) {
                    const type = card.getAttribute('data-unit-type') || '';
                    const match = selected === 'all' || type === selected;
                    card.classList.toggle('hidden', !match);
                    if (match) {
                        card.classList.add('is-visible');
                        visibleCount++;
                    }
                });

                if (emptyFilterEl) {
                    emptyFilterEl.classList.toggle('hidden', visibleCount > 0);
                }
            });
        });
    })();
</script>
@endpush
