@extends('layouts.portal')

@section('title', ($election['title'] ?? 'Pemira HIMADIRA') . ' · E-Voting Resmi')

@section('content')
    @php
        $isPengurusUser = ! empty($portalUser['is_pengurus']);
        $isPengurusOnlyElection = ($election['voter_scope'] ?? 'all') === 'pengurus_only';
        $canVote = true;
        if ($election && ! empty($portalUser)) {
            if (array_key_exists('can_vote', $election)) {
                $canVote = (bool) $election['can_vote'];
            } elseif ($isPengurusOnlyElection && ! $isPengurusUser) {
                $canVote = false;
            }
        }
    @endphp
    <section class="bg-[#001D36] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-[#FACC15]/40 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#FACC15]">
                        <span>LUBER JURDIL · 1 NIM = 1 SUARA</span>
                    </div>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">
                        {{ $election['title'] ?? 'Pemilihan Umum Raya (Pemira) HIMADIRA' }}
                    </h1>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-200">
                        {{ $election['description'] ?? 'Gunakan hak suara Anda secara rahasia dan terverifikasi untuk memilih Ketua & Wakil Ketua Himpunan HIMADIRA.' }}
                    </p>
                    @if ($election)
                        <div class="mt-5 flex flex-wrap gap-2.5 text-xs">
                            <span class="rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 font-semibold">
                                {{ $election['start_label'] }} s.d. {{ $election['end_label'] }} WIB
                            </span>
                            <span class="rounded-lg px-3 py-1.5 font-bold {{ $election['is_open'] ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-200' }}">
                                {{ $election['is_open'] ? 'Bilik Suara Dibuka' : ($election['is_upcoming'] ? 'Belum Dimulai' : 'Pemungutan Suara Ditutup') }}
                            </span>
                            @if ($isPengurusOnlyElection)
                                <span class="rounded-lg border border-[#FACC15]/40 bg-[#FACC15]/15 px-3 py-1.5 font-bold text-[#FACC15]">
                                    Khusus DPT Pengurus Aktif
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($election)
                    {{-- Live Countdown Box --}}
                    <div class="lg:col-span-5">
                        <div class="rounded-2xl border border-white/15 bg-white/5 p-5 backdrop-blur-xs">
                            <p id="pemira-cd-label" class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">
                                {{ $election['is_open'] ? 'Sisa Waktu Pemungutan Suara' : ($election['is_upcoming'] ? 'Menuju Pembukaan Bilik Suara' : 'Pemungutan Suara Berakhir') }}
                            </p>
                            <div class="mt-3 grid grid-cols-4 gap-2.5 text-center">
                                <div class="rounded-xl bg-[#001529] px-2 py-3">
                                    <span id="cd-days" class="block font-mono text-2xl font-extrabold text-white">00</span>
                                    <span class="mt-0.5 block text-[10px] font-semibold uppercase text-slate-400">Hari</span>
                                </div>
                                <div class="rounded-xl bg-[#001529] px-2 py-3">
                                    <span id="cd-hours" class="block font-mono text-2xl font-extrabold text-white">00</span>
                                    <span class="mt-0.5 block text-[10px] font-semibold uppercase text-slate-400">Jam</span>
                                </div>
                                <div class="rounded-xl bg-[#001529] px-2 py-3">
                                    <span id="cd-mins" class="block font-mono text-2xl font-extrabold text-white">00</span>
                                    <span class="mt-0.5 block text-[10px] font-semibold uppercase text-slate-400">Menit</span>
                                </div>
                                <div class="rounded-xl bg-[#001529] px-2 py-3">
                                    <span id="cd-secs" class="block font-mono text-2xl font-extrabold text-[#FACC15]">00</span>
                                    <span class="mt-0.5 block text-[10px] font-semibold uppercase text-slate-400">Detik</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="bg-[#F4F7FA] py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            @if (! $election)
                <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-sm text-slate-600">
                    Belum ada jadwal Pemira HIMADIRA yang aktif saat ini.
                </div>
            @else
                {{-- Status Pemilih / Kartu Bukti Partisipasi --}}
                @if ($election['has_voted'])
                    <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-xs">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                    SUARA SAH TERCATAT · RAHASIA TERJAGA
                                </span>
                                <h2 class="mt-2 text-lg font-extrabold text-slate-900">Terima Kasih Telah Menggunakan Hak Suara Anda</h2>
                                <p class="mt-1 text-xs text-slate-600">
                                    Dicatat pada <strong>{{ $election['voted_at_label'] }} WIB</strong>. Demi asas kerahasiaan, pilihan paslon Anda tidak ditampilkan pada bukti partisipasi ini.
                                </p>
                            </div>
                            <div class="flex flex-col items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 sm:items-end">
                                <div class="text-center sm:text-right">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Kode Bukti Partisipasi</p>
                                    <p id="vote-receipt-text" class="mt-0.5 font-mono text-base font-extrabold text-emerald-900">
                                        {{ $election['receipt_code'] ?: 'VOTE-VERIFIED' }}
                                    </p>
                                </div>
                                <button type="button"
                                        id="copy-vote-receipt-btn"
                                        class="btn-press inline-flex min-h-[32px] items-center rounded-lg border border-emerald-300 bg-white px-3 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100">
                                    Salin Kode Bukti
                                </button>
                            </div>
                        </div>
                    </div>
                @elseif (empty($portalUser))
                    <div class="flex flex-col justify-between gap-4 rounded-2xl border border-[#005DA3]/25 bg-[#EDF4FA] px-6 py-5 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-sm font-extrabold text-[#001D36]">Verifikasi Akun Pemilih Diperlukan</p>
                            <p class="mt-1 text-xs text-slate-600">Masuk dengan akun mahasiswa/pengurus SIMDIRA untuk membuka Bilik Suara Digital (1 NIM = 1 Suara).</p>
                        </div>
                        <a href="{{ route('portal.login', ['redirect' => '/pemira']) }}"
                           class="btn-press inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                            Masuk untuk Memilih
                        </a>
                    </div>
                @elseif (! $canVote)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-6 py-5">
                        <p class="text-sm font-extrabold text-amber-900">Pemilihan Khusus Pengurus Aktif HIMADIRA</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-800">
                            Akun Anda saat ini tidak termasuk dalam Daftar Pemilih Tetap (DPT) karena pemilihan ini dikhususkan untuk pengurus aktif HIMADIRA. Anda tetap dapat memantau profil pasangan calon dan hasil hitung cepat di bawah ini.
                        </p>
                    </div>
                @endif

                {{-- Panel Live Quick Count Real-Time (Auto-Refresh 5 Detik) --}}
                @if ($election['show_live_results'])
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500 ring-4 ring-emerald-500/20"></span>
                                <h2 class="text-base font-extrabold text-slate-900">Live Quick Count Pemira</h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                                <span>Suara Masuk: <strong id="qc-total-votes" class="text-[#005DA3]">{{ (int) $election['total_votes'] }}</strong> / <span id="qc-total-dpt">{{ (int) $election['total_dpt'] }}</span> DPT</span>
                                <span>·</span>
                                <span>Partisipasi: <strong id="qc-turnout" class="text-emerald-700">{{ $election['turnout_pct'] }}%</strong></span>
                                <span>·</span>
                                <span class="font-mono text-[11px] text-slate-400">Update <span id="qc-updated">{{ $election['updated_at_label'] }}</span> WIB</span>
                            </div>
                        </div>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            @foreach ($election['candidates'] as $cand)
                                @php $candNum = str_pad((string) $cand['candidate_number'], 2, '0', STR_PAD_LEFT); @endphp
                                <div class="rounded-xl border border-slate-200 bg-[#F8FBFF] p-4" data-qc-cand="{{ $cand['id'] }}">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <span class="rounded bg-[#FACC15] px-2 py-0.5 text-[10px] font-extrabold text-[#001D36]">PASLON {{ $candNum }}</span>
                                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $cand['chair_name'] }} &amp; {{ $cand['vice_name'] }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-xl font-extrabold text-[#005DA3]" data-qc-pct>{{ $cand['percentage'] ?? 0 }}%</p>
                                            <p class="text-[11px] font-semibold text-slate-500"><span data-qc-votes>{{ $cand['votes_count'] ?? 0 }}</span> suara</p>
                                        </div>
                                    </div>
                                    <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div data-qc-bar class="h-full rounded-full bg-gradient-to-r from-[#001D36] via-[#005DA3] to-[#38BDF8] transition-all duration-500" style="width: {{ min(100, (float) ($cand['percentage'] ?? 0)) }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Kartu Surat Suara Pasangan Calon --}}
                <div>
                    <div class="mb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Surat Suara Digital</p>
                        <h2 class="mt-1 text-2xl font-extrabold text-slate-900">Profil, Visi, Misi &amp; Program Unggulan Paslon</h2>
                    </div>

                    <div class="grid gap-8 {{ count($election['candidates']) === 2 ? 'lg:grid-cols-2' : 'lg:grid-cols-3' }}">
                        @foreach ($election['candidates'] as $cand)
                            @php $candNum = str_pad((string) $cand['candidate_number'], 2, '0', STR_PAD_LEFT); @endphp
                            <article data-soa="fade-up" class="card-lift flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                <div>
                                    <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#001529]">
                                        @if (! empty($cand['photo']))
                                            <img src="/storage/{{ ltrim($cand['photo'], '/') }}" alt="Paslon {{ $candNum }}" class="h-full w-full object-cover object-top">
                                        @else
                                            <div class="flex h-full items-center justify-center text-3xl font-extrabold text-[#FACC15]">PASLON {{ $candNum }}</div>
                                        @endif
                                        <span class="absolute top-4 left-4 rounded-lg bg-[#FACC15] px-3.5 py-1.5 text-xs font-extrabold text-[#001D36] shadow">
                                            NO. URUT {{ $candNum }}
                                        </span>
                                    </div>

                                    <div class="p-6">
                                        @if (! empty($cand['tagline']))
                                            <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">{{ $cand['tagline'] }}</p>
                                        @endif
                                        <h3 class="mt-1 text-xl font-extrabold text-slate-900">
                                            {{ $cand['chair_name'] }} &amp; {{ $cand['vice_name'] }}
                                        </h3>
                                        <p class="mt-0.5 text-xs text-slate-500">Calon Ketua &amp; Wakil Ketua Himpunan HIMADIRA</p>

                                        @if (! empty($cand['vision']))
                                            <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#005DA3]">Visi</p>
                                                <p class="mt-1 text-sm leading-relaxed text-slate-800">{{ $cand['vision'] }}</p>
                                            </div>
                                        @endif

                                        @if (! empty($cand['mission']))
                                            <div class="mt-4">
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Misi</p>
                                                <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-600">{{ $cand['mission'] }}</p>
                                            </div>
                                        @endif

                                        @if (! empty($cand['work_programs']))
                                            <div class="mt-4">
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Program Kerja Unggulan</p>
                                                <div class="mt-2 flex flex-wrap gap-1.5">
                                                    @foreach ($cand['work_programs'] as $wp)
                                                        <span class="rounded-md border border-[#005DA3]/20 bg-[#EDF4FA] px-2.5 py-1 text-[11px] font-semibold text-[#00447A]">{{ $wp }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="border-t border-slate-100 bg-slate-50/70 p-5">
                                    @if ($election['has_voted'])
                                        <button type="button" disabled class="inline-flex min-h-[46px] w-full items-center justify-center rounded-xl bg-slate-200 px-4 text-sm font-bold text-slate-600">
                                            Hak Suara Anda Sudah Digunakan
                                        </button>
                                    @elseif (! $election['is_open'])
                                        <button type="button" disabled class="inline-flex min-h-[46px] w-full items-center justify-center rounded-xl bg-slate-200 px-4 text-sm font-bold text-slate-500">
                                            Bilik Suara Ditutup
                                        </button>
                                    @elseif (empty($portalUser))
                                        <a href="{{ route('portal.login', ['redirect' => '/pemira']) }}"
                                           class="btn-press inline-flex min-h-[46px] w-full items-center justify-center rounded-xl border border-[#005DA3] bg-white px-4 text-sm font-bold text-[#005DA3] hover:bg-[#EDF4FA]">
                                            Masuk untuk Coblos Paslon {{ $candNum }}
                                        </a>
                                    @elseif (! $canVote)
                                        <button type="button" disabled class="inline-flex min-h-[46px] w-full cursor-not-allowed items-center justify-center rounded-xl bg-slate-200 px-4 text-xs font-bold text-slate-500">
                                            Khusus Pengurus Aktif (DPT Terbatas)
                                        </button>
                                    @else
                                        <button type="button"
                                                data-open-ballot="{{ $cand['id'] }}"
                                                data-ballot-number="{{ $candNum }}"
                                                data-ballot-names="{{ $cand['chair_name'] }} & {{ $cand['vice_name'] }}"
                                                data-ballot-tagline="{{ $cand['tagline'] ?? '' }}"
                                                data-ballot-photo="{{ ! empty($cand['photo']) ? '/storage/' . ltrim($cand['photo'], '/') : '' }}"
                                                class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[#005DA3] px-5 text-sm font-extrabold text-white hover:bg-[#00447A]">
                                            Coblos Paslon No. {{ $candNum }}
                                        </button>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Modal Bilik Suara Digital (Konfirmasi Surat Suara Resmi) --}}
    @if ($election && $election['is_open'] && ! $election['has_voted'] && ! empty($portalUser) && $canVote)
        <div id="ballot-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#001529]/75 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="ballot-modal-title">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="bg-[#001D36] px-6 py-4 text-white">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#FACC15]">Bilik Suara Digital · Konfirmasi Pilihan</p>
                    <h3 id="ballot-modal-title" class="mt-1 text-lg font-extrabold">Pastikan Pilihan Surat Suara Anda</h3>
                </div>
                <form id="ballot-form" method="POST" action="{{ route('portal.pemira.vote', $election['slug']) }}" class="p-6">
                    @csrf
                    <input type="hidden" name="candidate_id" id="ballot-candidate-id" value="">

                    <div class="flex items-center gap-4 rounded-xl border border-[#005DA3]/20 bg-[#EDF4FA] p-4">
                        <img id="ballot-photo" src="" alt="Paslon" class="hidden h-16 w-16 rounded-xl object-cover object-top border-2 border-[#005DA3]">
                        <div>
                            <span id="ballot-number" class="inline-block rounded bg-[#FACC15] px-2 py-0.5 text-[10px] font-extrabold text-[#001D36]">PASLON 01</span>
                            <p id="ballot-names" class="mt-1 text-base font-extrabold text-[#001D36]"></p>
                            <p id="ballot-tagline" class="text-xs text-slate-600"></p>
                        </div>
                    </div>

                    <label class="mt-4 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs leading-relaxed text-slate-700">
                        <input id="ballot-confirm-pledge" type="checkbox" name="confirm_pledge" value="1" required class="mt-0.5 rounded border-slate-300 text-[#005DA3]">
                        <span>Saya menyatakan menggunakan hak pilih ini secara sadar, bebas, tanpa paksaan, dan memahami bahwa suara <strong>tidak dapat diubah</strong> setelah dikirim.</span>
                    </label>

                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button" id="ballot-cancel-btn"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit"
                                id="ballot-submit-btn"
                                class="btn-press inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#005DA3] px-4 text-sm font-extrabold text-white hover:bg-[#00447A] disabled:opacity-60">
                            Kirim Suara Sah
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
@if ($election)
<script>
    (function () {
        // 0. Copy Receipt Code
        const copyReceiptBtn = document.getElementById('copy-vote-receipt-btn');
        const receiptTextEl = document.getElementById('vote-receipt-text');
        if (copyReceiptBtn && receiptTextEl && navigator.clipboard) {
            copyReceiptBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(receiptTextEl.textContent.trim()).then(function () {
                    const prev = copyReceiptBtn.textContent;
                    copyReceiptBtn.textContent = 'Kode Tersalin';
                    setTimeout(function () { copyReceiptBtn.textContent = prev; }, 1800);
                });
            });
        }

        // 1. Live Countdown Timer (Auto-reload saat mencapai 00:00:00:00)
        const targetIso = @json($election['is_upcoming'] ? $election['start_iso'] : $election['end_iso']);
        const isClosed = @json((bool) $election['is_ended']);
        const elD = document.getElementById('cd-days');
        const elH = document.getElementById('cd-hours');
        const elM = document.getElementById('cd-mins');
        const elS = document.getElementById('cd-secs');

        function pad(n) { return String(Math.max(0, Math.floor(n))).padStart(2, '0'); }
        let cdInterval = null;
        if (!isClosed && targetIso && elD) {
            const targetTs = new Date(targetIso).getTime();
            let hasReloaded = false;
            const tick = function () {
                const rawDiff = targetTs - Date.now();
                const diff = Math.max(0, rawDiff);
                elD.textContent = pad(diff / 86400000);
                elH.textContent = pad((diff % 86400000) / 3600000);
                elM.textContent = pad((diff % 3600000) / 60000);
                elS.textContent = pad((diff % 60000) / 1000);
                if (rawDiff <= 0 && !hasReloaded) {
                    hasReloaded = true;
                    if (cdInterval) clearInterval(cdInterval);
                    setTimeout(function () { window.location.reload(); }, 1000);
                }
            };
            tick();
            cdInterval = setInterval(tick, 1000);
        }

        // 2. Bilik Suara Digital Modal
        const modal = document.getElementById('ballot-modal');
        const ballotForm = document.getElementById('ballot-form');
        const inputId = document.getElementById('ballot-candidate-id');
        const mNum = document.getElementById('ballot-number');
        const mNames = document.getElementById('ballot-names');
        const mTag = document.getElementById('ballot-tagline');
        const mPhoto = document.getElementById('ballot-photo');
        const confirmPledge = document.getElementById('ballot-confirm-pledge');
        const cancelBtn = document.getElementById('ballot-cancel-btn');
        const submitBtn = document.getElementById('ballot-submit-btn');

        function closeBallotModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (confirmPledge) confirmPledge.checked = false;
        }

        document.querySelectorAll('[data-open-ballot]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!modal) return;
                if (confirmPledge) confirmPledge.checked = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Kirim Suara Sah';
                }
                inputId.value = btn.getAttribute('data-open-ballot') || '';
                mNum.textContent = 'PASLON ' + (btn.getAttribute('data-ballot-number') || '');
                mNames.textContent = btn.getAttribute('data-ballot-names') || '';
                mTag.textContent = btn.getAttribute('data-ballot-tagline') || '';
                const photo = btn.getAttribute('data-ballot-photo') || '';
                if (photo && mPhoto) {
                    mPhoto.src = photo;
                    mPhoto.classList.remove('hidden');
                } else if (mPhoto) {
                    mPhoto.classList.add('hidden');
                }
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        cancelBtn?.addEventListener('click', closeBallotModal);
        modal?.addEventListener('click', function (e) {
            if (e.target === modal) closeBallotModal();
        });

        function handleEsc(e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeBallotModal();
            }
        }
        document.addEventListener('keydown', handleEsc);

        ballotForm?.addEventListener('submit', function () {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Mengirim Suara...';
            }
        });

        // 3. Real-Time Live Quick Count Polling (tiap 5 detik via Backend API)
        const showLive = @json((bool) $election['show_live_results']);
        let qcInterval = null;
        if (showLive) {
            qcInterval = setInterval(function () {
                fetch('{{ route('api.pemira.live') }}', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        const el = data && data.election;
                        if (!el) return;
                        const tv = document.getElementById('qc-total-votes');
                        const td = document.getElementById('qc-total-dpt');
                        const to = document.getElementById('qc-turnout');
                        const up = document.getElementById('qc-updated');
                        if (tv) tv.textContent = String(el.total_votes ?? 0);
                        if (td) td.textContent = String(el.total_dpt ?? 0);
                        if (to) to.textContent = String(el.turnout_pct ?? 0) + '%';
                        if (up && el.updated_at_label) up.textContent = el.updated_at_label;

                        (el.candidates || []).forEach(function (c) {
                            const card = document.querySelector('[data-qc-cand="' + c.id + '"]');
                            if (!card) return;
                            const pctEl = card.querySelector('[data-qc-pct]');
                            const vEl = card.querySelector('[data-qc-votes]');
                            const barEl = card.querySelector('[data-qc-bar]');
                            if (pctEl) pctEl.textContent = String(c.percentage ?? 0) + '%';
                            if (vEl) vEl.textContent = String(c.votes_count ?? 0);
                            if (barEl) barEl.style.width = Math.min(100, Number(c.percentage ?? 0)) + '%';
                        });
                    })
                    .catch(function () {});
            }, 5000);
        }

        if (Array.isArray(window.__simdiraCleanups)) {
            window.__simdiraCleanups.push(function () {
                if (cdInterval) clearInterval(cdInterval);
                if (qcInterval) clearInterval(qcInterval);
                document.removeEventListener('keydown', handleEsc);
            });
        }
    })();
</script>
@endif
@endpush
