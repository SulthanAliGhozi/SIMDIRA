@extends('layouts.portal')

@section('title', 'Masuk Akun · SIMDIRA HIMADIRA')

@section('content')
    <section class="bg-[#F4F7FA] py-14 sm:py-20">
        <div class="mx-auto max-w-md px-4 sm:px-6">
            <div data-soa="fade-up" class="rounded-xl border border-slate-200 bg-white p-7 sm:p-9">
                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Portal Akun SIMDIRA</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Masuk ke SIMDIRA</h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Mahasiswa aktif dapat masuk untuk mendaftar Open Recruitment dan memantau status seleksi. Pengurus HIMADIRA menggunakan akun pengurus untuk presensi rapat.
                    </p>
                </div>

                <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-5" novalidate>
                    @csrf
                    <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? request('redirect', '/')) }}">

                    <div>
                        <label for="login" class="block text-sm font-semibold text-slate-800">Email atau Username</label>
                        <input id="login"
                               type="text"
                               name="login"
                               value="{{ old('login', old('email')) }}"
                               autocomplete="username"
                               placeholder="username atau nama@student.telkomuniversity.ac.id"
                               required
                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('login') || $errors->has('email') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                        @error('login')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="password" class="block text-sm font-semibold text-slate-800">Kata Sandi</label>
                            <a href="{{ route('portal.password.request') }}" class="text-xs font-semibold text-[#005DA3] hover:underline">
                                Lupa kata sandi?
                            </a>
                        </div>
                        <div class="relative mt-1.5">
                            <input id="password"
                                   type="password"
                                   name="password"
                                   autocomplete="current-password"
                                   placeholder="Masukkan kata sandi akun Anda"
                                   required
                                   class="min-h-[44px] w-full rounded-lg border {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-300' }} bg-white pl-3.5 pr-16 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                            <button type="button"
                                    data-toggle-pw="password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-[#005DA3]">
                                Lihat
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                        Masuk Akun
                    </button>
                </form>

                <div class="mt-6 space-y-3 border-t border-slate-200 pt-6 text-sm text-slate-600">
                    <p>
                        Belum memiliki akun mahasiswa?
                        <a href="{{ route('portal.register', ['redirect' => $redirect ?? request('redirect', '/')]) }}"
                           class="font-semibold text-[#005DA3] underline-offset-2 hover:underline">
                            Daftar Akun Mahasiswa
                        </a>
                    </p>
                    <p class="text-xs text-slate-500">
                        Pengurus yang mengelola konten kabinet dapat membuka
                        <a href="{{ url('/admin') }}" data-no-spa="true" class="font-semibold text-slate-700 underline-offset-2 hover:text-[#005DA3] hover:underline">
                            Panel Pengurus
                        </a>.
                    </p>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (function () {
                document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const target = document.getElementById(btn.getAttribute('data-toggle-pw'));
                        if (!target) return;
                        const isHidden = target.type === 'password';
                        target.type = isHidden ? 'text' : 'password';
                        btn.textContent = isHidden ? 'Sembunyi' : 'Lihat';
                    });
                });
            })();
        </script>
    @endpush
@endsection
