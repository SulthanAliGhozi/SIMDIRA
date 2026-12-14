@extends('layouts.portal')

@section('title', 'Presensi Rapat Pengurus · SIMDIRA HIMADIRA')

@section('content')
    @php
        $portalUser = $portalUser ?? session('portal_user');
        $isPengurus = ! empty($portalUser['is_pengurus']);
    @endphp

    <section class="border-b border-slate-200 bg-[#F4F7FA] py-10 sm:py-14">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8" data-soa="fade-up">
            <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Kehadiran Internal</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Presensi Rapat Pengurus {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                Catat kehadiran rapat menggunakan kode presensi resmi yang dibagikan oleh Sekretaris {{ \App\Models\Cabinet::active()?->short_name ?? 'Kabinet' }}.
            </p>
        </div>
    </section>

    <section class="bg-white py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-12">
                {{-- Left: Login Gate OR Attendance Form --}}
                <div class="md:col-span-7" data-soa="fade-right">
                    @if (empty($portalUser))
                        <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-7 sm:p-8">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Akses Pengurus</p>
                            <h2 class="mt-2 text-xl font-extrabold text-slate-900">Login Pengurus Diperlukan</h2>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                Presensi rapat wajib login menggunakan akun pengurus HIMADIRA. Identitas nama dan NIM tercatat otomatis dari sesi login untuk menjaga keakuratan daftar hadir.
                            </p>
                            <div class="mt-6">
                                <a href="{{ route('portal.login', ['redirect' => '/presensi']) }}"
                                   class="btn-press inline-flex min-h-[48px] items-center justify-center rounded-lg bg-[#005DA3] px-6 text-sm font-semibold text-white hover:bg-[#00447A]">
                                    Masuk untuk Presensi
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-[#EDF4FA] px-4 py-3.5">
                                <div>
                                    <p class="text-xs font-semibold text-[#005DA3]">Identitas Presensi Aktif</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $portalUser['name'] ?? 'Pengurus' }}</p>
                                    @if (! empty($portalUser['nim']))
                                        <p class="text-xs text-slate-700">NIM {{ $portalUser['nim'] }}</p>
                                    @endif
                                </div>
                                <span class="rounded bg-[#005DA3] px-2.5 py-1 text-xs font-semibold text-white">
                                    {{ $isPengurus ? 'Pengurus' : 'Mahasiswa' }}
                                </span>
                            </div>

                            @if (! $isPengurus)
                                <div class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                                    <p class="font-bold">Khusus Pengurus Aktif HIMADIRA</p>
                                    <p class="mt-1 leading-relaxed">
                                        Akun Anda saat ini berstatus <strong>Mahasiswa reguler</strong>. Fitur Presensi Rapat hanya dapat diisi menggunakan akun kepengurusan HIMADIRA.
                                    </p>
                                    <form method="POST" action="{{ route('portal.logout') }}" class="mt-4">
                                        @csrf
                                        <input type="hidden" name="redirect" value="/presensi">
                                        <button type="submit"
                                                class="btn-press inline-flex min-h-[40px] items-center rounded-lg bg-[#005DA3] px-4 text-xs font-semibold text-white hover:bg-[#00447A]">
                                            Keluar &amp; Ganti ke Akun Pengurus
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ route('portal.attendance.submit') }}" class="mt-6 space-y-5">
                                    @csrf

                                    <div>
                                        <label for="attendance_code" class="block text-sm font-semibold text-slate-800">Kode Presensi Rapat</label>
                                        <input id="attendance_code"
                                               type="text"
                                               name="attendance_code"
                                               value="{{ old('attendance_code') }}"
                                               placeholder="Contoh: RPT-PLENO1"
                                               required
                                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('attendance_code') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 font-mono text-sm uppercase text-slate-900 placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:border-[#005DA3]">
                                        @error('attendance_code')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="status" class="block text-sm font-semibold text-slate-800">Status Kehadiran</label>
                                        <select id="status"
                                                name="status"
                                                required
                                                class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('status') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            <option value="hadir" @selected(old('status', 'hadir') === 'hadir')>Hadir</option>
                                            <option value="izin" @selected(old('status') === 'izin')>Izin</option>
                                            <option value="sakit" @selected(old('status') === 'sakit')>Sakit</option>
                                        </select>
                                        @error('status')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label id="notes-label" for="notes" class="block text-sm font-semibold text-slate-800">Keterangan (Opsional)</label>
                                        <input id="notes"
                                               type="text"
                                               name="notes"
                                               value="{{ old('notes') }}"
                                               placeholder="Isi alasan jika memilih izin atau sakit"
                                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('notes') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                                        @error('notes')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <button type="submit"
                                            class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                                        Catat Presensi
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Right: Active Meeting Sessions --}}
                <aside class="md:col-span-5" data-soa="fade-left">
                    <div class="rounded-xl border border-slate-200 bg-white p-6">
                        <h2 class="text-base font-bold text-slate-900">Sesi Presensi Aktif</h2>
                        <p class="mt-1 text-xs text-slate-600">Daftar rapat yang sedang membuka pencatatan kehadiran saat ini.</p>

                        <div class="mt-5 space-y-3">
                            @forelse ($activeMeetings ?? [] as $mt)
                                @php $alreadyIn = ! empty($mt['already_checked_in']); @endphp
                                <div class="rounded-lg border {{ $alreadyIn ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-[#F4F7FA]' }} p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900">{{ $mt['title'] }}</p>
                                        @if ($alreadyIn)
                                            <span class="shrink-0 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold uppercase text-white">
                                                Sudah Absen
                                            </span>
                                        @endif
                                    </div>
                                    @if (! empty($mt['division_name']))
                                        <p class="mt-1 text-xs font-semibold text-[#005DA3]">{{ $mt['division_name'] }}</p>
                                    @endif
                                    <div class="mt-2 space-y-0.5 text-xs text-slate-600">
                                        @if (! empty($mt['start_label']))
                                            <p>Mulai: <span class="font-medium text-slate-800">{{ $mt['start_label'] }} WIB</span></p>
                                        @endif
                                        @if (! empty($mt['location']))
                                            <p>Lokasi: <span class="font-medium text-slate-800">{{ $mt['location'] }}</span></p>
                                        @endif
                                        <p>Batas presensi: <span class="font-semibold text-slate-900">{{ $mt['expires_label'] ?? '-' }}</span></p>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-slate-300 bg-[#F4F7FA] p-5 text-xs leading-relaxed text-slate-600">
                                    Tidak ada sesi presensi rapat yang terbuka saat ini. Hubungi Sekretaris jika rapat sedang berlangsung.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (function () {
                const statusSelect = document.getElementById('status');
                const notesInput = document.getElementById('notes');
                const notesLabel = document.getElementById('notes-label');
                if (!statusSelect || !notesInput) return;

                function syncNotesRequirement() {
                    const needsReason = statusSelect.value === 'izin' || statusSelect.value === 'sakit';
                    notesInput.required = needsReason;
                    if (notesLabel) {
                        notesLabel.textContent = needsReason
                            ? 'Keterangan / Alasan (Wajib untuk Izin atau Sakit)'
                            : 'Keterangan (Opsional)';
                    }
                    notesInput.placeholder = needsReason
                        ? 'Tuliskan alasan ' + statusSelect.value + ' secara singkat dan jelas'
                        : 'Isi alasan jika memilih izin atau sakit';
                }

                statusSelect.addEventListener('change', syncNotesRequirement);
                syncNotesRequirement();
            })();
        </script>
    @endpush
@endsection
