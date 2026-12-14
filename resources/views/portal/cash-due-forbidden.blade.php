@extends('layouts.portal')

@section('title', 'Akses Tagihan Ditolak · SIMDIRA HIMADIRA')

@section('content')
    <section class="bg-[#F4F7FA] py-16 lg:py-24">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-rose-200 bg-white p-7 sm:p-9">
                <span class="inline-block rounded-md bg-rose-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-rose-700">
                    403 · Akses Dibatasi
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">
                    Tagihan Bukan Milik Akun Anda
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    {{ $message }}
                </p>

                <div class="mt-5 rounded-xl border border-slate-200 bg-[#F4F7FA] p-4 text-xs leading-relaxed text-slate-600">
                    Saat ini Anda masuk sebagai <strong class="text-slate-900">{{ $currentUserName }}</strong>.
                    Untuk menjaga akurasi pencatatan iuran kas pengurus, pembayaran Midtrans hanya diizinkan oleh pemilik tagihan.
                    Jika Anda pengurus Adkeu/Admin yang ingin menagih pengurus lain, gunakan tombol <strong>Tagih WA</strong> di panel admin agar pengurus terkait membayar dari akunnya sendiri.
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('portal.profile') }}"
                       class="btn-press inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Buka Profil Saya
                    </a>
                    <a href="{{ route('portal.home') }}"
                       class="btn-press inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
