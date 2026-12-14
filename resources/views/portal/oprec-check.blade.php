@extends('layouts.portal')

@section('title', 'Cek Status Kelulusan Oprec · SIMDIRA')

@section('content')
    @php
        $oprecStatusLabels = [
            'submitted' => ['label' => 'Lamaran Diterima', 'class' => 'bg-sky-100 text-[#005DA3]'],
            'screening' => ['label' => 'Seleksi Berkas', 'class' => 'bg-amber-100 text-amber-800'],
            'interview' => ['label' => 'Tahap Wawancara', 'class' => 'bg-indigo-100 text-indigo-800'],
            'accepted' => ['label' => 'Diterima', 'class' => 'bg-emerald-100 text-emerald-800'],
            'rejected' => ['label' => 'Belum Diterima', 'class' => 'bg-rose-100 text-rose-800'],
        ];
    @endphp
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('portal.oprec') }}" class="text-sm font-medium text-[#005DA3] hover:underline">&larr; Kembali ke Portal Oprec</a>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Cek Status Seleksi Open Recruitment</h1>
        <p class="mt-1 text-sm text-slate-600">Pantau perkembangan seleksi pengurus maupun kepanitiaan HIMADIRA menggunakan kode daftar atau NIM Anda.</p>

        <form method="GET" action="{{ route('portal.oprec.check') }}" class="mt-5 flex gap-2">
            <input type="text" name="code" value="{{ $code }}" placeholder="Masukkan Kode Daftar (OPR-2026-DEMO1) atau NIM" required
                   class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-[#005DA3]">
            <button type="submit" class="btn-press rounded-xl bg-[#005DA3] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#00447A]">Cek Status</button>
        </form>

        @if ($code !== '')
            @if ($application)
                @php
                    $rawStatus = strtolower((string) ($application['status'] ?? 'submitted'));
                    $statusMeta = $oprecStatusLabels[$rawStatus] ?? ['label' => ucfirst($rawStatus), 'class' => 'bg-amber-100 text-amber-800'];
                    $isKepanitiaan = strtolower((string) ($application['oprec_type'] ?? 'pengurus')) === 'kepanitiaan';
                @endphp
                <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-mono text-xs font-bold text-[#005DA3]">{{ $application['application_code'] }}</p>
                                <span class="rounded bg-[#EDF4FA] px-2 py-0.5 text-[11px] font-semibold text-[#00447A]">
                                    {{ $isKepanitiaan ? 'Oprec Kepanitiaan' : 'Oprec Pengurus' }}
                                </span>
                            </div>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $application['name'] }} ({{ $application['nim'] }})</h2>
                            <p class="text-xs text-slate-500">{{ $application['batch_title'] }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusMeta['class'] }}">
                            {{ $statusMeta['label'] }}
                        </span>
                    </div>

                    <div class="grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                        @if ($isKepanitiaan)
                            <div>
                                <span class="block text-xs text-slate-500">Divisi Kepanitiaan Pilihan</span>
                                <strong>{{ $application['committee_division_choice'] ?: '-' }}</strong>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500">Penanggung Jawab (PIC)</span>
                                <strong>{{ $application['pic_user_name'] ?? 'Panitia Seleksi' }}{{ ! empty($application['pic_division_name']) ? ' (' . $application['pic_division_name'] . ')' : '' }}</strong>
                            </div>
                        @else
                            <div>
                                <span class="block text-xs text-slate-500">Pilihan Biro / Departemen 1</span>
                                <strong>{{ $application['first_division'] ?? '-' }}</strong>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500">Divisi Penempatan</span>
                                <strong>{{ $application['accepted_division'] ?? 'Menunggu Keputusan' }}</strong>
                            </div>
                        @endif
                    </div>

                    @if ($rawStatus === 'accepted')
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">
                            Selamat! Kamu dinyatakan DITERIMA {{ $isKepanitiaan ? 'dalam kepanitiaan' : 'menjadi bagian dari pengurus' }} HIMADIRA. Cek email atau halaman profil untuk informasi selanjutnya.
                        </div>
                    @elseif ($rawStatus === 'rejected')
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                            Terima kasih atas partisipasimu. Kamu belum lolos pada gelombang seleksi ini — tetap semangat untuk kesempatan berikutnya di HIMADIRA!
                        </div>
                    @endif
                </div>
            @else
                <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                    Data pendaftaran dengan kode/NIM <strong>{{ $code }}</strong> tidak ditemukan.
                </div>
            @endif
        @endif
    </div>
@endsection
