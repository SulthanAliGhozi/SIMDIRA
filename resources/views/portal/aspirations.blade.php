@extends('layouts.portal')

@section('title', 'Lapor Dira · Aspirasi & Advokasi HIMADIRA')

@section('content')
    @php
        $portalUser = session('portal_user');
        $aspStatusLabels = [
            'received' => ['label' => 'Diterima', 'class' => 'bg-sky-100 text-[#005DA3]'],
            'in_review' => ['label' => 'Ditinjau', 'class' => 'bg-amber-100 text-amber-800'],
            'reviewing' => ['label' => 'Ditinjau', 'class' => 'bg-amber-100 text-amber-800'],
            'escalated' => ['label' => 'Dieskalasi', 'class' => 'bg-purple-100 text-purple-800'],
            'resolved' => ['label' => 'Selesai', 'class' => 'bg-emerald-100 text-emerald-800'],
        ];
    @endphp
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Departemen Internal · {{ \App\Models\Cabinet::active()?->short_name ?? 'HIMADIRA' }}</span>
        <h1 class="mt-1 text-3xl font-extrabold text-slate-900">Lapor Dira · Aspirasi &amp; Advokasi Mahasiswa D3 RPLA</h1>
        <p class="mt-2 text-sm text-slate-600">Sampaikan masukan, kritik, atau pengaduan akademik/fasilitas secara terbuka maupun anonim. Setiap laporan dicatat resmi dan ditindaklanjuti Departemen Internal.</p>

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Kirim Aspirasi Baru</h2>
                <form method="POST" action="{{ route('portal.aspirations.submit') }}" class="mt-4 space-y-4">
                    @csrf
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#005DA3]/20 bg-[#EDF4FA] px-3.5 py-2.5 text-sm font-medium text-[#001D36]">
                        <input id="asp-is-anonymous" type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="rounded border-[#005DA3]/40 text-[#005DA3]">
                        Kirim secara Anonim (identitas disembunyikan)
                    </label>
                    <div id="asp-identity-fields" class="grid gap-3 sm:grid-cols-2 transition-opacity">
                        <div>
                            <label for="asp-sender-name" class="block text-xs font-semibold text-slate-700">Nama (Opsional jika Anonim)</label>
                            <input id="asp-sender-name"
                                   type="text"
                                   name="sender_name"
                                   data-default-value="{{ old('sender_name', $portalUser['name'] ?? '') }}"
                                   value="{{ old('is_anonymous') ? '' : old('sender_name', $portalUser['name'] ?? '') }}"
                                   class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 disabled:text-slate-400 focus:border-[#005DA3]">
                        </div>
                        <div>
                            <label for="asp-sender-email" class="block text-xs font-semibold text-slate-700">Email (Opsional)</label>
                            <input id="asp-sender-email"
                                   type="email"
                                   name="sender_email"
                                   data-default-value="{{ old('sender_email', $portalUser['email'] ?? '') }}"
                                   value="{{ old('is_anonymous') ? '' : old('sender_email', $portalUser['email'] ?? '') }}"
                                   class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 disabled:text-slate-400 focus:border-[#005DA3]">
                        </div>
                    </div>
                    <div>
                        <label for="asp-title" class="block text-xs font-semibold text-slate-700">Judul Aspirasi</label>
                        <input id="asp-title" type="text" name="title" value="{{ old('title') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                    </div>
                    <div>
                        <label for="asp-content" class="block text-xs font-semibold text-slate-700">Isi Aspirasi / Keluhan</label>
                        <textarea id="asp-content" name="content" rows="4" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">{{ old('content') }}</textarea>
                    </div>
                    <button type="submit" class="btn-press w-full rounded-xl bg-[#005DA3] px-4 py-3 text-sm font-bold text-white hover:bg-[#00447A]">
                        Kirim Aspirasi &amp; Dapatkan Kode Tiket
                    </button>
                </form>
            </div>

            <div class="lg:col-span-6 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-bold text-slate-900">Lacak Progres Tiket Aspirasi</h2>
                    <form method="GET" action="{{ route('portal.aspirations') }}" class="mt-4 flex gap-2">
                        <input type="text" name="code" value="{{ $code }}" placeholder="Masukkan Kode Tiket (contoh: ASP-2026-DEMO1)" required
                               class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase focus:border-[#005DA3]">
                        <button type="submit" class="btn-press rounded-xl bg-[#001D36] px-4 py-2 text-sm font-bold text-white hover:bg-[#005DA3]">Lacak</button>
                    </form>

                    @if ($code !== '')
                        @if ($tracked)
                            @php
                                $rawAspStatus = strtolower((string) ($tracked['status'] ?? 'received'));
                                $aspMeta = $aspStatusLabels[$rawAspStatus] ?? ['label' => ucfirst($rawAspStatus), 'class' => 'bg-[#EDF4FA] text-[#00447A]'];
                            @endphp
                            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2.5 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono font-bold text-[#005DA3]">{{ $tracked['ticket_code'] }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $aspMeta['class'] }}">{{ $aspMeta['label'] }}</span>
                                </div>
                                <h3 class="font-bold text-slate-900">{{ $tracked['title'] }}</h3>
                                <p class="text-slate-600">{{ $tracked['content'] }}</p>
                                <div class="flex flex-wrap gap-2 text-xs">
                                    @if (! empty($tracked['ai_category']))
                                        <span class="rounded bg-white px-2 py-0.5 font-medium text-slate-700 border border-slate-200">Kategori: {{ $tracked['ai_category'] }}</span>
                                    @endif
                                    @if (! empty($tracked['ai_urgency']))
                                        <span class="rounded bg-white px-2 py-0.5 font-medium text-slate-700 border border-slate-200">Prioritas: {{ $tracked['ai_urgency'] }}</span>
                                    @endif
                                </div>
                                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                    <p class="text-xs font-bold text-emerald-900">Tanggapan Resmi HIMADIRA:</p>
                                    <p class="mt-1 text-sm text-emerald-800">{{ $tracked['official_response'] ?? 'Aspirasi telah diterima dan sedang menunggu tindak lanjut pengurus.' }}</p>
                                </div>
                                <div class="pt-2 flex flex-wrap items-center gap-2">
                                    <a href="{{ route('pdf.aspiration-ticket', $tracked['ticket_code']) }}"
                                       target="_blank"
                                       class="btn-press inline-flex min-h-[40px] items-center rounded-lg bg-[#005DA3] px-4 text-xs font-semibold text-white hover:bg-[#00447A]">
                                        Cetak / Unduh PDF Lapor Dira
                                    </a>
                                </div>
                            </div>
                        @else
                            <p class="mt-4 text-sm text-rose-600">Kode tiket <strong>{{ $code }}</strong> tidak ditemukan.</p>
                        @endif
                    @endif
                </div>

                @if (! empty($recentResolved))
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <h3 class="text-sm font-bold text-slate-900">Aspirasi Selesai Ditindaklanjuti</h3>
                        <div class="mt-3 space-y-3">
                            @foreach ($recentResolved as $item)
                                <div class="rounded-lg bg-slate-50 p-3 text-xs">
                                    <p class="font-bold text-slate-900">{{ $item['title'] }}</p>
                                    <p class="mt-1 text-slate-600">{{ $item['official_response'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const anonCheck = document.getElementById('asp-is-anonymous');
                const nameInput = document.getElementById('asp-sender-name');
                const emailInput = document.getElementById('asp-sender-email');
                const wrap = document.getElementById('asp-identity-fields');
                if (!anonCheck || !nameInput || !emailInput) return;

                let savedName = nameInput.value || nameInput.getAttribute('data-default-value') || '';
                let savedEmail = emailInput.value || emailInput.getAttribute('data-default-value') || '';

                function syncAnonymousState() {
                    const isAnon = anonCheck.checked;
                    if (isAnon) {
                        if (nameInput.value) savedName = nameInput.value;
                        if (emailInput.value) savedEmail = emailInput.value;
                        nameInput.value = '';
                        emailInput.value = '';
                        nameInput.disabled = true;
                        emailInput.disabled = true;
                        wrap?.classList.add('opacity-60');
                    } else {
                        nameInput.disabled = false;
                        emailInput.disabled = false;
                        if (!nameInput.value && savedName) nameInput.value = savedName;
                        if (!emailInput.value && savedEmail) emailInput.value = savedEmail;
                        wrap?.classList.remove('opacity-60');
                    }
                }

                anonCheck.addEventListener('change', syncAnonymousState);
                syncAnonymousState();
            })();
        </script>
    @endpush
@endsection
