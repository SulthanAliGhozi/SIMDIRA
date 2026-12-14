@extends('layouts.portal')

@section('title', 'Kalender Kabinet Anti-Bentrok · SIMDIRA')

@section('content')
    @php
        $nowIso = now()->toIso8601String();
        $upcomingEvents = [];
        $pastEvents = [];
        foreach ($events as $ev) {
            $endAt = $ev['end_at'] ?? $ev['start_at'] ?? null;
            if ($endAt && \Carbon\Carbon::parse($endAt)->lt(now())) {
                $pastEvents[] = $ev;
            } else {
                $upcomingEvents[] = $ev;
            }
        }
    @endphp

    {{-- Editorial Header --}}
    <section class="bg-[#001D36] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl" data-soa="fade-up">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Transparansi Jadwal</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Master Kalender {{ $cabinet['name'] ?? 'HIMADIRA' }}
                    </h1>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-200">
                        Seluruh kegiatan program kerja, rapat internal, dan <em>Blackout Date</em> (UTS/UAS) dijaga oleh validasi anti-bentrok tanggal dan jam.
                    </p>
                </div>

                <form method="GET" action="{{ route('portal.calendar') }}" class="flex flex-wrap items-end gap-2 rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-xs">
                    <div>
                        <label for="cek-tanggal-input" class="block text-xs font-semibold text-sky-100">Cek Ketersediaan Tanggal</label>
                        <input id="cek-tanggal-input"
                               type="date"
                               name="cek_tanggal"
                               value="{{ request('cek_tanggal', now()->toDateString()) }}"
                               class="mt-1 min-h-[40px] rounded-lg border border-white/25 bg-white px-3 text-sm text-slate-900 focus:border-[#FACC15] focus:outline-none">
                    </div>
                    <button type="submit" class="btn-press inline-flex min-h-[40px] items-center rounded-lg bg-[#FACC15] px-4 text-sm font-bold text-[#001D36] hover:bg-amber-300">
                        Cek Slot
                    </button>
                    @if (request()->filled('cek_tanggal'))
                        <a href="{{ route('portal.calendar') }}"
                           class="inline-flex min-h-[40px] items-center rounded-lg border border-white/30 bg-white/10 px-3 text-xs font-semibold text-white hover:bg-white/20">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        @if ($dateCheck)
            <div class="mb-6 rounded-2xl border p-5 {{ $dateCheck['available_full_day'] ? 'border-emerald-200 bg-emerald-50' : ($dateCheck['available_partial_slot'] ? 'border-amber-200 bg-amber-50' : 'border-rose-200 bg-rose-50') }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="text-base font-bold {{ $dateCheck['available_full_day'] ? 'text-emerald-900' : ($dateCheck['available_partial_slot'] ? 'text-amber-900' : 'text-rose-900') }}">
                        Hasil Cek Tanggal {{ \Carbon\Carbon::parse($dateCheck['date'])->translatedFormat('d F Y') }}:
                        @if ($dateCheck['available_full_day'])
                            KOSONG PENUH (Tersedia untuk Proker Besar / Divisi)
                        @elseif ($dateCheck['available_partial_slot'])
                            TERISI SEBAGIAN (Masih bisa diajukan di jam berbeda)
                        @else
                            TERKUNCI PENUH (Full Day Lock / Blackout Date)
                        @endif
                    </h2>
                    <a href="{{ route('portal.calendar') }}" class="text-xs font-semibold text-slate-600 underline hover:text-slate-900">Tutup hasil</a>
                </div>
                @if (! empty($dateCheck['items']))
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-700">
                        @foreach ($dateCheck['items'] as $item)
                            <li><strong>{{ $item['title'] }}</strong> ({{ $item['type'] }} · {{ $item['division'] }}, {{ $item['time'] }})</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        {{-- View Switcher Tabs + Interactive Tag Filters --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-[#F4F7FA] p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1" role="tablist" aria-label="Tampilan kalender">
                <button type="button"
                        role="tab"
                        aria-selected="true"
                        data-cal-view="grid"
                        class="cal-view-tab inline-flex min-h-[38px] items-center rounded-lg bg-[#005DA3] px-4 text-xs font-bold text-white transition">
                    Grid Bulanan
                </button>
                <button type="button"
                        role="tab"
                        aria-selected="false"
                        data-cal-view="list"
                        class="cal-view-tab inline-flex min-h-[38px] items-center rounded-lg px-4 text-xs font-semibold text-slate-600 transition hover:text-[#005DA3]">
                    Daftar Agenda
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2" aria-label="Filter label kegiatan">
                <button type="button"
                        data-tag-filter="all"
                        class="cal-tag-pill inline-flex min-h-[32px] items-center rounded-full bg-[#001D36] px-3 text-xs font-bold text-white ring-2 ring-[#005DA3] transition">
                    Semua Label
                </button>
                @foreach ($tags as $tag)
                    <button type="button"
                            data-tag-filter="{{ strtolower((string) $tag['name']) }}"
                            class="cal-tag-pill inline-flex min-h-[32px] items-center gap-1.5 rounded-full px-3 text-xs font-semibold text-white opacity-85 transition hover:opacity-100"
                            style="background-color: {{ $tag['color'] }}">
                        {{ $tag['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- TAB 1: Interactive Monthly Grid --}}
        <div id="cal-panel-grid" class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-8">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <h2 id="cal-month-title" class="text-lg font-extrabold text-slate-900">Kalender Bulanan</h2>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="cal-prev-month"
                                class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                            &larr; Prev
                        </button>
                        <button type="button" id="cal-today-btn"
                                class="inline-flex min-h-[36px] items-center rounded-lg bg-[#EDF4FA] px-3 text-xs font-bold text-[#005DA3] hover:bg-sky-100">
                            Hari Ini
                        </button>
                        <button type="button" id="cal-next-month"
                                class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                            Next &rarr;
                        </button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-7 gap-1 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <div class="py-2">Min</div>
                    <div class="py-2">Sen</div>
                    <div class="py-2">Sel</div>
                    <div class="py-2">Rab</div>
                    <div class="py-2">Kam</div>
                    <div class="py-2">Jum</div>
                    <div class="py-2">Sab</div>
                </div>

                <div id="cal-days-grid" class="mt-1 grid grid-cols-7 gap-1.5"></div>
            </div>

            <aside class="space-y-5 lg:col-span-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Agenda Tanggal Terpilih</p>
                    <h3 id="cal-selected-date-label" class="mt-1 text-base font-extrabold text-slate-900">Pilih tanggal pada kalender</h3>
                    <div id="cal-selected-day-items" class="mt-4 space-y-2.5 text-xs text-slate-600">
                        Klik salah satu tanggal di kalender bulanan untuk melihat rincian proker dan rapat pada tanggal tersebut.
                    </div>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5">
                    <h3 class="text-sm font-extrabold text-slate-900">Jadwal Rapat Internal</h3>
                    <div class="mt-3 space-y-2.5">
                        @forelse ($meetings as $meeting)
                            <div class="rounded-xl border border-amber-200/80 bg-white p-3.5">
                                <span class="rounded bg-[#FACC15] px-2 py-0.5 text-[10px] font-bold text-[#001D36]">RAPAT</span>
                                <p class="mt-1.5 text-xs font-bold text-slate-900">{{ $meeting['title'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">{{ $meeting['start_label'] }} - {{ $meeting['end_time'] }}</p>
                                @if (! empty($meeting['location']))
                                    <p class="text-[11px] text-slate-500">{{ $meeting['location'] }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada rapat terjadwal.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>

        {{-- TAB 2: List Agenda (Mendatang vs Telah Selesai) --}}
        <div id="cal-panel-list" class="mt-6 hidden grid gap-6 lg:grid-cols-12">
            <div class="space-y-8 lg:col-span-8">
                <div>
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-lg font-extrabold text-slate-900">Agenda Mendatang &amp; Blackout Date</h2>
                        <span class="rounded-full bg-[#EDF4FA] px-2.5 py-0.5 text-xs font-bold text-[#005DA3]">{{ count($upcomingEvents) }} Agenda</span>
                    </div>
                    <div class="space-y-3.5" data-cal-list-group="upcoming">
                        @forelse ($upcomingEvents as $event)
                            <div data-cal-event-item data-tag-name="{{ strtolower((string) ($event['tag_name'] ?? '')) }}"
                                 class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center">
                                <div class="flex items-start gap-4">
                                    <div class="h-12 w-1.5 shrink-0 rounded-full" style="background-color: {{ $event['tag_color'] ?? '#005DA3' }}"></div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md px-2 py-0.5 text-[11px] font-bold text-white" style="background-color: {{ $event['tag_color'] ?? '#005DA3' }}">
                                                {{ $event['tag_name'] }}
                                            </span>
                                            @if ($event['is_full_day'])
                                                <span class="rounded-md bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Full Day Lock</span>
                                            @endif
                                            <span class="text-xs text-slate-500">{{ $event['division_name'] }}</span>
                                        </div>
                                        <h3 class="mt-1.5 text-base font-bold text-slate-900">{{ $event['title'] }}</h3>
                                        <p class="mt-1 text-xs text-slate-600">
                                            {{ $event['start_label'] }} s.d. {{ $event['end_label'] }}@if (! empty($event['location'])) · {{ $event['location'] }}@endif
                                        </p>
                                    </div>
                                </div>
                                @if ($event['status'] === 'approved' && $event['is_public_registration'] && ! $event['is_blackout'])
                                    <a href="{{ route('portal.event.detail', $event['slug']) }}" class="shrink-0 rounded-lg bg-[#EDF4FA] px-3.5 py-2 text-xs font-semibold text-[#005DA3] hover:bg-sky-100">
                                        Detail Event &rarr;
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 bg-[#F4F7FA] p-6 text-sm text-slate-500">Belum ada agenda mendatang terjadwal.</p>
                        @endforelse
                    </div>
                </div>

                @if (! empty($pastEvents))
                    <div>
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-lg font-extrabold text-slate-700">Telah Selesai</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">{{ count($pastEvents) }} Agenda</span>
                        </div>
                        <div class="space-y-3" data-cal-list-group="past">
                            @foreach ($pastEvents as $event)
                                <div data-cal-event-item data-tag-name="{{ strtolower((string) ($event['tag_name'] ?? '')) }}"
                                     class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 opacity-85 sm:flex-row sm:items-center">
                                    <div class="flex items-start gap-3.5">
                                        <div class="h-10 w-1.5 shrink-0 rounded-full opacity-70" style="background-color: {{ $event['tag_color'] ?? '#64748b' }}"></div>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-md px-2 py-0.5 text-[10px] font-bold text-white" style="background-color: {{ $event['tag_color'] ?? '#64748b' }}">
                                                    {{ $event['tag_name'] }}
                                                </span>
                                                <span class="rounded bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">Selesai</span>
                                                <span class="text-xs text-slate-500">{{ $event['division_name'] }}</span>
                                            </div>
                                            <h3 class="mt-1 text-sm font-bold text-slate-800">{{ $event['title'] }}</h3>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                {{ $event['start_label'] }} s.d. {{ $event['end_label'] }}@if (! empty($event['location'])) · {{ $event['location'] }}@endif
                                            </p>
                                        </div>
                                    </div>
                                    @if ($event['status'] === 'approved' && $event['is_public_registration'] && ! $event['is_blackout'])
                                        <a href="{{ route('portal.event.detail', $event['slug']) }}" class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                            Lihat Arsip
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-4 space-y-4">
                <h2 class="text-lg font-extrabold text-slate-900">Jadwal Rapat Internal</h2>
                @forelse ($meetings as $meeting)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <span class="rounded bg-[#FACC15] px-2 py-0.5 text-[11px] font-bold text-[#001D36]">RAPAT</span>
                        <h3 class="mt-2 text-sm font-bold text-slate-900">{{ $meeting['title'] }}</h3>
                        <p class="mt-1 text-xs text-slate-600">{{ $meeting['start_label'] }} - {{ $meeting['end_time'] }}</p>
                        @if (! empty($meeting['location']))
                            <p class="text-xs text-slate-500">{{ $meeting['location'] }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada rapat terjadwal.</p>
                @endforelse
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const rawEvents = @json($events);
                const rawMeetings = @json($meetings);
                const eventDetailBase = @json(url('/event'));

                const viewTabs = Array.from(document.querySelectorAll('.cal-view-tab'));
                const gridPanel = document.getElementById('cal-panel-grid');
                const listPanel = document.getElementById('cal-panel-list');
                const tagPills = Array.from(document.querySelectorAll('.cal-tag-pill'));
                const listItems = Array.from(document.querySelectorAll('[data-cal-event-item]'));

                const monthTitleEl = document.getElementById('cal-month-title');
                const daysGridEl = document.getElementById('cal-days-grid');
                const selectedDateLabelEl = document.getElementById('cal-selected-date-label');
                const selectedDayItemsEl = document.getElementById('cal-selected-day-items');
                const prevBtn = document.getElementById('cal-prev-month');
                const nextBtn = document.getElementById('cal-next-month');
                const todayBtn = document.getElementById('cal-today-btn');

                const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                const today = new Date();
                let currentYear = today.getFullYear();
                let currentMonth = today.getMonth();
                let selectedTag = 'all';
                let selectedDateKey = formatDateKey(today.getFullYear(), today.getMonth(), today.getDate());

                function pad2(n) { return String(n).padStart(2, '0'); }
                function formatDateKey(y, m, d) { return y + '-' + pad2(m + 1) + '-' + pad2(d); }

                function parseLocalDate(isoStr) {
                    if (!isoStr) return null;
                    const dt = new Date(isoStr);
                    return Number.isNaN(dt.getTime()) ? null : dt;
                }

                function getFilteredItemsForDate(dateKey) {
                    const out = [];
                    (rawEvents || []).forEach(function (ev) {
                        const tagNorm = String(ev.tag_name || '').toLowerCase();
                        if (selectedTag !== 'all' && tagNorm !== selectedTag) return;
                        const s = parseLocalDate(ev.start_at);
                        const e = parseLocalDate(ev.end_at) || s;
                        if (!s || !e) return;
                        const sKey = formatDateKey(s.getFullYear(), s.getMonth(), s.getDate());
                        const eKey = formatDateKey(e.getFullYear(), e.getMonth(), e.getDate());
                        if (dateKey >= sKey && dateKey <= eKey) {
                            out.push({
                                kind: 'event',
                                title: ev.title,
                                color: ev.tag_color || '#005DA3',
                                tag: ev.tag_name || 'Agenda',
                                time: (ev.start_label || '') + (ev.end_label ? ' s.d. ' + ev.end_label : ''),
                                location: ev.location || '',
                                division: ev.division_name || '',
                                link: (ev.status === 'approved' && ev.is_public_registration && !ev.is_blackout && ev.slug)
                                    ? (eventDetailBase + '/' + encodeURIComponent(ev.slug))
                                    : null,
                            });
                        }
                    });
                    if (selectedTag === 'all') {
                        (rawMeetings || []).forEach(function (mt) {
                            const s = parseLocalDate(mt.start_at);
                            if (!s) return;
                            const sKey = formatDateKey(s.getFullYear(), s.getMonth(), s.getDate());
                            if (dateKey === sKey) {
                                out.push({
                                    kind: 'meeting',
                                    title: mt.title,
                                    color: '#F59E0B',
                                    tag: 'Rapat Internal',
                                    time: (mt.start_label || '') + (mt.end_time ? ' - ' + mt.end_time : ''),
                                    location: mt.location || '',
                                    division: 'Internal',
                                    link: null,
                                });
                            }
                        });
                    }
                    return out;
                }

                function renderSelectedDayPanel(dateKey) {
                    if (!selectedDateLabelEl || !selectedDayItemsEl) return;
                    const parts = dateKey.split('-');
                    const dNum = parseInt(parts[2], 10);
                    const mNum = parseInt(parts[1], 10) - 1;
                    const yNum = parseInt(parts[0], 10);
                    selectedDateLabelEl.textContent = dNum + ' ' + (monthNames[mNum] || '') + ' ' + yNum;

                    const items = getFilteredItemsForDate(dateKey);
                    selectedDayItemsEl.innerHTML = '';

                    if (items.length === 0) {
                        const emptyP = document.createElement('p');
                        emptyP.className = 'rounded-xl border border-dashed border-slate-200 bg-[#F4F7FA] p-4 text-xs text-slate-500';
                        emptyP.textContent = 'Tidak ada agenda pada tanggal ini. Slot tersedia untuk pengajuan kegiatan.';
                        selectedDayItemsEl.appendChild(emptyP);
                        return;
                    }

                    items.forEach(function (it) {
                        const card = document.createElement('div');
                        card.className = 'rounded-xl border border-slate-200 bg-[#F4F7FA] p-3.5';

                        const badge = document.createElement('span');
                        badge.className = 'inline-block rounded px-2 py-0.5 text-[10px] font-bold text-white';
                        badge.style.backgroundColor = it.color;
                        badge.textContent = it.tag;
                        card.appendChild(badge);

                        const title = document.createElement('p');
                        title.className = 'mt-1.5 text-sm font-bold text-slate-900';
                        title.textContent = it.title;
                        card.appendChild(title);

                        const meta = document.createElement('p');
                        meta.className = 'mt-0.5 text-[11px] text-slate-600';
                        meta.textContent = it.time + (it.location ? ' · ' + it.location : '');
                        card.appendChild(meta);

                        if (it.link) {
                            const a = document.createElement('a');
                            a.href = it.link;
                            a.className = 'mt-2 inline-flex text-xs font-semibold text-[#005DA3] hover:underline';
                            a.textContent = 'Lihat Detail Event →';
                            card.appendChild(a);
                        }

                        selectedDayItemsEl.appendChild(card);
                    });
                }

                function renderCalendarGrid() {
                    if (!daysGridEl || !monthTitleEl) return;
                    monthTitleEl.textContent = monthNames[currentMonth] + ' ' + currentYear;
                    daysGridEl.innerHTML = '';

                    const firstDayOfWeek = new Date(currentYear, currentMonth, 1).getDay();
                    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
                    const todayKey = formatDateKey(today.getFullYear(), today.getMonth(), today.getDate());

                    for (let i = 0; i < firstDayOfWeek; i++) {
                        const blank = document.createElement('div');
                        blank.className = 'min-h-[68px] rounded-xl bg-slate-50/50';
                        daysGridEl.appendChild(blank);
                    }

                    for (let d = 1; d <= daysInMonth; d++) {
                        const key = formatDateKey(currentYear, currentMonth, d);
                        const dayItems = getFilteredItemsForDate(key);
                        const isToday = key === todayKey;
                        const isSelected = key === selectedDateKey;

                        const cell = document.createElement('button');
                        cell.type = 'button';
                        cell.className = 'flex min-h-[68px] flex-col items-start justify-between rounded-xl border p-2 text-left transition ' +
                            (isSelected
                                ? 'border-[#005DA3] bg-[#EDF4FA] ring-2 ring-[#005DA3]/20'
                                : (isToday ? 'border-[#FACC15] bg-amber-50/40 hover:border-[#005DA3]' : 'border-slate-200 bg-white hover:border-[#005DA3]/60 hover:bg-slate-50'));

                        const num = document.createElement('span');
                        num.className = 'text-xs font-bold tabular-nums ' + (isToday ? 'rounded-md bg-[#005DA3] px-1.5 py-0.5 text-white' : 'text-slate-800');
                        num.textContent = String(d);
                        cell.appendChild(num);

                        if (dayItems.length > 0) {
                            const dots = document.createElement('div');
                            dots.className = 'mt-1 flex w-full flex-wrap gap-1';
                            dayItems.slice(0, 3).forEach(function (it) {
                                const dot = document.createElement('span');
                                dot.className = 'h-2 w-2 rounded-full';
                                dot.style.backgroundColor = it.color;
                                dot.title = it.title;
                                dots.appendChild(dot);
                            });
                            if (dayItems.length > 3) {
                                const more = document.createElement('span');
                                more.className = 'text-[10px] font-bold text-[#005DA3]';
                                more.textContent = '+' + (dayItems.length - 3);
                                dots.appendChild(more);
                            }
                            cell.appendChild(dots);
                        }

                        cell.addEventListener('click', function () {
                            selectedDateKey = key;
                            renderCalendarGrid();
                            renderSelectedDayPanel(key);
                        });

                        daysGridEl.appendChild(cell);
                    }
                }

                function applyListFilter() {
                    listItems.forEach(function (el) {
                        const tag = el.getAttribute('data-tag-name') || '';
                        const visible = selectedTag === 'all' || tag === selectedTag;
                        el.classList.toggle('hidden', !visible);
                    });
                }

                viewTabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        const mode = tab.getAttribute('data-cal-view');
                        viewTabs.forEach(function (t) {
                            const active = t === tab;
                            t.setAttribute('aria-selected', active ? 'true' : 'false');
                            t.classList.toggle('bg-[#005DA3]', active);
                            t.classList.toggle('text-white', active);
                            t.classList.toggle('font-bold', active);
                            t.classList.toggle('text-slate-600', !active);
                            t.classList.toggle('font-semibold', !active);
                        });
                        gridPanel?.classList.toggle('hidden', mode !== 'grid');
                        listPanel?.classList.toggle('hidden', mode !== 'list');
                    });
                });

                tagPills.forEach(function (pill) {
                    pill.addEventListener('click', function () {
                        selectedTag = pill.getAttribute('data-tag-filter') || 'all';
                        tagPills.forEach(function (p) {
                            const active = p === pill;
                            p.classList.toggle('ring-2', active);
                            p.classList.toggle('ring-[#005DA3]', active);
                            p.classList.toggle('opacity-100', active);
                            p.classList.toggle('opacity-75', !active);
                        });
                        renderCalendarGrid();
                        renderSelectedDayPanel(selectedDateKey);
                        applyListFilter();
                    });
                });

                prevBtn?.addEventListener('click', function () {
                    currentMonth--;
                    if (currentMonth < 0) { currentMonth = 11; currentYear--; }
                    renderCalendarGrid();
                });

                nextBtn?.addEventListener('click', function () {
                    currentMonth++;
                    if (currentMonth > 11) { currentMonth = 0; currentYear++; }
                    renderCalendarGrid();
                });

                todayBtn?.addEventListener('click', function () {
                    currentYear = today.getFullYear();
                    currentMonth = today.getMonth();
                    selectedDateKey = formatDateKey(currentYear, currentMonth, today.getDate());
                    renderCalendarGrid();
                    renderSelectedDayPanel(selectedDateKey);
                });

                renderCalendarGrid();
                renderSelectedDayPanel(selectedDateKey);
            })();
        </script>
    @endpush
@endsection
