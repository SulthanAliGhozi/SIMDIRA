@extends('layouts.portal')

@section('title', 'Lupa Kata Sandi · SIMDIRA HIMADIRA')

@section('content')
    <section class="bg-[#F4F7FA] py-14 sm:py-20">
        <div class="mx-auto max-w-md px-4 sm:px-6">
            <div data-soa="fade-up" class="rounded-xl border border-slate-200 bg-white p-7 sm:p-9">
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Pemulihan Akun</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Lupa Kata Sandi?</h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Masukkan alamat email yang terdaftar pada akun SIMDIRA Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
                    </p>
                </div>

                <form method="POST" action="{{ route('portal.password.email') }}" class="space-y-5" novalidate>
                    @csrf
                    <div>
                        <label for="forgot-email" class="block text-sm font-semibold text-slate-800">Email Akun</label>
                        <input id="forgot-email"
                               type="email"
                               name="email"
                               value="{{ old('email') }}"
                               autocomplete="email"
                               placeholder="nama@student.telkomuniversity.ac.id"
                               required
                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('email') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Kirim Tautan Atur Ulang
                    </button>
                </form>

                <div class="mt-6 border-t border-slate-200 pt-5 text-sm text-slate-600">
                    <a href="{{ route('portal.login') }}" class="font-semibold text-[#005DA3] hover:underline">
                        &larr; Kembali ke halaman Masuk
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
