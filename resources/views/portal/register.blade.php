@extends('layouts.portal')

@section('title', 'Daftar Akun Mahasiswa · SIMDIRA HIMADIRA')

@section('content')
    <section class="bg-[#F4F7FA] py-14 sm:py-20">
        <div class="mx-auto max-w-lg px-4 sm:px-6">
            <div data-soa="fade-up" class="rounded-xl border border-slate-200 bg-white p-7 sm:p-9">
                <div class="mb-7">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Registrasi Mahasiswa</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Daftar Akun Mahasiswa</h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Buat akun mahasiswa D3 RPLA untuk mengikuti Open Recruitment kepanitiaan atau pengurus HIMADIRA serta mengecek status kelulusan.
                    </p>
                </div>

                <form method="POST" action="{{ route('portal.register.submit') }}" class="space-y-4" novalidate>
                    @csrf
                    <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? request('redirect', '/')) }}">

                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-800">Nama Lengkap</label>
                        <input id="name"
                               type="text"
                               name="name"
                               value="{{ old('name') }}"
                               autocomplete="name"
                               placeholder="Nama lengkap sesuai KTM"
                               required
                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('name') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nim" class="block text-sm font-semibold text-slate-800">NIM</label>
                            <input id="nim"
                                   type="text"
                                   name="nim"
                                   value="{{ old('nim') }}"
                                   placeholder="Nomor Induk Mahasiswa"
                                   required
                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('nim') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                            @error('nim')
                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-semibold text-slate-800">Nomor WhatsApp</label>
                            <input id="phone"
                                   type="tel"
                                   name="phone"
                                   value="{{ old('phone') }}"
                                   autocomplete="tel"
                                   placeholder="08xxxxxxxxxx"
                                   required
                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('phone') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                            @error('phone')
                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800">Email Aktif</label>
                        <input id="email"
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

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="block text-sm font-semibold text-slate-800">Kata Sandi</label>
                            <div class="relative mt-1.5">
                                <input id="password"
                                       type="password"
                                       name="password"
                                       autocomplete="new-password"
                                       placeholder="Minimal 6 karakter"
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

                        <div>
                            <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">Konfirmasi Kata Sandi</label>
                            <div class="relative mt-1.5">
                                <input id="password_confirmation"
                                       type="password"
                                       name="password_confirmation"
                                       autocomplete="new-password"
                                       placeholder="Ulangi kata sandi"
                                       required
                                       class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-16 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                                <button type="button"
                                        data-toggle-pw="password_confirmation"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-[#005DA3]">
                                    Lihat
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Buat Akun Mahasiswa
                        </button>
                    </div>
                </form>

                <div class="mt-6 border-t border-slate-200 pt-6 text-sm text-slate-600">
                    <p>
                        Sudah memiliki akun SIMDIRA?
                        <a href="{{ route('portal.login', ['redirect' => $redirect ?? request('redirect', '/')]) }}"
                           class="font-semibold text-[#005DA3] underline-offset-2 hover:underline">
                            Masuk Akun
                        </a>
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
