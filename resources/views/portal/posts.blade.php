@extends('layouts.portal')

@section('title', 'Berita & Publikasi · SIMDIRA HIMADIRA')

@section('content')
    @php
        $resolveMediaUrl = static function (?string $path): string {
            $value = trim((string) $path);
            if ($value === '') {
                return '';
            }
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '/')) {
                return $value;
            }
            return asset('storage/' . ltrim($value, '/'));
        };

        $orgName = \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA');
        $allCategories = array_values(array_unique(array_merge(['Semua'], $categories ?? [])));
    @endphp

    {{-- Header Editorial Berita & Publikasi --}}
    <section class="bg-[#001D36] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="max-w-2xl" data-soa="fade-up">
                <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Publikasi Biro Minfo</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Berita, Dira Proud, &amp; Info Lomba {{ $orgName }}
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-200 sm:text-base">
                    Kabar resmi himpunan, apresiasi prestasi mahasiswa D3 RPLA, serta informasi kompetisi dan beasiswa terbaru.
                </p>
            </div>
        </div>
    </section>

    {{-- Filter & Search Bar --}}
    <section class="border-b border-slate-200 bg-[#F4F7FA]">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Filter kategori berita">
                @foreach ($allCategories as $cat)
                    @php
                        $isSelected = ($activeCategory === $cat) || ($cat === 'Semua' && empty($activeCategory));
                        $url = $cat === 'Semua'
                            ? route('portal.posts', array_filter(['search' => $searchQuery]))
                            : route('portal.posts', array_filter(['category' => $cat, 'search' => $searchQuery]));
                    @endphp
                    <a href="{{ $url }}"
                       class="btn-press inline-flex min-h-[40px] items-center rounded-lg px-3.5 text-sm font-semibold transition {{ $isSelected ? 'bg-[#005DA3] text-white' : 'border border-slate-300 bg-white text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('portal.posts') }}" class="flex w-full items-center gap-2 lg:w-auto">
                @if (! empty($activeCategory) && $activeCategory !== 'Semua')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <label for="posts-search" class="sr-only">Cari berita atau publikasi</label>
                <input id="posts-search"
                       type="search"
                       name="search"
                       value="{{ $searchQuery }}"
                       placeholder="Cari judul atau topik..."
                       class="min-h-[40px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3] lg:w-64">
                <button type="submit"
                        class="btn-press inline-flex min-h-[40px] shrink-0 items-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                    Cari
                </button>
                @if ($searchQuery !== '' || (! empty($activeCategory) && $activeCategory !== 'Semua'))
                    <a href="{{ route('portal.posts') }}"
                       class="inline-flex min-h-[40px] shrink-0 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </section>

    {{-- Grid Berita --}}
    <section class="bg-white py-12 lg:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (! empty($posts))
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $idx => $post)
                        @php $thumb = $resolveMediaUrl($post['thumbnail'] ?? null); @endphp
                        <article data-soa="fade-up"
                                 data-soa-delay="{{ ($idx % 3) * 70 }}"
                                 class="card-lift group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">
                            @if ($thumb !== '')
                                <a href="{{ route('portal.post', $post['slug']) }}" class="block aspect-[16/10] w-full overflow-hidden bg-[#001529]">
                                    <img src="{{ $thumb }}"
                                         alt="{{ $post['title'] }}"
                                         loading="lazy"
                                         class="photo-zoom h-full w-full object-cover">
                                </a>
                            @else
                                <a href="{{ route('portal.post', $post['slug']) }}" class="flex aspect-[16/10] w-full items-center justify-center bg-[#001D36] px-6 text-center">
                                    <span class="text-sm font-extrabold uppercase tracking-wider text-[#FACC15]">{{ $post['category'] ?? 'Publikasi' }}</span>
                                </a>
                            @endif

                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span class="rounded bg-[#EDF4FA] px-2 py-0.5 font-bold text-[#005DA3]">{{ $post['category'] ?? 'Berita' }}</span>
                                        @if (! empty($post['published_label']))
                                            <span aria-hidden="true">·</span>
                                            <span>{{ $post['published_label'] }}</span>
                                        @endif
                                    </div>
                                    <h2 class="mt-2.5 text-lg font-extrabold leading-snug text-slate-900">
                                        <a href="{{ route('portal.post', $post['slug']) }}" class="hover:text-[#005DA3]">
                                            {{ $post['title'] }}
                                        </a>
                                    </h2>
                                    <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                        {{ strip_tags((string) ($post['content'] ?? '')) }}
                                    </p>
                                </div>

                                <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                                    <span class="text-slate-500">{{ ! empty($post['author_name']) ? 'Oleh ' . $post['author_name'] : 'Biro Minfo ' . $orgName }}</span>
                                    <a href="{{ route('portal.post', $post['slug']) }}" class="font-semibold text-[#005DA3] hover:underline">
                                        Baca &rarr;
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-10 text-center">
                    <p class="text-base font-bold text-slate-900">Belum ada berita yang sesuai dengan pencarian Anda.</p>
                    <p class="mt-1 text-sm text-slate-600">Coba kata kunci lain atau tampilkan semua kategori publikasi.</p>
                    <a href="{{ route('portal.posts') }}"
                       class="btn-press mt-5 inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Tampilkan Semua Berita
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
