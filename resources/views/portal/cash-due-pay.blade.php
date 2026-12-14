@extends('layouts.portal')

@section('title', 'Pembayaran Iuran Kas · SIMDIRA HIMADIRA')

@section('content')
    @php
        $status = strtolower((string) ($cashDue['status'] ?? 'unpaid'));
        $isPaid = $status === 'paid';
        $isPending = $status === 'pending';
        $proofPath = $cashDue['proof_image'] ?? null;
        $proofUrl = $proofPath ? asset('storage/' . ltrim($proofPath, '/')) : null;

        $statusLabel = match ($status) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu Verifikasi Adkeu',
            default => 'Belum Lunas',
        };
        $statusClass = match ($status) {
            'paid' => 'bg-emerald-50 text-emerald-700',
            'pending' => 'bg-sky-50 text-[#005DA3]',
            default => 'bg-amber-50 text-amber-800',
        };
    @endphp

    <section class="bg-[#001529] text-white" data-payment-state="{{ $status }}">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#0077CC] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <a href="{{ route('portal.profile') }}"
               class="focus-ring-light inline-flex min-h-[36px] items-center gap-1.5 text-sm font-semibold text-sky-200 hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Profil Saya
            </a>
            <p class="mt-3 text-xs font-bold uppercase tracking-wider text-sky-300">Biro Administrasi dan Keuangan</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Iuran Kas {{ $cashDue['period_label'] }}
            </h1>
            <p class="mt-1 text-sm text-slate-300">{{ $cashDue['cabinet_name'] }}</p>
        </div>
    </section>

    <section class="bg-[#F4F7FA] py-10 lg:py-14">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-12">
                {{-- Kiri: Rincian Tagihan --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-5">
                    <h2 class="text-base font-extrabold text-slate-900">Rincian Tagihan</h2>
                    <dl class="mt-4 divide-y divide-slate-100 text-sm">
                        <div class="flex items-center justify-between gap-2 py-3">
                            <dt class="text-slate-500">Nama Pengurus</dt>
                            <dd class="text-right font-bold text-slate-900">{{ $cashDue['user_name'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-3">
                            <dt class="text-slate-500">Periode</dt>
                            <dd class="font-semibold text-slate-800">{{ $cashDue['period_label'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-3">
                            <dt class="text-slate-500">Nominal Iuran</dt>
                            <dd class="text-base font-extrabold text-[#005DA3] tabular-nums">
                                Rp {{ number_format($cashDue['amount'], 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-3">
                            <dt class="text-slate-500">Status</dt>
                            <dd>
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold uppercase {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </dd>
                        </div>
                        @if (! empty($cashDue['midtrans_order_id']))
                            <div class="flex items-center justify-between gap-2 py-3">
                                <dt class="text-slate-500">ID Transaksi</dt>
                                <dd class="font-mono text-xs font-semibold text-slate-700">{{ $cashDue['midtrans_order_id'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($proofUrl)
                        <div class="mt-5 border-t border-slate-200 pt-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bukti Pembayaran Terunggah</p>
                            <a href="{{ $proofUrl }}" target="_blank" class="mt-2 block overflow-hidden rounded-xl border border-slate-200 bg-[#001529]">
                                <img src="{{ $proofUrl }}"
                                     alt="Bukti Pembayaran Iuran Kas"
                                     class="max-h-56 w-full object-contain">
                            </a>
                            <a href="{{ $proofUrl }}" target="_blank" class="mt-2 inline-block text-xs font-semibold text-[#005DA3] hover:underline">
                                Buka gambar ukuran penuh
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Kanan: Opsi Pembayaran (Midtrans + Upload Bukti Transfer Manual) --}}
                <div class="space-y-5 lg:col-span-7">
                    @if ($isPaid)
                        <div class="rounded-2xl border border-emerald-200 bg-white p-6">
                            <span class="inline-block rounded-md bg-emerald-50 px-3 py-1 text-xs font-bold uppercase text-emerald-700">
                                Pembayaran Terverifikasi
                            </span>
                            <h2 class="mt-3 text-lg font-extrabold text-slate-900">Iuran Kas Sudah Lunas</h2>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                Iuran kas periode {{ $cashDue['period_label'] }} sudah LUNAS dan tercatat otomatis pada pembukuan Arus Kas HIMADIRA. Terima kasih.
                            </p>
                        </div>
                    @else
                        @if ($isPending && $proofUrl)
                            <div class="rounded-2xl border border-[#005DA3]/25 bg-[#EDF4FA] p-5 text-sm text-[#001529]">
                                <p class="font-bold">Bukti Pembayaran Sedang Diverifikasi</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-700">
                                    Biro Administrasi dan Keuangan akan memverifikasi bukti transfer Anda. Jika keliru mengunggah file, Anda masih dapat mengunggah ulang bukti baru di bawah ini.
                                </p>
                            </div>
                        @endif

                        {{-- Opsi 1: Midtrans Snap --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Metode 1 · Verifikasi Otomatis</p>
                            <h2 class="mt-1 text-base font-extrabold text-slate-900">Bayar Instan via Midtrans (QRIS / Virtual Account)</h2>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                Status langsung berubah menjadi Lunas secara otomatis tanpa menunggu verifikasi manual.
                            </p>

                            <div id="kas-snap-notice" class="mt-3 hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"></div>

                            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                @if ($isMidtransReal && ! empty($cashDue['midtrans_snap_token']))
                                    <button id="pay-kas-btn"
                                            type="button"
                                            class="btn-press inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                                        Bayar via Midtrans
                                    </button>
                                @else
                                    <div class="w-full rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                        Pembayaran otomatis Midtrans sedang tidak aktif atau token belum tersedia. Silakan gunakan <strong>Metode 2 (Upload Bukti Transfer)</strong> di bawah ini.
                                    </div>
                                @endif
                                <a href="{{ route('cash-due.pay', $cashDue['id']) }}"
                                   data-no-spa="true"
                                   class="btn-press inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                    Perbarui Status
                                </a>
                            </div>
                        </div>

                        {{-- Opsi 2: Upload Bukti Transfer Manual --}}
                        @php
                            $bankName = \App\Models\OrganizationSetting::getValue('bank_name', 'Bank Mandiri · QRIS HIMADIRA');
                            $bankNo = \App\Models\OrganizationSetting::getValue('bank_account_number');
                            $bankHolder = \App\Models\OrganizationSetting::getValue('bank_account_holder', 'HIMADIRA Telkom University');
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white p-6">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Metode 2 · Transfer Manual / Tunai</p>
                            <h2 class="mt-1 text-base font-extrabold text-slate-900">Upload Bukti Pembayaran</h2>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                Sudah transfer ke rekening bendahara HIMADIRA atau bayar QRIS manual? Unggah screenshot atau foto struk (JPG/PNG/WEBP, maks 4 MB) agar diverifikasi Biro Adkeu.
                            </p>
                            @if ($bankNo)
                                <div class="mt-3 rounded-lg border border-slate-200 bg-[#F4F7FA] px-3.5 py-2.5 text-xs text-slate-700">
                                    <span class="font-bold text-slate-900">{{ $bankName }}</span>
                                    · No. Rek: <strong class="font-mono text-[#005DA3]">{{ $bankNo }}</strong>
                                    (a.n. {{ $bankHolder }})
                                </div>
                            @endif

                            <form method="POST"
                                  action="{{ route('cash-due.upload-proof', $cashDue['id']) }}"
                                  enctype="multipart/form-data"
                                  class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <label for="proof-image-input" class="block text-xs font-semibold text-slate-700">
                                        File Bukti Pembayaran
                                    </label>
                                    <input id="proof-image-input"
                                           type="file"
                                           name="proof_image"
                                           accept="image/jpeg,image/png,image/webp"
                                           required
                                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#EDF4FA] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#005DA3] hover:file:bg-sky-100">
                                    @error('proof_image')
                                        <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div id="proof-preview-wrap" class="hidden overflow-hidden rounded-xl border border-slate-200 bg-[#001529] p-2">
                                    <img id="proof-preview-img" src="" alt="Preview bukti pembayaran" class="mx-auto max-h-56 object-contain">
                                </div>

                                <button type="submit"
                                        class="btn-press inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-slate-900 px-5 text-sm font-bold text-white hover:bg-[#005DA3]">
                                    {{ $proofUrl ? 'Unggah Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        @if (! $isPaid && $isMidtransReal && ! empty($cashDue['midtrans_snap_token']))
            <script src="{{ $midtransSnapJs }}" data-client-key="{{ $midtransClientKey }}"></script>
        @endif
        <script>
            (function () {
                const payBtn = document.getElementById('pay-kas-btn');
                const noticeEl = document.getElementById('kas-snap-notice');
                const snapToken = @json($cashDue['midtrans_snap_token'] ?? '');
                const payUrl = @json(route('cash-due.pay', $cashDue['id']));

                function showKasNotice(msg) {
                    if (!noticeEl) return;
                    noticeEl.textContent = msg;
                    noticeEl.classList.remove('hidden');
                }

                function launchKasSnap(attempts) {
                    if (typeof window.snap !== 'undefined' && typeof window.snap.pay === 'function') {
                        noticeEl?.classList.add('hidden');
                        window.snap.pay(snapToken, {
                            onSuccess: function () { window.location.href = payUrl; },
                            onPending: function () { window.location.href = payUrl; },
                            onError: function () { showKasNotice('Pembayaran gagal atau dibatalkan. Silakan coba lagi atau gunakan upload bukti manual.'); },
                            onClose: function () { window.location.href = payUrl; },
                        });
                        return;
                    }
                    if (attempts > 0) {
                        showKasNotice('Menyiapkan jendela pembayaran Midtrans...');
                        setTimeout(function () { launchKasSnap(attempts - 1); }, 180);
                    } else {
                        showKasNotice('Midtrans Snap belum termuat. Klik "Perbarui Status" untuk memuat ulang halaman.');
                    }
                }

                if (payBtn && snapToken) {
                    payBtn.addEventListener('click', function () {
                        launchKasSnap(25);
                    });
                }

                const input = document.getElementById('proof-image-input');
                const wrap = document.getElementById('proof-preview-wrap');
                const img = document.getElementById('proof-preview-img');
                if (input && wrap && img) {
                    input.addEventListener('change', function () {
                        const file = input.files && input.files[0];
                        if (!file) {
                            wrap.classList.add('hidden');
                            return;
                        }
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            img.src = e.target.result;
                            wrap.classList.remove('hidden');
                        };
                        reader.readAsDataURL(file);
                    });
                }

                @if (! $isPaid)
                    const initialKasState = @json($status);
                    let kasChecking = false;
                    const kasTimer = setInterval(async function () {
                        if (kasChecking || document.visibilityState !== 'visible') return;
                        kasChecking = true;
                        try {
                            const res = await fetch(payUrl, { credentials: 'same-origin', cache: 'no-store' });
                            if (!res.ok) return;
                            const html = await res.text();
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const nextState = doc.querySelector('[data-payment-state]')?.getAttribute('data-payment-state');
                            if (nextState && nextState !== initialKasState) {
                                clearInterval(kasTimer);
                                window.location.reload();
                            }
                        } catch (_) {} finally {
                            kasChecking = false;
                        }
                    }, 7000);
                    window.__simdiraCleanups = window.__simdiraCleanups || [];
                    window.__simdiraCleanups.push(function () { clearInterval(kasTimer); });
                @endif
            })();
        </script>
    @endpush
@endsection
