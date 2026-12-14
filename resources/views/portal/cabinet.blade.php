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

    $cabLogoUni = \App\Models\OrganizationSetting::mediaUrl('logo_university', 'himadira/logos/logo-telu.png');
    $cabLogoProdi = \App\Models\OrganizationSetting::mediaUrl('logo_program', 'himadira/logos/logo-rpla.png');
    $cabLogoHima = \App\Models\OrganizationSetting::mediaUrl('logo_himadira', 'himadira/logos/logo-himadira.png');
    $cabLogoRaw = $cabinet['logo_path'] ?? \App\Models\OrganizationSetting::getValue('logo_cabinet', 'himadira/logos/logo-resonansi.png');
    $cabLogoAktif = $resolveMediaUrl($cabLogoRaw);
    $cabStructureImg = \App\Models\OrganizationSetting::mediaUrl('cabinet_structure_image', 'himadira/slides/slide-07.png');
    $cabShortLabel = $cabinet['name'] ?? \App\Models\OrganizationSetting::getValue('cabinet_name', 'Kabinet Aktif');
@endphp
@extends('layouts.portal')

@section('title', 'Profil ' . $cabShortLabel . ' · SIMDIRA HIMADIRA')

@section('content')
    {{-- Header Official #005DA3 --}}
    <section class="bg-gradient-to-r from-[#001D36] via-[#00447A] to-[#005DA3] text-white">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-6 px-4 py-12 sm:px-6 lg:flex-row lg:items-center lg:px-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">{{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }} · D3 RPLA Telkom University</span>
                <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ $cabinet['name'] ?? $cabShortLabel }}</h1>
                <p class="mt-2 max-w-2xl text-sm text-sky-100">
                    Filosofi logo, visi &amp; misi, bagan struktur organisasi, foto bersama tiap Biro &amp; Departemen, foto pengurus resmi, serta daftar program kerja.
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3 rounded-2xl bg-white/95 p-3 shadow-lg">
                <img src="{{ $cabLogoUni }}" alt="Telkom University" class="h-11 w-11 object-contain">
                <img src="{{ $cabLogoProdi }}" alt="D3 RPLA" class="h-11 w-11 object-contain">
                <img src="{{ $cabLogoHima }}" alt="HIMADIRA" class="h-11 w-11 object-contain">
                <img src="{{ $cabLogoAktif }}" alt="{{ $cabShortLabel }}" class="h-11 w-11 object-contain">
            </div>
        </div>
    </section>

    {{-- Sticky Quick-Jump Unit Pills + Search Pengurus / Proker --}}
    @if (! empty($units))
        <div class="sticky top-[68px] z-30 border-b border-slate-200 bg-white/95 backdrop-blur-sm">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                    @foreach ($units as $unit)
                        <a href="#{{ $unit['slug'] }}"
                           class="inline-flex min-h-[34px] shrink-0 items-center rounded-full border border-slate-200 bg-[#F4F7FA] px-3 text-xs font-semibold text-slate-700 transition hover:border-[#005DA3] hover:bg-[#EDF4FA] hover:text-[#005DA3]">
                            {{ $unit['code'] ?: $unit['name'] }}
                        </a>
                    @endforeach
                </div>
                <div class="relative w-full shrink-0 lg:w-72">
                    <label for="cabinet-search" class="sr-only">Cari nama pengurus atau program kerja</label>
                    <input id="cabinet-search"
                           type="search"
                           placeholder="Cari pengurus, jabatan, atau proker..."
                           class="min-h-[38px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                </div>
            </div>
        </div>
    @endif

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 sm:px-6 lg:px-8">
        {{-- Filosofi Logo + Visi Misi + Bagan Struktur --}}
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Filosofi Logo {{ $cabShortLabel }}</span>
                <div class="mt-4 flex justify-center rounded-xl bg-gradient-to-br from-[#001D36] to-[#005DA3] p-6">
                    <img src="{{ $cabLogoAktif }}" alt="Logo {{ $cabShortLabel }}" class="h-44 w-44 rounded-full bg-white p-2 object-contain shadow-lg">
                </div>
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $cabinet['philosophy'] ?? '' }}</p>
            </div>

            <div class="lg:col-span-7 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Visi {{ $cabShortLabel }}</span>
                    <p class="mt-2 text-base font-semibold leading-relaxed text-slate-900">{{ $cabinet['vision'] ?? '' }}</p>

                    <span class="mt-6 block text-xs font-bold uppercase tracking-wider text-[#005DA3]">Misi {{ $cabShortLabel }}</span>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $cabinet['mission'] ?? '' }}</p>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-100 px-5 py-3">
                        <h2 class="text-sm font-bold text-slate-900">Bagan Struktur {{ $cabShortLabel }}</h2>
                    </div>
                    <img src="{{ $cabStructureImg }}" alt="Struktur {{ $cabShortLabel }}" class="w-full object-contain">
                </div>
            </div>
        </div>

        <p id="cabinet-search-empty" class="hidden rounded-xl border border-slate-200 bg-[#F4F7FA] p-8 text-center text-sm text-slate-600">
            Tidak ditemukan pengurus atau program kerja yang cocok dengan kata kunci tersebut.
        </p>

        {{-- Daftar Lengkap Pimpinan, Biro, & Departemen + Foto Bersama Tim + Foto Pengurus + Proker --}}
        @foreach ($units as $unit)
            @php
                $bannerUrl = $resolveMediaUrl($unit['banner_photo'] ?? null);
                $prokerText = implode(' ', array_map('strval', $unit['work_programs'] ?? []));
                $unitSearchBlob = strtolower($unit['name'] . ' ' . ($unit['code'] ?? '') . ' ' . ($unit['description'] ?? '') . ' ' . $prokerText);
            @endphp
            <section id="{{ $unit['slug'] }}"
                     data-cabinet-unit
                     data-unit-search="{{ $unitSearchBlob }}"
                     class="scroll-mt-36 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                <div class="grid gap-6 border-b border-slate-100 pb-6 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-7">
                        <span class="inline-block rounded-full px-3 py-0.5 text-xs font-bold uppercase {{ $unit['unit_type'] === 'pimpinan' ? 'bg-amber-100 text-amber-800' : 'bg-[#EDF4FA] text-[#005DA3]' }}">
                            {{ $unit['unit_type'] }} · {{ $unit['code'] }}
                        </span>
                        <h2 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $unit['name'] }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $unit['description'] }}</p>

                        @if (! empty($unit['work_programs']))
                            <div class="mt-4">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Program Kerja {{ $unit['name'] }} ({{ count($unit['work_programs']) }})</h3>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($unit['work_programs'] as $proker)
                                        <span data-proker-badge="{{ strtolower((string) $proker) }}"
                                              class="rounded-lg border border-[#005DA3]/20 bg-[#EDF4FA] px-3 py-1.5 text-xs font-semibold text-[#00447A]">
                                            {{ $proker }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($bannerUrl !== '')
                        <div class="lg:col-span-5">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-[#001529] shadow-sm">
                                <img src="{{ $bannerUrl }}" alt="Foto Bersama {{ $unit['name'] }}"
                                     loading="lazy"
                                     class="aspect-[4/3] w-full object-contain">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Grid Foto Individual Pengurus --}}
                <div class="mt-6">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Pengurus {{ $unit['name'] }} ({{ count($unit['members']) }} Orang)</h3>
                    </div>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                        @foreach ($unit['members'] as $member)
                            @php
                                $memberAvatar = $resolveMediaUrl($member['avatar'] ?? null);
                                $nameParts = preg_split('/\s+/', trim((string) ($member['name'] ?? 'P'))) ?: ['P'];
                                $memberInitials = strtoupper(substr($nameParts[0] ?? 'P', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                                $memberSearch = strtolower(($member['name'] ?? '') . ' ' . ($member['position'] ?? '') . ' ' . ($member['nim'] ?? ''));
                            @endphp
                            <div data-cabinet-member
                                 data-member-search="{{ $memberSearch }}"
                                 class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 transition hover:border-[#005DA3]/50 hover:shadow-sm">
                                <div class="aspect-[3/4] w-full overflow-hidden bg-[#001D36]">
                                    @if ($memberAvatar !== '')
                                        <img src="{{ $memberAvatar }}" alt="{{ $member['name'] }} - {{ $member['position'] }}"
                                             loading="lazy"
                                             class="h-full w-full object-cover object-top">
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-[#001D36] to-[#005DA3] text-white">
                                            <span class="flex h-16 w-16 items-center justify-center rounded-full border-2 border-[#FACC15]/60 bg-white/10 text-xl font-extrabold tracking-wide">
                                                {{ $memberInitials }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                                <div class="p-3 text-center">
                                    <p class="text-xs font-bold text-slate-900">{{ $member['position'] }}</p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#005DA3]">{{ $member['name'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    @push('scripts')
        <script>
            (function () {
                const searchInput = document.getElementById('cabinet-search');
                const unitSections = Array.from(document.querySelectorAll('[data-cabinet-unit]'));
                const emptyMsg = document.getElementById('cabinet-search-empty');
                if (!searchInput || unitSections.length === 0) return;

                function applyFilter() {
                    const q = searchInput.value.trim().toLowerCase();
                    let visibleUnits = 0;

                    unitSections.forEach(function (sec) {
                        const unitBlob = sec.getAttribute('data-unit-search') || '';
                        const members = Array.from(sec.querySelectorAll('[data-cabinet-member]'));
                        const unitDirectMatch = q === '' || unitBlob.includes(q);
                        let matchedMembers = 0;

                        members.forEach(function (m) {
                            const mBlob = m.getAttribute('data-member-search') || '';
                            const showMember = q === '' || unitDirectMatch || mBlob.includes(q);
                            m.classList.toggle('hidden', !showMember);
                            if (showMember && (q === '' || mBlob.includes(q))) {
                                matchedMembers++;
                            }
                        });

                        const showUnit = unitDirectMatch || matchedMembers > 0;
                        sec.classList.toggle('hidden', !showUnit);
                        if (showUnit) visibleUnits++;
                    });

                    if (emptyMsg) {
                        emptyMsg.classList.toggle('hidden', visibleUnits > 0);
                    }
                }

                searchInput.addEventListener('input', applyFilter);
            })();
        </script>
    @endpush
@endsection
