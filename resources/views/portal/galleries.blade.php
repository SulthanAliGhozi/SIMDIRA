@extends('layouts.portal')

@section('title', 'Galeri Dokumentasi · SIMDIRA HIMADIRA')

@section('content')
    @php
        $resolveMediaUrl = static function (?string $path): string {
            $value = trim((string) $path);
            if ($value === '') {
                return asset('storage/himadira/teams/kabinet-hero-1.jpg');
            }
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '/')) {
                return $value;
            }
            return asset('storage/' . ltrim($value, '/'));
        };

        $allCategories = array_values(array_unique(array_merge(['Semua'], $categories ?? [])));
    @endphp

    {{-- Header Editorial Galeri 1 Periode --}}
    <section class="bg-[#001529] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#0077CC] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="flex flex-col justify-between gap-8 lg:flex-row lg:items-end">
                <div class="max-w-2xl" data-soa="fade-up">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Arsip Visual 1 Periode</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Galeri Dokumentasi {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-200 sm:text-base">
                        Dokumentasi resmi seluruh kegiatan, program kerja, rapat, dan momen kebersamaan {{ $cabinet['name'] ?? 'HIMADIRA' }} selama satu periode kepengurusan.
                    </p>
                </div>

                <div class="flex items-center gap-6 border-t border-white/15 pt-5 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8" data-soa="fade-up" data-soa-delay="100">
                    <div>
                        <p class="text-2xl font-extrabold text-white tabular-nums" data-count-up="{{ (int) ($stats['total_albums'] ?? 0) }}">{{ (int) ($stats['total_albums'] ?? 0) }}</p>
                        <p class="text-xs font-medium text-slate-300">Album Kegiatan</p>
                    </div>
                    <div class="h-8 w-px bg-white/15" aria-hidden="true"></div>
                    <div>
                        <p class="text-2xl font-extrabold text-white tabular-nums" data-count-up="{{ (int) ($stats['total_photos'] ?? 0) }}">{{ (int) ($stats['total_photos'] ?? 0) }}</p>
                        <p class="text-xs font-medium text-slate-300">Total Foto</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter Bar & Search --}}
    <section class="border-b border-slate-200 bg-[#F4F7FA]">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Filter kategori galeri">
                @foreach ($allCategories as $cat)
                    @php
                        $isSelected = ($activeCategory === $cat) || ($cat === 'Semua' && empty($activeCategory));
                        $url = $cat === 'Semua'
                            ? route('portal.galleries', array_filter(['search' => $searchQuery]))
                            : route('portal.galleries', array_filter(['category' => $cat, 'search' => $searchQuery]));
                    @endphp
                    <a href="{{ $url }}"
                       class="btn-press inline-flex min-h-[40px] items-center rounded-lg px-3.5 text-sm font-semibold transition {{ $isSelected ? 'bg-[#005DA3] text-white' : 'border border-slate-300 bg-white text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('portal.galleries') }}" class="flex w-full items-center gap-2 lg:w-auto">
                @if (! empty($activeCategory) && $activeCategory !== 'Semua')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <label for="gallery-search" class="sr-only">Cari dokumentasi kegiatan</label>
                <input id="gallery-search"
                       type="search"
                       name="search"
                       value="{{ $searchQuery }}"
                       placeholder="Cari kegiatan atau lokasi..."
                       class="min-h-[40px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3] lg:w-64">
                <button type="submit"
                        class="btn-press inline-flex min-h-[40px] shrink-0 items-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                    Cari
                </button>
                @if ($searchQuery !== '' || (! empty($activeCategory) && $activeCategory !== 'Semua'))
                    <a href="{{ route('portal.galleries') }}"
                       class="inline-flex min-h-[40px] shrink-0 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </section>

    {{-- Grid Album Dokumentasi --}}
    <section class="bg-white py-12 lg:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (! empty($galleries))
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($galleries as $idx => $album)
                        @php $delayMs = ($idx % 3) * 80; @endphp
                        <article data-soa="fade-up"
                                 data-soa-delay="{{ $delayMs }}"
                                 class="card-lift group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <a href="{{ route('portal.gallery.detail', $album['slug']) }}"
                               class="relative block aspect-[4/3] w-full overflow-hidden bg-[#001529]">
                                <img src="{{ $resolveMediaUrl($album['cover_image'] ?? null) }}"
                                     alt="{{ $album['title'] }}"
                                     width="800"
                                     height="600"
                                     loading="lazy"
                                     class="photo-zoom h-full w-full object-contain">
                                <span class="absolute top-3 right-3 rounded-md bg-[#001529]/85 px-2.5 py-1 text-xs font-bold text-white backdrop-blur-xs">
                                    {{ (int) ($album['photos_count'] ?? 1) }} Foto
                                </span>
                            </a>

                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                        <span class="rounded bg-[#EDF4FA] px-2 py-0.5 font-bold text-[#005DA3]">
                                            {{ $album['category'] ?? 'Kegiatan' }}
                                        </span>
                                        @if (! empty($album['event_date_label']))
                                            <span aria-hidden="true">·</span>
                                            <span>{{ $album['event_date_label'] }}</span>
                                        @endif
                                    </div>

                                    <h2 class="mt-2.5 text-lg font-extrabold leading-snug text-slate-900">
                                        <a href="{{ route('portal.gallery.detail', $album['slug']) }}" class="hover:text-[#005DA3]">
                                            {{ $album['title'] }}
                                        </a>
                                    </h2>

                                    @if (! empty($album['description']))
                                        <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600">
                                            {{ $album['description'] }}
                                        </p>
                                    @endif

                                    <div class="mt-3 space-y-1 text-xs text-slate-500">
                                        @if (! empty($album['division_name']))
                                            <p><span class="font-semibold text-slate-700">Unit:</span> {{ $album['division_name'] }}</p>
                                        @endif
                                        @if (! empty($album['location']))
                                            <p><span class="font-semibold text-slate-700">Lokasi:</span> {{ $album['location'] }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                    <a href="{{ route('portal.gallery.detail', $album['slug']) }}"
                                       class="inline-flex min-h-[38px] items-center border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A]">
                                        Lihat Album
                                    </a>

                                    @if (! empty($album['google_drive_url']))
                                        <a href="{{ $album['google_drive_url'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex min-h-[36px] items-center rounded-md border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                            Google Drive
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-10 text-center" data-soa="fade-up">
                    <p class="text-base font-bold text-slate-900">Belum ada album dokumentasi pada filter ini.</p>
                    <p class="mt-1 text-sm text-slate-600">Coba pilih kategori lain atau hapus kata kunci pencarian.</p>
                    <a href="{{ route('portal.galleries') }}"
                       class="btn-press mt-5 inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Tampilkan Semua Dokumentasi
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
