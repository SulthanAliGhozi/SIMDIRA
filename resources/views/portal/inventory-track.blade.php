@extends('layouts.portal')

@section('title', 'Lacak Peminjaman Inventaris · SIMDIRA')

@section('content')
    @php
        $statusMap = [
            'pending' => ['label' => 'Diajukan', 'step' => 1, 'badge' => 'bg-amber-100 text-amber-800'],
            'approved' => ['label' => 'Disetujui', 'step' => 2, 'badge' => 'bg-sky-100 text-[#005DA3]'],
            'borrowed' => ['label' => 'Dipinjam', 'step' => 3, 'badge' => 'bg-indigo-100 text-indigo-800'],
            'returned' => ['label' => 'Dikembalikan', 'step' => 4, 'badge' => 'bg-emerald-100 text-emerald-800'],
            'rejected' => ['label' => 'Ditolak', 'step' => -1, 'badge' => 'bg-rose-100 text-rose-800'],
            'overdue' => ['label' => 'Terlambat Kembali', 'step' => 3, 'badge' => 'bg-rose-100 text-rose-800'],
        ];
        $steps = [
            1 => 'Diajukan',
            2 => 'Disetujui',
            3 => 'Dipinjam',
            4 => 'Dikembalikan',
        ];
    @endphp
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('portal.inventories') }}" class="text-sm font-medium text-[#005DA3] hover:underline">&larr; Kembali ke Katalog Inventaris</a>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Lacak Status Peminjaman Inventaris</h1>
        <p class="mt-1 text-sm text-slate-600">Masukkan kode peminjaman untuk memantau persetujuan dan status pengembalian barang.</p>

        <form method="GET" action="{{ route('portal.inventory.track') }}" class="mt-5 flex gap-2">
            <input type="text" name="code" value="{{ $code }}" placeholder="Masukkan Kode Pinjam (contoh: INV-2026-DEMO1)" required
                   class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-mono uppercase focus:border-[#005DA3]">
            <button type="submit" class="btn-press rounded-xl bg-[#005DA3] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#00447A]">Lacak</button>
        </form>

        @if ($code !== '')
            @if ($loan)
                @php
                    $rawStatus = strtolower((string) ($loan['status'] ?? 'pending'));
                    $meta = $statusMap[$rawStatus] ?? ['label' => ucfirst($rawStatus), 'step' => 1, 'badge' => 'bg-[#EDF4FA] text-[#00447A]'];
                    $currentStep = $meta['step'];
                @endphp
                <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-mono text-sm font-bold text-[#005DA3]">{{ $loan['loan_code'] }}</p>
                            <h2 class="text-lg font-bold text-slate-900">{{ $loan['inventory_name'] }} ({{ $loan['quantity'] }} unit)</h2>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                    </div>

                    {{-- Stepper Progres Visual --}}
                    @if ($currentStep > 0)
                        <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-4">
                            <p class="mb-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">Progres Peminjaman</p>
                            <ol class="grid grid-cols-4 gap-2">
                                @foreach ($steps as $num => $stepLabel)
                                    @php
                                        $done = $currentStep >= $num;
                                        $isCurrent = $currentStep === $num;
                                    @endphp
                                    <li class="flex flex-col items-center text-center">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-extrabold {{ $done ? 'bg-[#005DA3] text-white' : 'border border-slate-300 bg-white text-slate-400' }} {{ $isCurrent ? 'ring-4 ring-[#005DA3]/20' : '' }}">
                                            {{ $num }}
                                        </span>
                                        <span class="mt-1.5 text-[11px] font-semibold {{ $done ? 'text-[#001D36]' : 'text-slate-400' }}">
                                            {{ $stepLabel }}
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @else
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-medium text-rose-800">
                            Pengajuan peminjaman ini ditolak oleh Departemen Ekraf. Periksa catatan logistik di bawah atau ajukan kembali dengan jadwal lain.
                        </div>
                    @endif

                    <div class="grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                        <div><span class="block text-xs text-slate-500">Peminjam</span><strong>{{ $loan['borrower_name'] }}</strong></div>
                        <div><span class="block text-xs text-slate-500">Instansi</span><strong>{{ $loan['organization'] }}</strong></div>
                        <div><span class="block text-xs text-slate-500">Tanggal Pinjam</span><strong>{{ $loan['loan_date_label'] }}</strong></div>
                        <div><span class="block text-xs text-slate-500">Rencana Kembali</span><strong>{{ $loan['expected_return_label'] }}</strong></div>
                    </div>

                    @if (! empty($loan['notes']))
                        <p class="text-sm text-slate-600"><strong>Catatan Logistik:</strong> {{ $loan['notes'] }}</p>
                    @endif

                    <a href="{{ route('pdf.inventory-loan', $loan['loan_code']) }}" target="_blank" class="btn-press inline-flex items-center gap-2 rounded-xl bg-[#001D36] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#005DA3]">
                        Cetak Surat Bukti Peminjaman (PDF)
                    </a>
                </div>
            @else
                <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                    Kode peminjaman <strong>{{ $code }}</strong> tidak ditemukan.
                </div>
            @endif
        @endif
    </div>
@endsection
