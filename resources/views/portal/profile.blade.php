@extends('layouts.portal')

@section('title', 'Profil Saya · SIMDIRA HIMADIRA')

@section('content')
    @php
        $isPengurus = ! empty($user['is_pengurus']);
        $initials = strtoupper(substr(trim((string) ($user['name'] ?? 'U')), 0, 1));
        $myStoreOrders = $myStoreOrders ?? [];
        $myVotes = $myVotes ?? [];

        $avatarRaw = (string) ($user['avatar'] ?? '');
        $avatarUrl = $avatarRaw !== ''
            ? ((str_starts_with($avatarRaw, 'http://') || str_starts_with($avatarRaw, 'https://') || str_starts_with($avatarRaw, '/'))
                ? $avatarRaw
                : asset('storage/' . ltrim($avatarRaw, '/')))
            : '';

        $defaultTab = $errors->any() ? 'settings' : 'events';

        $ticketStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'paid' => ['Lunas', 'bg-emerald-50 text-emerald-700'],
            'free' => ['Gratis', 'bg-emerald-50 text-emerald-700'],
            'expired' => ['Kedaluwarsa', 'bg-rose-50 text-rose-700'],
            'failed' => ['Gagal', 'bg-rose-50 text-rose-700'],
            default => ['Menunggu Pembayaran', 'bg-amber-50 text-amber-800'],
        };

        $oprecStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'accepted' => ['Diterima', 'bg-emerald-50 text-emerald-700'],
            'rejected' => ['Belum Diterima', 'bg-rose-50 text-rose-700'],
            'interview' => ['Wawancara', 'bg-indigo-50 text-indigo-700'],
            'screening' => ['Seleksi Berkas', 'bg-amber-50 text-amber-800'],
            default => ['Terkirim', 'bg-sky-50 text-[#005DA3]'],
        };

        $loanStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'approved' => ['Disetujui', 'bg-sky-50 text-[#005DA3]'],
            'borrowed' => ['Dipinjam', 'bg-indigo-50 text-indigo-700'],
            'returned' => ['Dikembalikan', 'bg-emerald-50 text-emerald-700'],
            'rejected' => ['Ditolak', 'bg-rose-50 text-rose-700'],
            'overdue' => ['Terlambat', 'bg-rose-50 text-rose-700'],
            default => ['Diajukan', 'bg-amber-50 text-amber-800'],
        };

        $aspStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'in_review', 'reviewing' => ['Ditinjau', 'bg-amber-50 text-amber-800'],
            'escalated' => ['Dieskalasi', 'bg-purple-50 text-purple-700'],
            'resolved' => ['Selesai', 'bg-emerald-50 text-emerald-700'],
            default => ['Diterima', 'bg-sky-50 text-[#005DA3]'],
        };

        $storeStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'paid' => ['Lunas', 'bg-emerald-50 text-emerald-700'],
            'awaiting_verification' => ['Menunggu Verifikasi', 'bg-sky-50 text-[#005DA3]'],
            'expired' => ['Kedaluwarsa', 'bg-rose-50 text-rose-700'],
            'failed' => ['Gagal', 'bg-rose-50 text-rose-700'],
            default => ['Menunggu Pembayaran', 'bg-amber-50 text-amber-800'],
        };

        $attStatusLabel = static fn (string $s): array => match (strtolower($s)) {
            'hadir' => ['Hadir', 'bg-emerald-50 text-emerald-700'],
            'izin' => ['Izin', 'bg-amber-50 text-amber-800'],
            'sakit' => ['Sakit', 'bg-sky-50 text-[#005DA3]'],
            default => [ucfirst($s), 'bg-slate-100 text-slate-700'],
        };

        $tabs = [
            ['id' => 'events', 'label' => 'Event & Sertifikat', 'count' => count($myTickets)],
        ];
        if ($isPengurus) {
            $tabs[] = ['id' => 'kas', 'label' => 'Iuran Kas', 'count' => count($myCashDues)];
        }
        $tabs[] = ['id' => 'store', 'label' => 'Dira Store', 'count' => count($myStoreOrders)];
        $tabs[] = ['id' => 'pemira', 'label' => 'Pemira', 'count' => count($myVotes)];
        $tabs[] = ['id' => 'oprec', 'label' => 'Oprec & Inventaris', 'count' => count($myOprecs) + count($myLoans)];
        $tabs[] = ['id' => 'aspirations', 'label' => 'Lapor Dira', 'count' => count($myAspirations)];
        $tabs[] = ['id' => 'settings', 'label' => 'Pengaturan Akun', 'count' => null];
    @endphp

    {{-- Top Editorial Profile Header --}}
    <section class="bg-[#001D36] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div class="flex items-center gap-5" data-soa="fade-right">
                    @if ($avatarUrl !== '')
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $user['name'] }}"
                             width="80"
                             height="80"
                             class="h-20 w-20 shrink-0 rounded-2xl border-2 border-white/25 bg-white/10 object-cover object-top">
                    @else
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border-2 border-white/25 bg-[#005DA3] text-2xl font-extrabold text-white">
                            {{ $initials }}
                        </div>
                    @endif

                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded bg-[#FACC15] px-2.5 py-0.5 font-bold text-[#001D36]">
                                {{ $isPengurus ? 'Pengurus HIMADIRA' : 'Mahasiswa D3 RPLA' }}
                            </span>
                            @if (! empty($user['division_name']))
                                <span class="rounded border border-white/25 px-2.5 py-0.5 font-medium text-sky-100">
                                    {{ $user['division_name'] }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                            {{ $user['name'] }}
                        </h1>
                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-300">
                            <span>NIM: <strong id="profile-nim-text" class="font-mono text-white">{{ $user['nim'] ?? '-' }}</strong></span>
                            <span>{{ $user['email'] }}</span>
                            @if (! empty($user['position']))
                                <span>{{ $user['position'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5" data-soa="fade-left">
                    @if (! empty($user['nim']))
                        <button type="button"
                                id="copy-profile-nim"
                                class="focus-ring-light btn-press inline-flex min-h-[42px] items-center rounded-lg border border-white/35 bg-white/10 px-4 text-xs font-semibold text-white hover:bg-white/20">
                            Salin NIM
                        </button>
                    @endif
                    @if ($isPengurus)
                        <a href="{{ route('portal.attendance') }}"
                           class="focus-ring-light btn-press inline-flex min-h-[42px] items-center rounded-lg bg-[#005DA3] px-4 text-xs font-semibold text-white hover:bg-[#00447A]">
                            Isi Presensi Rapat
                        </a>
                    @else
                        <a href="{{ route('portal.oprec') }}"
                           class="focus-ring-light btn-press inline-flex min-h-[42px] items-center rounded-lg bg-[#005DA3] px-4 text-xs font-semibold text-white hover:bg-[#00447A]">
                            Daftar Oprec
                        </a>
                    @endif
                </div>
            </div>

            {{-- Real-Time Activity Summary Strip --}}
            <div class="mt-8 grid grid-cols-2 gap-3 border-t border-white/15 pt-6 sm:grid-cols-4 {{ $isPengurus ? 'lg:grid-cols-6' : '' }}">
                <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                    <p class="text-xl font-extrabold text-white tabular-nums">{{ (int) ($stats['tickets'] ?? count($myTickets)) }}</p>
                    <p class="text-xs text-slate-300">E-Tiket Event</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                    <p class="text-xl font-extrabold text-white tabular-nums">{{ (int) ($stats['oprecs'] ?? count($myOprecs)) }}</p>
                    <p class="text-xs text-slate-300">Lamaran Oprec</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                    <p class="text-xl font-extrabold text-white tabular-nums">{{ (int) ($stats['loans'] ?? count($myLoans)) }}</p>
                    <p class="text-xs text-slate-300">Pinjam Inventaris</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                    <p class="text-xl font-extrabold text-white tabular-nums">{{ (int) ($stats['aspirations'] ?? count($myAspirations)) }}</p>
                    <p class="text-xs text-slate-300">Tiket Lapor Dira</p>
                </div>
                @if ($isPengurus)
                    <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                        <p class="text-xl font-extrabold text-[#FACC15] tabular-nums">{{ $stats['attendance_rate'] ?? 0 }}%</p>
                        <p class="text-xs text-slate-300">Kehadiran Rapat</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                        <p class="text-xl font-extrabold {{ ((int) ($stats['unpaid_dues'] ?? 0)) > 0 ? 'text-amber-300' : 'text-emerald-300' }} tabular-nums">
                            {{ (int) ($stats['unpaid_dues'] ?? 0) }}
                        </p>
                        <p class="text-xs text-slate-300">Kas Belum Lunas</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Tabbed Main Content --}}
    <section class="bg-[#F4F7FA] py-8 lg:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Interactive Tab Bar --}}
            <div class="mb-6 flex items-center gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xs"
                 role="tablist"
                 aria-label="Navigasi riwayat profil">
                @foreach ($tabs as $tab)
                    @php $isInit = $tab['id'] === $defaultTab; @endphp
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $isInit ? 'true' : 'false' }}"
                            data-profile-tab="{{ $tab['id'] }}"
                            class="profile-tab-btn inline-flex min-h-[40px] shrink-0 items-center gap-2 rounded-xl px-4 text-xs font-bold transition {{ $isInit ? 'bg-[#005DA3] text-white' : 'text-slate-600 hover:bg-[#EDF4FA] hover:text-[#005DA3]' }}">
                        <span>{{ $tab['label'] }}</span>
                        @if ($tab['count'] !== null)
                            <span class="profile-tab-count rounded-full px-2 py-0.5 text-[10px] tabular-nums {{ $isInit ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                                {{ $tab['count'] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- TAB 1: Event & Sertifikat --}}
            <div data-profile-panel="events" class="{{ $defaultTab === 'events' ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">E-Tiket Event &amp; E-Sertifikat Saya</h2>
                        <p class="text-xs text-slate-500">Daftar kegiatan HIMADIRA yang terdaftar dengan NIM atau email Anda.</p>
                    </div>
                    <a href="{{ route('portal.events') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Cari Event &rarr;</a>
                </div>

                @if (! empty($myTickets))
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($myTickets as $tk)
                            @php
                                $tkActive = in_array($tk['payment_status'], ['paid', 'free'], true);
                                [$tkLabel, $tkClass] = $ticketStatusLabel((string) ($tk['payment_status'] ?? 'pending'));
                            @endphp
                            <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-mono font-bold text-[#005DA3]">{{ $tk['registration_code'] }}</span>
                                        <span class="rounded px-2 py-0.5 font-bold {{ $tkClass }}">{{ $tkLabel }}</span>
                                        @if (! empty($tk['is_attended']))
                                            <span class="rounded bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800">Hadir · Sertifikat Siap</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $tk['event_title'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $tk['event_start_label'] }} WIB</p>
                                </div>
                                <div class="flex flex-wrap shrink-0 items-center gap-2">
                                    @if (! empty($tk['is_attended']))
                                        <a href="{{ route('pdf.event-certificate', $tk['registration_code']) }}"
                                           target="_blank"
                                           class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700">
                                            E-Sertifikat PDF
                                        </a>
                                    @endif
                                    @if ($tkActive)
                                        <a href="{{ route('pdf.event-ticket', $tk['registration_code']) }}"
                                           target="_blank"
                                           class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                            Tiket PDF
                                        </a>
                                    @endif
                                    <a href="{{ route('portal.ticket', $tk['registration_code']) }}"
                                       class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                        {{ $tkActive ? 'Buka E-Tiket QR' : 'Bayar / Cek Status' }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 text-sm text-slate-500">Belum ada pendaftaran event atas akun ini.</p>
                @endif
            </div>

            {{-- TAB 2 (Pengurus): Iuran Kas & Presensi Rapat --}}
            @if ($isPengurus)
                <div data-profile-panel="kas" class="{{ $defaultTab === 'kas' ? '' : 'hidden' }} grid gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6">
                        <div class="border-b border-slate-100 pb-4">
                            <h2 class="text-lg font-extrabold text-slate-900">Status Iuran Kas Saya</h2>
                            <p class="text-xs text-slate-500">Bayar iuran kas pengurus via Midtrans atau unggah bukti transfer manual.</p>
                        </div>
                        <div class="mt-4 space-y-2.5">
                            @forelse ($myCashDues as $due)
                                @php
                                    $dueStatus = strtolower((string) ($due['status'] ?? 'unpaid'));
                                    $hasProof = ! empty($due['proof_image']) || $dueStatus === 'pending';
                                @endphp
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 bg-[#F4F7FA] px-4 py-3 text-xs">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $due['period_label'] }}</p>
                                        <p class="text-slate-600">Rp {{ number_format($due['amount'], 0, ',', '.') }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if ($dueStatus === 'paid')
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800">Lunas</span>
                                        @elseif ($hasProof)
                                            <span class="rounded-full bg-sky-100 px-2.5 py-1 font-bold text-[#005DA3]">Menunggu Verifikasi</span>
                                            <a href="{{ route('cash-due.pay', $due['id']) }}"
                                               data-no-spa="true"
                                               class="btn-press rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                                Detail
                                            </a>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 font-bold text-amber-800">Belum Lunas</span>
                                            <a href="{{ route('cash-due.pay', $due['id']) }}"
                                               data-no-spa="true"
                                               class="btn-press rounded-lg bg-[#005DA3] px-3 py-1 font-semibold text-white hover:bg-[#00447A]">
                                                Bayar Kas
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada tagihan iuran kas.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-6">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
                            <div>
                                <h2 class="text-lg font-extrabold text-slate-900">Riwayat Presensi Rapat</h2>
                                <p class="text-xs text-slate-500">Tingkat kehadiran tercatat: <strong>{{ $stats['attendance_rate'] ?? 0 }}%</strong></p>
                            </div>
                            <a href="{{ route('portal.attendance') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Presensi &rarr;</a>
                        </div>
                        <div class="mt-4 space-y-2.5">
                            @forelse ($myAttendances as $att)
                                @php [$attLabel, $attClass] = $attStatusLabel((string) ($att['status'] ?? 'hadir')); @endphp
                                <div class="rounded-xl border border-slate-100 bg-[#F4F7FA] px-4 py-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-bold text-slate-900">{{ $att['meeting_title'] }}</p>
                                        <span class="rounded-full px-2.5 py-0.5 font-bold {{ $attClass }}">{{ $attLabel }}</span>
                                    </div>
                                    <p class="mt-1 text-slate-500">{{ $att['checked_in_label'] }} WIB</p>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada riwayat presensi rapat.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif

            {{-- TAB 3: Dira Store --}}
            <div data-profile-panel="store" class="{{ $defaultTab === 'store' ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Riwayat Pesanan Dira Store</h2>
                        <p class="text-xs text-slate-500">Pesanan PDH, lanyard, dan merchandise resmi Ekraf HIMADIRA.</p>
                    </div>
                    <a href="{{ route('portal.store') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Buka Dira Store &rarr;</a>
                </div>

                @if (! empty($myStoreOrders))
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($myStoreOrders as $ord)
                            @php [$ordLabel, $ordClass] = $storeStatusLabel((string) ($ord['payment_status'] ?? 'pending')); @endphp
                            <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-mono font-bold text-[#005DA3]">{{ $ord['order_code'] }}</span>
                                        <span class="rounded px-2 py-0.5 font-bold {{ $ordClass }}">{{ $ordLabel }}</span>
                                    </div>
                                    <p class="mt-1 text-sm font-bold text-slate-900">
                                        {{ $ord['product_name'] ?? 'Produk Dira Store' }}
                                        ({{ $ord['quantity'] ?? 1 }} pcs{{ ! empty($ord['size']) ? ' · ' . $ord['size'] : '' }})
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Rp {{ number_format((int) ($ord['total_amount'] ?? 0), 0, ',', '.') }}
                                        @if (! empty($ord['created_label'])) · {{ $ord['created_label'] }}@endif
                                    </p>
                                </div>
                                <a href="{{ route('portal.store.order', $ord['order_code']) }}"
                                   class="btn-press inline-flex min-h-[38px] shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                    Detail Invoice
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 text-sm text-slate-500">Belum ada pesanan Dira Store atas akun ini.</p>
                @endif
            </div>

            {{-- TAB 4: Pemira --}}
            <div data-profile-panel="pemira" class="{{ $defaultTab === 'pemira' ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Partisipasi E-Voting Pemira</h2>
                        <p class="text-xs text-slate-500">Bukti partisipasi hak suara Pemira HIMADIRA (pilihan paslon dirahasiakan sesuai asas LUBER JURDIL).</p>
                    </div>
                    <a href="{{ route('portal.pemira') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Buka Halaman Pemira &rarr;</a>
                </div>

                @if (! empty($myVotes))
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($myVotes as $vt)
                            <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-mono font-bold text-emerald-700">{{ $vt['receipt_code'] ?? 'VOTE-VERIFIED' }}</span>
                                        <span class="rounded bg-emerald-50 px-2 py-0.5 font-bold text-emerald-700">Suara Sah Tercatat</span>
                                    </div>
                                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $vt['election_title'] ?? 'Pemira HIMADIRA' }}</p>
                                    @if (! empty($vt['voted_at_label']))
                                        <p class="text-xs text-slate-500">Dicatat pada {{ $vt['voted_at_label'] }} WIB</p>
                                    @endif
                                </div>
                                <a href="{{ route('portal.pemira') }}"
                                   class="btn-press inline-flex min-h-[38px] shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                    Lihat Hasil Pemira
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 text-sm text-slate-500">Belum ada riwayat partisipasi Pemira tercatat pada akun ini.</p>
                @endif
            </div>

            {{-- TAB 5: Oprec & Inventaris --}}
            <div data-profile-panel="oprec" class="{{ $defaultTab === 'oprec' ? '' : 'hidden' }} grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Lamaran Open Recruitment</h2>
                            <p class="text-xs text-slate-500">Status pendaftaran Pengurus &amp; Kepanitiaan Proker HIMADIRA.</p>
                        </div>
                        <a href="{{ route('portal.oprec') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Buka Oprec</a>
                    </div>

                    @if (! empty($myOprecs))
                        <div class="mt-4 divide-y divide-slate-100">
                            @foreach ($myOprecs as $op)
                                @php [$opLabel, $opClass] = $oprecStatusLabel((string) ($op['status'] ?? 'submitted')); @endphp
                                <div class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="font-mono font-bold text-[#005DA3]">{{ $op['application_code'] }}</span>
                                            <span class="rounded bg-[#EDF4FA] px-2 py-0.5 font-semibold text-[#00447A]">
                                                {{ $op['oprec_type'] === 'kepanitiaan' ? 'Kepanitiaan' : 'Pengurus' }}
                                            </span>
                                            <span class="rounded px-2 py-0.5 font-bold {{ $opClass }}">{{ $opLabel }}</span>
                                        </div>
                                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $op['batch_title'] }}</p>
                                        <p class="text-xs text-slate-500">Pilihan: {{ $op['choice'] }} · Dikirim {{ $op['submitted_label'] }}</p>
                                    </div>
                                    <a href="{{ route('portal.oprec.check', ['code' => $op['application_code']]) }}"
                                       class="btn-press inline-flex min-h-[38px] shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                        Detail Status
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">Belum ada lamaran Open Recruitment yang dikirim.</p>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Peminjaman Inventaris</h2>
                            <p class="text-xs text-slate-500">Riwayat pengajuan barang Sekretariat Departemen Ekraf.</p>
                        </div>
                        <a href="{{ route('portal.inventories') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Katalog Ekraf</a>
                    </div>

                    @if (! empty($myLoans))
                        <div class="mt-4 divide-y divide-slate-100">
                            @foreach ($myLoans as $loan)
                                @php [$lLabel, $lClass] = $loanStatusLabel((string) ($loan['status'] ?? 'pending')); @endphp
                                <div class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="font-mono font-bold text-[#005DA3]">{{ $loan['loan_code'] }}</span>
                                            <span class="rounded px-2 py-0.5 font-bold {{ $lClass }}">{{ $lLabel }}</span>
                                        </div>
                                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $loan['inventory_name'] }} ({{ $loan['quantity'] }} unit)</p>
                                        <p class="text-xs text-slate-500">{{ $loan['loan_date_label'] }} s.d. {{ $loan['return_date_label'] }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <a href="{{ route('portal.inventory.track', ['code' => $loan['loan_code']]) }}"
                                           class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                            Lacak
                                        </a>
                                        <a href="{{ route('pdf.inventory-loan', $loan['loan_code']) }}"
                                           target="_blank"
                                           class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg bg-[#005DA3] px-3 text-xs font-semibold text-white hover:bg-[#00447A]">
                                            PDF
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">Belum ada pengajuan peminjaman inventaris atas akun ini.</p>
                    @endif
                </div>
            </div>

            {{-- TAB 6: Lapor Dira --}}
            <div data-profile-panel="aspirations" class="{{ $defaultTab === 'aspirations' ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Riwayat Lapor Dira</h2>
                        <p class="text-xs text-slate-500">Aspirasi dan aduan yang dikirim menggunakan email akun Anda.</p>
                    </div>
                    <a href="{{ route('portal.aspirations') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">Kirim Laporan &rarr;</a>
                </div>

                @if (! empty($myAspirations))
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($myAspirations as $asp)
                            @php [$aLabel, $aClass] = $aspStatusLabel((string) ($asp['status'] ?? 'received')); @endphp
                            <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-mono font-bold text-[#005DA3]">{{ $asp['ticket_code'] }}</span>
                                        <span class="rounded px-2 py-0.5 font-bold {{ $aClass }}">{{ $aLabel }}</span>
                                        @if (! empty($asp['ai_category']))
                                            <span class="text-slate-500">{{ $asp['ai_category'] }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $asp['title'] }}</p>
                                    @if (! empty($asp['official_response']))
                                        <p class="mt-1 line-clamp-2 text-xs text-emerald-700">Tanggapan: {{ $asp['official_response'] }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('portal.aspirations', ['code' => $asp['ticket_code']]) }}"
                                       class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                                        Lacak Progres
                                    </a>
                                    <a href="{{ route('pdf.aspiration-ticket', $asp['ticket_code']) }}"
                                       target="_blank"
                                       class="btn-press inline-flex min-h-[38px] items-center justify-center rounded-lg bg-[#005DA3] px-3.5 text-xs font-semibold text-white hover:bg-[#00447A]">
                                        Cetak PDF
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 text-sm text-slate-500">Belum ada laporan Lapor Dira yang terhubung dengan email akun ini.</p>
                @endif
            </div>

            {{-- TAB 7: Pengaturan Akun --}}
            <div data-profile-panel="settings" class="{{ $defaultTab === 'settings' ? '' : 'hidden' }} mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-slate-900">Pengaturan Profil &amp; Kata Sandi</h2>
                <p class="mt-1 text-xs text-slate-500">Perbarui data kontak atau ganti kata sandi akun SIMDIRA Anda.</p>

                <form method="POST" action="{{ route('portal.profile.update') }}" class="mt-6 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="prof-name" class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                            <input id="prof-name"
                                   type="text"
                                   name="name"
                                   value="{{ old('name', $user['name'] ?? '') }}"
                                   required
                                   class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('name') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                            @error('name')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="prof-username" class="block text-xs font-semibold text-slate-700">Username (Untuk Login)</label>
                            <input id="prof-username"
                                   type="text"
                                   name="username"
                                   value="{{ old('username', $user['username'] ?? '') }}"
                                   placeholder="nama_username"
                                   class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('username') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 font-mono text-sm text-slate-900 focus:border-[#005DA3]">
                            @error('username')
                                <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="prof-nim" class="block text-xs font-semibold text-slate-700">NIM (Terkunci)</label>
                            <input id="prof-nim"
                                   type="text"
                                   value="{{ $user['nim'] ?? '-' }}"
                                   disabled
                                   class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 font-mono text-sm text-slate-500">
                        </div>

                        <div>
                            <label for="prof-email" class="block text-xs font-semibold text-slate-700">Email Akun</label>
                            <input id="prof-email"
                                   type="email"
                                   value="{{ $user['email'] ?? '' }}"
                                   disabled
                                   class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-500">
                        </div>
                    </div>

                    <div>
                        <label for="prof-phone" class="block text-xs font-semibold text-slate-700">Nomor WhatsApp / HP</label>
                        <input id="prof-phone"
                               type="text"
                               name="phone"
                               value="{{ old('phone', $user['phone'] ?? '') }}"
                               required
                               class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('phone') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                        @error('phone')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="border-t border-slate-200 pt-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Ganti Kata Sandi (Opsional)</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="prof-cur-pw" class="block text-xs font-semibold text-slate-700">Kata Sandi Saat Ini</label>
                                <input id="prof-cur-pw"
                                       type="password"
                                       name="current_password"
                                       autocomplete="current-password"
                                       class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('current_password') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                @error('current_password')
                                    <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="prof-new-pw" class="block text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                                <input id="prof-new-pw"
                                       type="password"
                                       name="new_password"
                                       autocomplete="new-password"
                                       class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('new_password') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                @error('new_password')
                                    <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="prof-new-pw-conf" class="block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                                <input id="prof-new-pw-conf"
                                       type="password"
                                       name="new_password_confirmation"
                                       autocomplete="new-password"
                                       class="mt-1 min-h-[42px] w-full rounded-lg border {{ $errors->has('new_password_confirmation') ? 'border-rose-500' : 'border-slate-300' }} px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                @error('new_password_confirmation')
                                    <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="btn-press inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                            Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (function () {
                const btn = document.getElementById('copy-profile-nim');
                const nim = document.getElementById('profile-nim-text');
                if (btn && nim && navigator.clipboard) {
                    btn.addEventListener('click', function () {
                        navigator.clipboard.writeText(nim.textContent.trim()).then(function () {
                            const prev = btn.textContent;
                            btn.textContent = 'NIM Tersalin';
                            setTimeout(function () { btn.textContent = prev; }, 1600);
                        });
                    });
                }

                const tabBtns = Array.from(document.querySelectorAll('.profile-tab-btn'));
                const panels = Array.from(document.querySelectorAll('[data-profile-panel]'));

                function activateTab(tabId) {
                    tabBtns.forEach(function (b) {
                        const active = b.getAttribute('data-profile-tab') === tabId;
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                        b.classList.toggle('bg-[#005DA3]', active);
                        b.classList.toggle('text-white', active);
                        b.classList.toggle('text-slate-600', !active);
                        b.classList.toggle('hover:bg-[#EDF4FA]', !active);
                        b.classList.toggle('hover:text-[#005DA3]', !active);

                        const badge = b.querySelector('.profile-tab-count');
                        if (badge) {
                            badge.classList.toggle('bg-white/20', active);
                            badge.classList.toggle('text-white', active);
                            badge.classList.toggle('bg-slate-100', !active);
                            badge.classList.toggle('text-slate-600', !active);
                        }
                    });

                    panels.forEach(function (p) {
                        const match = p.getAttribute('data-profile-panel') === tabId;
                        p.classList.toggle('hidden', !match);
                    });
                }

                tabBtns.forEach(function (b) {
                    b.addEventListener('click', function () {
                        const id = b.getAttribute('data-profile-tab');
                        if (id) activateTab(id);
                    });
                });
            })();
        </script>
    @endpush
@endsection
