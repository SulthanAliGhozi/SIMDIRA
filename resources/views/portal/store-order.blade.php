@extends('layouts.portal')

@section('title', 'Pesanan ' . $order['order_code'] . ' · Dira Store')

@section('content')
    @php
        $payStatus = strtolower((string) ($order['payment_status'] ?? 'pending'));
        $isPaid = $payStatus === 'paid';
        $isAwaiting = $payStatus === 'awaiting_verification';
        $isExpired = $payStatus === 'expired';
        $isFailed = $payStatus === 'failed';
        $isCancelledOrExpired = $isExpired || $isFailed;

        $statusLabel = match ($payStatus) {
            'paid' => 'Lunas',
            'awaiting_verification' => 'Menunggu Verifikasi',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal / Dibatalkan',
            default => 'Menunggu Pembayaran',
        };
        $statusBadgeClass = match ($payStatus) {
            'paid' => 'bg-emerald-50 text-emerald-700',
            'awaiting_verification' => 'bg-sky-50 text-[#005DA3]',
            'expired', 'failed' => 'bg-rose-50 text-rose-700',
            default => 'bg-amber-50 text-amber-800',
        };

        $bankName = \App\Models\OrganizationSetting::getValue('bank_name', 'Bank Mandiri · QRIS HIMADIRA');
        $bankNo = \App\Models\OrganizationSetting::getValue('bank_account_number');
        $bankHolder = \App\Models\OrganizationSetting::getValue('bank_account_holder', 'HIMADIRA Telkom University');
    @endphp
    <section class="bg-[#F4F7FA] py-10 sm:py-12" data-payment-state="{{ $payStatus }}">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="mb-5">
                <a href="{{ route('portal.store') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#005DA3] hover:underline">
                    &larr; Kembali ke Katalog Dira Store
                </a>
            </div>

            <div class="grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-7 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="bg-[#001D36] px-6 py-5 text-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Invoice Dira Store · Ekraf HIMADIRA</p>
                        <h1 class="mt-1 text-xl font-extrabold">{{ $order['product_name'] }}</h1>
                        <p class="mt-1 font-mono text-xs text-slate-300">{{ $order['order_code'] }}</p>
                    </div>
                    <div class="p-6">
                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase text-slate-500">Pembeli</dt>
                                <dd class="mt-1 font-bold text-slate-900">{{ $order['buyer_name'] }}</dd>
                                @if (! empty($order['buyer_nim']))
                                    <dd class="font-mono text-xs text-slate-500">{{ $order['buyer_nim'] }}</dd>
                                @endif
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-slate-500">Status Pembayaran</dt>
                                <dd class="mt-1">
                                    <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase {{ $statusBadgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-slate-500">Detail Item</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ $order['quantity'] }} pcs {{ $order['size'] ? '· Ukuran ' . $order['size'] : '' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase text-slate-500">Total Tagihan</dt>
                                <dd class="mt-1 text-lg font-extrabold text-[#005DA3]">Rp {{ number_format($order['total_amount'], 0, ',', '.') }}</dd>
                            </div>
                        </dl>

                        @if (! empty($order['proof_image']))
                            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <p class="text-xs font-semibold text-slate-600">Bukti Transfer Terunggah:</p>
                                <img src="/storage/{{ ltrim($order['proof_image'], '/') }}" alt="Bukti transfer" class="mt-2 max-h-52 rounded-lg object-contain">
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-5">
                    @if ($isPaid)
                        <div class="rounded-2xl border border-emerald-200 bg-white p-6 text-center">
                            <span class="inline-block rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">LUNAS</span>
                            <h2 class="mt-3 text-lg font-extrabold text-slate-900">Pembayaran Terverifikasi</h2>
                            <p class="mt-2 text-xs leading-relaxed text-slate-600">
                                Terima kasih! Pesanan Anda tercatat resmi di Dira Store &amp; kas HIMADIRA. Tunjukkan kode <strong>{{ $order['order_code'] }}</strong> saat pengambilan di Sekretariat HIMADIRA.
                            </p>
                            <a href="{{ route('portal.store') }}" class="btn-press mt-5 inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                Kembali ke Dira Store
                            </a>
                        </div>
                    @elseif ($isCancelledOrExpired)
                        <div class="rounded-2xl border border-rose-200 bg-white p-6">
                            <span class="inline-block rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">
                                {{ $isExpired ? 'KEDALUWARSA' : 'PEMBAYARAN GAGAL' }}
                            </span>
                            <h2 class="mt-3 text-lg font-extrabold text-slate-900">Pesanan Tidak Dapat Dilanjutkan</h2>
                            <p class="mt-2 text-xs leading-relaxed text-slate-600">
                                {{ $isExpired
                                    ? 'Batas waktu pembayaran untuk pesanan ini telah habis. Silakan buat pesanan baru di katalog Dira Store.'
                                    : 'Transaksi pembayaran gagal atau dibatalkan. Silakan buat pesanan baru atau hubungi Departemen Ekraf jika membutuhkan bantuan.' }}
                            </p>
                            <a href="{{ route('portal.store') }}" class="btn-press mt-5 inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                Pesan Ulang di Dira Store
                            </a>
                        </div>
                    @else
                        @if ($isAwaiting)
                            <div class="rounded-2xl border border-[#005DA3]/25 bg-[#EDF4FA] p-5 text-xs leading-relaxed text-[#001D36]">
                                <p class="font-bold text-sm">Bukti Transfer Sedang Diverifikasi</p>
                                <p class="mt-1 text-slate-700">
                                    Tim Departemen Ekraf / Biro Adkeu sedang memverifikasi bukti pembayaran Anda. Anda tetap dapat mengunggah ulang bukti jika ada kekeliruan file.
                                </p>
                            </div>
                        @endif

                        <div class="rounded-2xl border border-slate-200 bg-white p-6">
                            <p class="text-xs font-bold uppercase text-[#005DA3]">Metode 1 · Instan</p>
                            <h2 class="mt-1 text-base font-extrabold text-slate-900">Bayar via Midtrans</h2>
                            <div id="store-snap-banner" class="mt-3 hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"></div>
                            <div class="mt-4 space-y-2">
                                @if ($isMidtransReal && ! empty($order['midtrans_snap_token']))
                                    <button type="button" id="pay-store-btn"
                                            class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-bold text-white hover:bg-[#00447A]">
                                        Bayar Sekarang (QRIS / VA)
                                    </button>
                                @else
                                    <div class="rounded-lg border border-slate-200 bg-[#F4F7FA] p-3 text-xs text-slate-600">
                                        Pembayaran otomatis Midtrans sedang tidak tersedia untuk pesanan ini. Gunakan metode transfer manual di bawah.
                                    </div>
                                @endif
                                <a href="{{ route('portal.store.order', $order['order_code']) }}"
                                   data-no-spa="true"
                                   class="inline-flex min-h-[40px] w-full items-center justify-center rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Perbarui Status Pembayaran
                                </a>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-6">
                            <p class="text-xs font-bold uppercase text-slate-500">Metode 2 · Transfer Manual</p>
                            <h2 class="mt-1 text-base font-extrabold text-slate-900">Upload Bukti Transfer</h2>
                            @if ($bankNo)
                                <p class="mt-2 rounded-lg bg-[#EDF4FA] px-3 py-2 text-xs text-slate-700">
                                    <strong>{{ $bankName }}</strong> · <span class="font-mono font-bold text-[#005DA3]">{{ $bankNo }}</span> (a.n. {{ $bankHolder }})
                                </p>
                            @endif
                            <form method="POST" action="{{ route('portal.store.order.proof', $order['order_code']) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                                @csrf
                                <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" required
                                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                                <button type="submit" class="btn-press inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#001D36] px-4 text-sm font-bold text-white hover:bg-[#005DA3]">
                                    {{ ! empty($order['proof_image']) ? 'Unggah Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if (! $isPaid && ! $isCancelledOrExpired && $isMidtransReal && ! empty($order['midtrans_snap_token']))
        <script src="{{ $midtransSnapJs }}" data-client-key="{{ $midtransClientKey }}"></script>
        <script>
            (function () {
                const btn = document.getElementById('pay-store-btn');
                const banner = document.getElementById('store-snap-banner');
                const snapToken = @json($order['midtrans_snap_token'] ?? '');
                const orderUrl = @json(route('portal.store.order', $order['order_code']));

                function showBanner(msg, isError) {
                    if (!banner) return;
                    banner.textContent = msg;
                    banner.classList.remove('hidden', 'border-amber-200', 'bg-amber-50', 'text-amber-900', 'border-rose-200', 'bg-rose-50', 'text-rose-800');
                    if (isError) {
                        banner.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
                    } else {
                        banner.classList.add('border-amber-200', 'bg-amber-50', 'text-amber-900');
                    }
                }

                function launchSnap(attempts) {
                    if (typeof window.snap !== 'undefined' && typeof window.snap.pay === 'function') {
                        banner?.classList.add('hidden');
                        window.snap.pay(snapToken, {
                            onSuccess: function () { window.location.href = orderUrl; },
                            onPending: function () { window.location.href = orderUrl; },
                            onError: function () { showBanner('Pembayaran gagal atau dibatalkan. Silakan coba kembali atau gunakan transfer manual.', true); },
                            onClose: function () { showBanner('Jendela pembayaran ditutup. Klik "Perbarui Status Pembayaran" jika Anda sudah membayar.', false); },
                        });
                        return;
                    }
                    if (attempts > 0) {
                        showBanner('Menyiapkan jendela pembayaran Midtrans...', false);
                        setTimeout(function () { launchSnap(attempts - 1); }, 180);
                    } else {
                        showBanner('Midtrans Snap belum termuat. Klik "Perbarui Status Pembayaran" untuk memuat ulang halaman.', true);
                    }
                }

                btn?.addEventListener('click', function () {
                    launchSnap(25);
                });
            })();
        </script>
    @endif
    @if (! $isPaid && ! $isCancelledOrExpired)
        <script>
            (function () {
                const orderUrl = @json(route('portal.store.order', $order['order_code']));
                const initialState = @json($payStatus);
                let checking = false;
                const timer = setInterval(async function () {
                    if (checking || document.visibilityState !== 'visible') return;
                    checking = true;
                    try {
                        const res = await fetch(orderUrl, { credentials: 'same-origin', cache: 'no-store' });
                        if (!res.ok) return;
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextState = doc.querySelector('[data-payment-state]')?.getAttribute('data-payment-state');
                        if (nextState && nextState !== initialState) {
                            clearInterval(timer);
                            window.location.reload();
                        }
                    } catch (_) {} finally {
                        checking = false;
                    }
                }, 7000);
                window.__simdiraCleanups = window.__simdiraCleanups || [];
                window.__simdiraCleanups.push(function () { clearInterval(timer); });
            })();
        </script>
    @endif
@endpush
