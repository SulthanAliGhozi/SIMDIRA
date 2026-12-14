@extends('layouts.portal')

@section('title', 'Verifikasi Keaslian E-Sertifikat · SIMDIRA HIMADIRA')

@section('content')
    @php
        $codeVal = $code ?? '';
        $wasSearched = $searched ?? ($codeVal !== '' || ! empty($certificate));
    @endphp
    <section class="bg-[#F4F7FA] py-14 sm:py-20">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 space-y-6">
            {{-- Form Verifikasi Kode Manual --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Validasi Dokumen Resmi</p>
                <h1 class="mt-1.5 text-2xl font-extrabold text-slate-900">Verifikasi Keaslian E-Sertifikat</h1>
                <p class="mt-1.5 text-sm text-slate-600">
                    Masukkan nomor atau kode sertifikat (mis. <code class="font-mono text-xs text-[#005DA3]">CERT-...</code>) untuk memastikan keaslian sertifikat kegiatan HIMADIRA.
                </p>

                <form method="GET" action="{{ route('portal.certificate.form') }}" class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                    <label for="cert-code-input" class="sr-only">Kode E-Sertifikat</label>
                    <input id="cert-code-input"
                           type="text"
                           name="code"
                           value="{{ $codeVal }}"
                           placeholder="Kode CERT-..., kode tiket EVT-..., atau tempel link QR"
                           required
                           class="min-h-[44px] flex-1 rounded-xl border border-slate-300 bg-white px-4 font-mono text-sm uppercase text-slate-900 placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:border-[#005DA3]">
                    <button type="submit"
                            class="btn-press inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                        Verifikasi Kode
                    </button>
                </form>
            </div>

            @if ($wasSearched)
                @if (! empty($valid) && ! empty($certificate))
                    <div class="overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
                        <div class="bg-[#001D36] px-6 py-5 text-white">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-bold text-emerald-300">
                                TERVERIFIKASI ASLI · HIMADIRA
                            </span>
                            <h2 class="mt-2 text-xl font-extrabold">E-Sertifikat Resmi Terdaftar</h2>
                            <p class="mt-1 font-mono text-xs text-slate-300">{{ $certificate['certificate_code'] }}</p>
                        </div>
                        <div class="p-6">
                            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Nama Penerima</dt>
                                    <dd class="mt-1 font-bold text-slate-900">{{ $certificate['recipient_name'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">NIM</dt>
                                    <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $certificate['recipient_nim'] ?: '-' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Kegiatan</dt>
                                    <dd class="mt-1 font-bold text-[#005DA3]">{{ $certificate['event_title'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Penyelenggara</dt>
                                    <dd class="mt-1 font-medium text-slate-800">{{ $certificate['division_name'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Tanggal Kegiatan</dt>
                                    <dd class="mt-1 font-medium text-slate-800">{{ $certificate['event_date_label'] }}</dd>
                                </div>
                            </dl>

                            <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-100 pt-5">
                                <a href="{{ route('pdf.event-certificate', $certificate['registration_code']) }}"
                                   target="_blank"
                                   class="btn-press inline-flex min-h-[42px] items-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A]">
                                    Unduh E-Sertifikat PDF
                                </a>
                                <a href="{{ route('portal.home') }}"
                                   class="inline-flex min-h-[42px] items-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    Kembali ke Beranda
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl border border-rose-200 bg-white p-8 text-center">
                        <span class="inline-block rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">TIDAK DITEMUKAN</span>
                        <h2 class="mt-3 text-xl font-extrabold text-slate-900">Sertifikat Tidak Valid</h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Kode sertifikat <strong class="font-mono text-slate-900">{{ $codeVal }}</strong> tidak terdaftar atau peserta belum terverifikasi hadir pada kegiatan tersebut.
                        </p>
                        <div class="mt-6">
                            <a href="{{ route('portal.home') }}"
                               class="btn-press inline-flex min-h-[42px] items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 hover:border-[#005DA3] hover:text-[#005DA3]">
                                Kembali ke Beranda
                            </a>
                        </div>
                    </div>
                @endif
            @else
                <div class="text-center">
                    <a href="{{ route('portal.home') }}" class="text-sm font-semibold text-[#005DA3] hover:underline">
                        &larr; Kembali ke Beranda SIMDIRA
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
