@extends('layouts.portal')

@section('title', ($gallery['title'] ?? 'Detail Galeri') . ' · SIMDIRA HIMADIRA')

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

        $photos = array_values(array_map($resolveMediaUrl, $gallery['photos'] ?? []));
        $photoCount = count($photos);
    @endphp

    {{-- Album Header --}}
    <section class="bg-[#001529] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#0077CC] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <a href="{{ route('portal.galleries') }}"
               class="focus-ring-light inline-flex min-h-[36px] items-center gap-1.5 text-sm font-semibold text-sky-200 hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Galeri Dokumentasi
            </a>

            <div class="mt-4 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded bg-[#FACC15] px-2.5 py-1 font-bold text-[#001529]">
                            {{ $gallery['category'] ?? 'Dokumentasi' }}
                        </span>
                        @if (! empty($gallery['division_name']))
                            <span class="rounded border border-white/25 px-2.5 py-1 font-medium text-sky-100">
                                {{ $gallery['division_name'] }}
                            </span>
                        @endif
                        <span class="rounded border border-white/25 px-2.5 py-1 font-medium text-sky-100">
                            {{ $photoCount }} Foto
                        </span>
                    </div>

                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        {{ $gallery['title'] }}
                    </h1>

                    @if (! empty($gallery['description']))
                        <p class="mt-3 text-sm leading-relaxed text-slate-200 sm:text-base">
                            {{ $gallery['description'] }}
                        </p>
                    @endif

                    <dl class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-300">
                        @if (! empty($gallery['event_date_label']))
                            <div><span class="font-semibold text-white">Tanggal:</span> {{ $gallery['event_date_label'] }}</div>
                        @endif
                        @if (! empty($gallery['location']))
                            <div><span class="font-semibold text-white">Lokasi:</span> {{ $gallery['location'] }}</div>
                        @endif
                        @if (! empty($gallery['photographer']))
                            <div><span class="font-semibold text-white">Dokumentasi:</span> {{ $gallery['photographer'] }}</div>
                        @endif
                    </dl>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if (! empty($gallery['event_slug']))
                        <a href="{{ route('portal.event.detail', $gallery['event_slug']) }}"
                           class="focus-ring-light btn-press inline-flex min-h-[44px] items-center rounded-lg border border-white/40 bg-white/10 px-4 text-sm font-semibold text-white hover:bg-white/20">
                            Lihat Detail Event
                        </a>
                    @endif
                    @if (! empty($gallery['google_drive_url']))
                        <a href="{{ $gallery['google_drive_url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="focus-ring-light btn-press inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Buka Folder Google Drive Full HD
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Photo Grid (Uncropped object-contain + Click for Lightbox) --}}
    <section class="bg-white py-12 lg:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex items-center justify-between">
                <p class="text-sm text-slate-600">Klik foto mana saja untuk melihat ukuran penuh.</p>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $photoCount }} Foto Tersedia</span>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($photos as $idx => $photoUrl)
                    <button type="button"
                            data-lightbox-open="{{ $idx }}"
                            data-soa="fade-up"
                            data-soa-delay="{{ ($idx % 3) * 60 }}"
                            aria-label="Buka foto {{ $idx + 1 }} dari {{ $photoCount }} dalam tampilan penuh"
                            class="card-lift group relative block overflow-hidden rounded-xl border border-slate-200 bg-[#001529] text-left">
                        <div class="aspect-[4/3] w-full overflow-hidden">
                            <img src="{{ $photoUrl }}"
                                 alt="{{ $gallery['title'] }} - Foto {{ $idx + 1 }}"
                                 loading="lazy"
                                 class="photo-zoom h-full w-full object-contain">
                        </div>
                        <span class="absolute right-3 bottom-3 rounded bg-[#001529]/80 px-2 py-0.5 text-[11px] font-semibold text-white">
                            {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $photoCount, 2, '0', STR_PAD_LEFT) }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Related Albums --}}
    @if (! empty($related))
        <section class="border-t border-slate-200 bg-[#F4F7FA] py-12 lg:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Dokumentasi Lainnya</p>
                        <h2 class="mt-1 text-2xl font-extrabold text-slate-900">Album Periode {{ \App\Models\Cabinet::active()?->short_name ?? 'Kabinet Aktif' }}</h2>
                    </div>
                    <a href="{{ route('portal.galleries') }}"
                       class="inline-flex min-h-[40px] items-center border-b-2 border-[#005DA3] text-sm font-semibold text-[#005DA3] hover:text-[#00447A]">
                        Semua Galeri
                    </a>
                </div>

                <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $item)
                        <a href="{{ route('portal.gallery.detail', $item['slug']) }}"
                           class="card-lift group block overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#001529]">
                                <img src="{{ $resolveMediaUrl($item['cover_image'] ?? null) }}"
                                     alt="{{ $item['title'] }}"
                                     loading="lazy"
                                     class="photo-zoom h-full w-full object-contain">
                                <span class="absolute top-3 right-3 rounded bg-[#001529]/85 px-2 py-0.5 text-xs font-bold text-white">
                                    {{ (int) ($item['photos_count'] ?? 1) }} Foto
                                </span>
                            </div>
                            <div class="p-4">
                                <p class="text-xs font-bold text-[#005DA3]">{{ $item['category'] ?? 'Kegiatan' }}</p>
                                <h3 class="mt-1 text-base font-bold text-slate-900 group-hover:text-[#005DA3]">
                                    {{ $item['title'] }}
                                </h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Fullscreen Lightbox Modal --}}
    <div id="gallery-lightbox"
         role="dialog"
         aria-modal="true"
         aria-label="Tampilan foto layar penuh"
         class="fixed inset-0 z-[70] hidden flex-col items-center justify-center bg-[#000D1A]/95 p-4 text-white">
        <div class="mb-3 flex w-full max-w-6xl items-center justify-between gap-4">
            <span id="lightbox-counter" class="text-sm font-bold tracking-wider text-slate-200 tabular-nums">01 / 01</span>
            <div class="flex items-center gap-2">
                <a id="lightbox-download"
                   href="#"
                   download
                   class="focus-ring-light inline-flex min-h-[40px] items-center rounded-lg border border-white/30 bg-white/10 px-3.5 text-xs font-semibold text-white hover:bg-white/20">
                    Unduh Foto
                </a>
                <button type="button"
                        id="lightbox-close"
                        aria-label="Tutup tampilan penuh"
                        class="focus-ring-light inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border border-white/30 bg-white/10 text-white hover:bg-white/20">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6l-12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="relative flex w-full max-w-6xl flex-1 items-center justify-center">
            @if ($photoCount > 1)
                <button type="button"
                        id="lightbox-prev"
                        aria-label="Foto sebelumnya"
                        class="focus-ring-light absolute left-2 z-10 inline-flex min-h-[46px] min-w-[46px] items-center justify-center rounded-full border border-white/30 bg-[#001529]/80 text-white hover:bg-white/20">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
            @endif

            <img id="lightbox-img"
                 src=""
                 alt="{{ $gallery['title'] }}"
                 class="max-h-[82vh] max-w-full rounded-lg object-contain shadow-2xl">

            @if ($photoCount > 1)
                <button type="button"
                        id="lightbox-next"
                        aria-label="Foto berikutnya"
                        class="focus-ring-light absolute right-2 z-10 inline-flex min-h-[46px] min-w-[46px] items-center justify-center rounded-full border border-white/30 bg-[#001529]/80 text-white hover:bg-white/20">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const photos = @json($photos);
        const modal = document.getElementById('gallery-lightbox');
        const imgEl = document.getElementById('lightbox-img');
        const counterEl = document.getElementById('lightbox-counter');
        const downloadEl = document.getElementById('lightbox-download');
        const closeBtn = document.getElementById('lightbox-close');
        const prevBtn = document.getElementById('lightbox-prev');
        const nextBtn = document.getElementById('lightbox-next');

        if (!modal || !imgEl || !Array.isArray(photos) || photos.length === 0) return;

        let current = 0;

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function showPhoto(index) {
            current = ((index % photos.length) + photos.length) % photos.length;
            const url = photos[current];
            imgEl.src = url;
            if (downloadEl) downloadEl.href = url;
            if (counterEl) counterEl.textContent = pad2(current + 1) + ' / ' + pad2(photos.length);
        }

        function openLightbox(index) {
            showPhoto(index);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            closeBtn?.focus();
        }

        function closeLightbox() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('[data-lightbox-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const idx = Number(btn.getAttribute('data-lightbox-open') || 0);
                openLightbox(idx);
            });
        });

        closeBtn?.addEventListener('click', closeLightbox);
        prevBtn?.addEventListener('click', function () { showPhoto(current - 1); });
        nextBtn?.addEventListener('click', function () { showPhoto(current + 1); });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeLightbox();
        });

        function handleKeydown(e) {
            if (modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') showPhoto(current - 1);
            if (e.key === 'ArrowRight') showPhoto(current + 1);
        }

        document.addEventListener('keydown', handleKeydown);

        if (Array.isArray(window.__simdiraCleanups)) {
            window.__simdiraCleanups.push(function () {
                document.removeEventListener('keydown', handleKeydown);
                document.body.style.overflow = '';
            });
        }
    })();
</script>
@endpush
