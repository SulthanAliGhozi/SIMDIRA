@extends('layouts.portal')

@section('title', 'Event & Program Kerja · SIMDIRA')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Program Kerja &amp; Kegiatan</p>
                <h1 class="mt-1 text-3xl font-extrabold text-slate-900">Event &amp; Program Kerja {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}</h1>
                <p class="mt-2 text-sm text-slate-600">Pilih kegiatan yang ingin kamu ikuti, daftar online, dan dapatkan E-Tiket QR Code secara instan.</p>
            </div>
        </div>

        {{-- Search & Filter Pills --}}
        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-[#F4F7FA] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter jenis event">
                <button type="button" data-event-filter="all" class="event-filter-pill inline-flex min-h-[38px] items-center rounded-lg bg-[#005DA3] px-3.5 text-xs font-bold text-white transition">Semua</button>
                <button type="button" data-event-filter="free" class="event-filter-pill inline-flex min-h-[38px] items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3] transition">Gratis</button>
                <button type="button" data-event-filter="paid" class="event-filter-pill inline-flex min-h-[38px] items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3] transition">Berbayar</button>
                <button type="button" data-event-filter="available" class="event-filter-pill inline-flex min-h-[38px] items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3] transition">Tersedia</button>
            </div>
            <div class="w-full sm:w-64">
                <label for="events-search" class="sr-only">Cari event atau divisi</label>
                <input id="events-search"
                       type="search"
                       placeholder="Cari judul event atau divisi..."
                       class="min-h-[38px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
            </div>
        </div>

        <div id="events-grid" class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                @php
                    $isPaidEvent = (int) ($event['ticket_price'] ?? 0) > 0;
                    $hasQuotaLimit = (int) ($event['quota'] ?? 0) > 0;
                    $isFull = $hasQuotaLimit && (int) ($event['remaining_quota'] ?? 0) <= 0;
                    $isAvailable = ! $isFull && ! empty($event['is_public_registration']);
                    $searchBlob = strtolower(($event['title'] ?? '') . ' ' . ($event['division_name'] ?? '') . ' ' . ($event['location'] ?? '') . ' ' . ($event['description'] ?? ''));
                @endphp
                <div data-event-card
                     data-event-price="{{ $isPaidEvent ? 'paid' : 'free' }}"
                     data-event-available="{{ $isAvailable ? '1' : '0' }}"
                     data-event-search="{{ $searchBlob }}"
                     class="card-lift flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold text-white" style="background-color: {{ $event['tag_color'] ?? '#005DA3' }}">
                                {{ $event['division_name'] }}
                            </span>
                            <span class="text-xs font-bold {{ $isPaidEvent ? 'text-amber-700' : 'text-emerald-700' }}">
                                {{ $isPaidEvent ? 'Rp ' . number_format($event['ticket_price'], 0, ',', '.') : 'Gratis' }}
                            </span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-slate-900">{{ $event['title'] }}</h2>
                        <p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $event['description'] }}</p>
                        <div class="mt-4 space-y-1 text-xs text-slate-500">
                            <p><strong>Waktu:</strong> {{ $event['start_label'] }} WIB</p>
                            <p><strong>Lokasi:</strong> {{ $event['location'] ?: 'Telkom University' }}</p>
                            <p>
                                <strong>Kuota:</strong>
                                @if ($isFull)
                                    <span class="font-bold text-rose-700">Kuota Penuh (0/{{ $event['quota'] }})</span>
                                @elseif ($hasQuotaLimit)
                                    Tersisa {{ $event['remaining_quota'] }} dari {{ $event['quota'] }}
                                @else
                                    Tidak dibatasi
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($isFull)
                        <button type="button" disabled
                                class="mt-5 block w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-500">
                            Kuota Penuh
                        </button>
                    @else
                        <a href="{{ route('portal.event.detail', $event['slug']) }}" class="btn-press mt-5 block rounded-xl bg-[#005DA3] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#00447A]">
                            {{ $event['is_public_registration'] ? 'Daftar Event' : 'Lihat Detail' }}
                        </a>
                    @endif
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Belum ada event yang dipublikasikan.
                </div>
            @endforelse
        </div>

        <div id="events-empty-filter" class="mt-6 hidden rounded-2xl border border-slate-200 bg-[#F4F7FA] p-8 text-center text-sm text-slate-600">
            Tidak ada event yang cocok dengan filter atau kata kunci pencarian.
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const pills = Array.from(document.querySelectorAll('.event-filter-pill'));
                const cards = Array.from(document.querySelectorAll('[data-event-card]'));
                const searchEl = document.getElementById('events-search');
                const emptyEl = document.getElementById('events-empty-filter');
                if (cards.length === 0) return;

                let activeFilter = 'all';

                function applyFilters() {
                    const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
                    let visible = 0;

                    cards.forEach(function (card) {
                        const price = card.getAttribute('data-event-price');
                        const avail = card.getAttribute('data-event-available') === '1';
                        const blob = card.getAttribute('data-event-search') || '';

                        let matchFilter = true;
                        if (activeFilter === 'free') matchFilter = price === 'free';
                        else if (activeFilter === 'paid') matchFilter = price === 'paid';
                        else if (activeFilter === 'available') matchFilter = avail;

                        const matchSearch = q === '' || blob.includes(q);
                        const show = matchFilter && matchSearch;
                        card.classList.toggle('hidden', !show);
                        if (show) visible++;
                    });

                    if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
                }

                pills.forEach(function (pill) {
                    pill.addEventListener('click', function () {
                        activeFilter = pill.getAttribute('data-event-filter') || 'all';
                        pills.forEach(function (p) {
                            const active = p === pill;
                            p.classList.toggle('bg-[#005DA3]', active);
                            p.classList.toggle('text-white', active);
                            p.classList.toggle('font-bold', active);
                            p.classList.toggle('border', !active);
                            p.classList.toggle('border-slate-300', !active);
                            p.classList.toggle('bg-white', !active);
                            p.classList.toggle('text-slate-700', !active);
                            p.classList.toggle('font-semibold', !active);
                        });
                        applyFilters();
                    });
                });

                searchEl?.addEventListener('input', applyFilters);
            })();
        </script>
    @endpush
@endsection
