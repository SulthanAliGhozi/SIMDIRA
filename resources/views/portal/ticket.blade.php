@extends('layouts.portal')

@section('title', 'E-Tiket ' . $registration['registration_code'] . ' · SIMDIRA HIMADIRA')

@section('content')
    @php
        $status = strtolower((string) ($registration['payment_status'] ?? 'pending'));
        $isActive = in_array($status, ['paid', 'free'], true);
        $isPending = $status === 'pending';
        $isExpiredOrFailed = in_array($status, ['expired', 'failed'], true);

        $statusLabel = match ($status) {
            'paid' => 'Lunas · Tiket Aktif',
            'free' => 'Gratis · Tiket Aktif',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Dibatalkan / Gagal',
            default => 'Menunggu Pembayaran',
        };

        $statusBadgeClass = match (true) {
            $isActive => 'bg-emerald-500/15 text-emerald-200 border-emerald-400/40',
            $isExpiredOrFailed => 'bg-rose-500/15 text-rose-200 border-rose-400/40',
            default => 'bg-[#FACC15]/15 text-[#FACC15] border-[#FACC15]/40',
        };
        $logoHimadiraUrl = \App\Models\OrganizationSetting::mediaUrl('logo_himadira', 'himadira/logos/logo-himadira.png');
        $hasEventSlug = ! empty($registration['event_slug']);
    @endphp

    {{-- Top Editorial Header --}}
    <section class="bg-[#001529] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#0077CC] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <a href="{{ $hasEventSlug ? route('portal.event.detail', $registration['event_slug']) : route('portal.events') }}"
               class="focus-ring-light inline-flex min-h-[36px] items-center gap-1.5 text-sm font-semibold text-sky-200 hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                {{ $hasEventSlug ? 'Kembali ke Detail Event' : 'Kembali ke Daftar Event' }}
            </a>

            <div class="mt-4 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-300">
                        E-Tiket Kegiatan · {{ $registration['division_name'] ?? 'HIMADIRA' }}
                    </p>
                    <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        {{ $registration['event_title'] }}
                    </h1>
                </div>
                <span class="inline-flex shrink-0 items-center self-start rounded-lg border px-3 py-1.5 text-xs font-bold uppercase tracking-wider sm:self-auto {{ $statusBadgeClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
        </div>
    </section>

    {{-- Boarding-Pass Ticket Layout --}}
    <section class="bg-[#F4F7FA] py-10 lg:py-14" data-payment-state="{{ $status }}">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-12">
                {{-- Left: Official Participant & Schedule Pass --}}
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-7">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <img src="{{ $logoHimadiraUrl }}"
                                 alt="Logo HIMADIRA"
                                 width="36"
                                 height="36"
                                 class="h-9 w-9 object-contain">
                            <div class="leading-tight">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Kode Registrasi</p>
                                <p id="ticket-code-text" class="font-mono text-lg font-extrabold tracking-wide text-slate-900">
                                    {{ $registration['registration_code'] }}
                                </p>
                            </div>
                        </div>
                        <button type="button"
                                id="copy-ticket-code"
                                class="btn-press inline-flex min-h-[38px] items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                            Salin Kode
                        </button>
                    </div>

                    <div class="p-6">
                        <dl class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Peserta</dt>
                                <dd class="mt-1 text-sm font-bold text-slate-900">{{ $registration['name'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt>
                                <dd class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $registration['nim'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Pelaksanaan</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">
                                    {{ $registration['event_start_label'] }} WIB
                                    @if (! empty($registration['event_end_label']))
                                        s.d. {{ $registration['event_end_label'] }} WIB
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Lokasi</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $registration['event_location'] ?? 'Telkom University' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Email</dt>
                                <dd class="mt-1 text-sm text-slate-700">{{ $registration['email'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Biaya HTM</dt>
                                <dd class="mt-1 text-sm font-extrabold text-[#005DA3]">
                                    {{ ($registration['amount_paid'] ?? 0) > 0 ? 'Rp ' . number_format($registration['amount_paid'], 0, ',', '.') : 'Gratis' }}
                                </dd>
                            </div>
                        </dl>

                        @if (! empty($registration['midtrans_order_id']))
                            <div class="mt-6 border-t border-dashed border-slate-200 pt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                <span>ID Transaksi Midtrans: <strong class="font-mono text-slate-700">{{ $registration['midtrans_order_id'] }}</strong></span>
                                @if (! empty($registration['payment_type']))
                                    <span class="uppercase">Metode: <strong class="text-slate-700">{{ str_replace('_', ' ', $registration['payment_type']) }}</strong></span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Right: Actionable Payment / Active QR Code Card --}}
                <div class="lg:col-span-5">
                    @if ($isActive && $qrDataUri)
                        <div class="flex h-full flex-col items-center justify-between rounded-2xl border border-emerald-200 bg-white p-6 text-center">
                            <div>
                                <span class="inline-block rounded-md bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-700">
                                    E-Tiket Siap Digunakan
                                </span>
                                <h2 class="mt-3 text-lg font-extrabold text-slate-900">QR Code Check-In</h2>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                    Tunjukkan QR Code ini kepada panitia saat registrasi ulang di lokasi acara.
                                </p>
                            </div>

                            <div class="my-6 rounded-xl border border-slate-200 bg-white p-4">
                                <img src="{{ $qrDataUri }}"
                                     alt="QR Code E-Tiket {{ $registration['registration_code'] }}"
                                     width="192"
                                     height="192"
                                     class="mx-auto h-48 w-48 object-contain">
                            </div>

                            <div class="w-full space-y-2">
                                <a href="{{ route('pdf.event-ticket', $registration['registration_code']) }}"
                                   target="_blank"
                                   class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                    Cetak / Unduh E-Tiket PDF
                                </a>
                                @if (! empty($registration['is_attended']))
                                    <a href="{{ route('pdf.event-certificate', $registration['registration_code']) }}"
                                       target="_blank"
                                       class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">
                                        Unduh E-Sertifikat Resmi (PDF)
                                    </a>
                                @endif
                                <a href="{{ route('portal.events') }}"
                                   class="inline-flex min-h-[40px] w-full items-center justify-center text-xs font-semibold text-slate-600 hover:text-[#005DA3]">
                                    Lihat Event Lainnya
                                </a>
                            </div>
                        </div>
                    @elseif ($isExpiredOrFailed)
                        <div class="flex h-full flex-col justify-between rounded-2xl border border-rose-200 bg-white p-6">
                            <div>
                                <span class="inline-block rounded-md bg-rose-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-rose-700">
                                    {{ $status === 'expired' ? 'Waktu Pembayaran Habis' : 'Pembayaran Gagal' }}
                                </span>
                                <h2 class="mt-3 text-lg font-extrabold text-slate-900">Transaksi Tidak Dapat Dilanjutkan</h2>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                    Tagihan HTM untuk kode registrasi ini telah {{ $status === 'expired' ? 'kedaluwarsa' : 'dibatalkan' }}. Silakan lakukan pendaftaran ulang melalui halaman event.
                                </p>
                            </div>

                            <div class="mt-6">
                                <a href="{{ ! empty($registration['event_slug']) ? route('portal.event.detail', $registration['event_slug']) : route('portal.events') }}"
                                   class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                    Daftar Ulang Event
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="flex h-full flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6">
                            <div>
                                <span class="inline-block rounded-md bg-[#EDF4FA] px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#005DA3]">
                                    Pembayaran Midtrans
                                </span>
                                <h2 class="mt-3 text-lg font-extrabold text-slate-900">Selesaikan Pembayaran HTM</h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                    Bayar menggunakan QRIS, Virtual Account, atau e-wallet melalui Midtrans Snap. E-Tiket QR Code aktif otomatis setelah pembayaran terverifikasi.
                                </p>

                                <div class="mt-5 rounded-xl border border-slate-200 bg-[#F4F7FA] p-4">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600">Total Tagihan</span>
                                        <span class="text-lg font-extrabold text-slate-900 tabular-nums">
                                            Rp {{ number_format($registration['amount_paid'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 space-y-2.5">
                                @if ($isMidtransReal && ! empty($registration['midtrans_snap_token']))
                                    <button id="pay-snap-btn"
                                            type="button"
                                            class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                                        Bayar Sekarang
                                    </button>
                                @else
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                        Token pembayaran belum tersedia. Hubungi panitia atau coba muat ulang halaman.
                                    </div>
                                @endif

                                <div id="ticket-snap-notice" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"></div>

                                <a href="{{ route('portal.ticket', $registration['registration_code']) }}"
                                   data-no-spa="true"
                                   class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                    Perbarui Status Pembayaran
                                </a>

                                <p class="pt-1 text-center text-[11px] leading-relaxed text-slate-500">
                                    Sudah menyelesaikan transaksi di Midtrans? Klik Perbarui Status Pembayaran untuk menyinkronkan status dari server Midtrans.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        @if ($isPending && $isMidtransReal && ! empty($registration['midtrans_snap_token']))
            <script src="{{ $midtransSnapJs }}" data-client-key="{{ $midtransClientKey }}"></script>
        @endif
        <script>
            (function () {
                const copyBtn = document.getElementById('copy-ticket-code');
                const codeEl = document.getElementById('ticket-code-text');
                if (copyBtn && codeEl && navigator.clipboard) {
                    copyBtn.addEventListener('click', function () {
                        navigator.clipboard.writeText(codeEl.textContent.trim()).then(function () {
                            const prev = copyBtn.textContent;
                            copyBtn.textContent = 'Tersalin';
                            setTimeout(function () { copyBtn.textContent = prev; }, 1800);
                        });
                    });
                }

                const payBtn = document.getElementById('pay-snap-btn');
                const noticeEl = document.getElementById('ticket-snap-notice');
                const snapToken = @json($registration['midtrans_snap_token'] ?? '');
                const ticketUrl = @json(route('portal.ticket', $registration['registration_code']));

                function showNotice(msg) {
                    if (!noticeEl) return;
                    noticeEl.textContent = msg;
                    noticeEl.classList.remove('hidden');
                }

                function launchSnapWithRetry(attempts) {
                    if (typeof window.snap !== 'undefined' && typeof window.snap.pay === 'function') {
                        if (noticeEl) noticeEl.classList.add('hidden');
                        window.snap.pay(snapToken, {
                            onSuccess: function () { window.location.href = ticketUrl; },
                            onPending: function () { window.location.href = ticketUrl; },
                            onError: function () { showNotice('Pembayaran gagal atau dibatalkan. Silakan coba kembali.'); },
                            onClose: function () { window.location.href = ticketUrl; },
                        });
                        return;
                    }
                    if (attempts > 0) {
                        showNotice('Menyiapkan jendela pembayaran Midtrans...');
                        setTimeout(function () { launchSnapWithRetry(attempts - 1); }, 180);
                    } else {
                        showNotice('Midtrans Snap belum termuat. Klik "Perbarui Status Pembayaran" untuk memuat ulang halaman.');
                    }
                }

                if (payBtn && snapToken) {
                    payBtn.addEventListener('click', function () {
                        launchSnapWithRetry(25);
                    });
                }

                @if ($isPending)
                    // Auto-poll setiap 7 detik selama menunggu pembayaran agar E-Tiket QR langsung muncul otomatis setelah bayar
                    let statusPolling = false;
                    const statusTimer = setInterval(async function () {
                        if (statusPolling || document.visibilityState !== 'visible') return;
                        statusPolling = true;
                        try {
                            const res = await fetch(ticketUrl, { credentials: 'same-origin', cache: 'no-store' });
                            if (!res.ok) return;
                            const html = await res.text();
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const nextState = doc.querySelector('[data-payment-state]')?.getAttribute('data-payment-state');
                            if (nextState && nextState !== 'pending') {
                                clearInterval(statusTimer);
                                window.location.reload();
                            }
                        } catch (_) {} finally {
                            statusPolling = false;
                        }
                    }, 7000);
                    window.__simdiraCleanups = window.__simdiraCleanups || [];
                    window.__simdiraCleanups.push(function () { clearInterval(statusTimer); });
                @endif
            })();
        </script>
    @endpush
@endsection
