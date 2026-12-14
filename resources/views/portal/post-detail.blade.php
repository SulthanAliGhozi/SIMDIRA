@extends('layouts.portal')

@section('title', $post['title'] . ' · SIMDIRA')

@section('content')
    @php
        $thumbRaw = trim((string) ($post['thumbnail'] ?? ''));
        $thumbUrl = $thumbRaw !== ''
            ? ((str_starts_with($thumbRaw, 'http://') || str_starts_with($thumbRaw, 'https://') || str_starts_with($thumbRaw, '/'))
                ? $thumbRaw
                : asset('storage/' . ltrim($thumbRaw, '/')))
            : '';
    @endphp
    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('portal.posts') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#005DA3] hover:underline">
                &larr; Kembali ke Berita &amp; Publikasi
            </a>
            <button type="button"
                    id="share-post-btn"
                    class="btn-press inline-flex min-h-[38px] items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                </svg>
                <span>Bagikan Berita</span>
            </button>
        </div>

        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xs">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span class="rounded bg-[#EDF4FA] px-2.5 py-0.5 font-bold text-[#005DA3]">{{ $post['category'] ?? 'Berita' }}</span>
                @if (! empty($post['published_label']))
                    <span>·</span>
                    <span>{{ $post['published_label'] }}</span>
                @endif
                @if (! empty($post['author_name']))
                    <span>·</span>
                    <span>Oleh {{ $post['author_name'] }}</span>
                @endif
            </div>
            <h1 class="mt-3 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $post['title'] }}</h1>
            @if ($thumbUrl !== '')
                <div class="mt-6 overflow-hidden rounded-xl bg-[#001529]">
                    <img src="{{ $thumbUrl }}"
                         alt="{{ $post['title'] }}"
                         class="aspect-[3/2] w-full object-contain">
                </div>
            @endif
            <div class="mt-6 whitespace-pre-line text-sm leading-relaxed text-slate-700 sm:text-base">
                {{ $post['content'] }}
            </div>
        </div>
    </article>

    @push('scripts')
        <script>
            (function () {
                const btn = document.getElementById('share-post-btn');
                if (!btn) return;
                const labelEl = btn.querySelector('span');
                btn.addEventListener('click', async function () {
                    const shareData = { title: document.title, url: window.location.href };
                    if (navigator.share) {
                        try { await navigator.share(shareData); return; } catch (e) {}
                    }
                    if (navigator.clipboard) {
                        try {
                            await navigator.clipboard.writeText(window.location.href);
                            if (labelEl) {
                                const prev = labelEl.textContent;
                                labelEl.textContent = 'Tautan Disalin';
                                setTimeout(function () { labelEl.textContent = prev; }, 1800);
                            }
                        } catch (e) {}
                    }
                });
            })();
        </script>
    @endpush
@endsection
