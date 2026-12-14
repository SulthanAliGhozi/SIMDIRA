@extends('layouts.portal')

@section('title', 'Atur Ulang Kata Sandi · SIMDIRA HIMADIRA')

@section('content')
    <section class="bg-[#F4F7FA] py-14 sm:py-20">
        <div class="mx-auto max-w-md px-4 sm:px-6">
            <div data-soa="fade-up" class="rounded-xl border border-slate-200 bg-white p-7 sm:p-9">
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Pemulihan Akun</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Atur Ulang Kata Sandi</h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Masukkan kata sandi baru yang kuat untuk mengamankan akun SIMDIRA Anda.
                    </p>
                </div>

                <form method="POST" action="{{ route('portal.password.update') }}" class="space-y-4" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ old('token', $token ?? '') }}">

                    <div>
                        <label for="reset-email" class="block text-sm font-semibold text-slate-800">Email Akun</label>
                        <input id="reset-email"
                               type="email"
                               name="email"
                               value="{{ old('email', $email ?? '') }}"
                               autocomplete="email"
                               placeholder="nama@student.telkomuniversity.ac.id"
                               required
                               class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('email') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reset-password" class="block text-sm font-semibold text-slate-800">Kata Sandi Baru</label>
                        <div class="relative mt-1.5">
                            <input id="reset-password"
                                   type="password"
                                   name="password"
                                   autocomplete="new-password"
                                   placeholder="Minimal 6 karakter"
                                   required
                                   class="min-h-[44px] w-full rounded-lg border {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-300' }} bg-white pl-3.5 pr-16 text-sm text-slate-900 focus:border-[#005DA3]">
                            <button type="button"
                                    data-toggle-pw="reset-password"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-[#005DA3]">
                                Lihat
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reset-password-confirm" class="block text-sm font-semibold text-slate-800">Konfirmasi Kata Sandi Baru</label>
                        <div class="relative mt-1.5">
                            <input id="reset-password-confirm"
                                   type="password"
                                   name="password_confirmation"
                                   autocomplete="new-password"
                                   placeholder="Ulangi kata sandi baru"
                                   required
                                   class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-16 text-sm text-slate-900 focus:border-[#005DA3]">
                            <button type="button"
                                    data-toggle-pw="reset-password-confirm"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-[#005DA3]">
                                Lihat
                            </button>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Simpan Kata Sandi Baru
                        </button>
                    </div>
                </form>

                <div class="mt-6 border-t border-slate-200 pt-5 text-sm text-slate-600">
                    <a href="{{ route('portal.login') }}" class="font-semibold text-[#005DA3] hover:underline">
                        &larr; Kembali ke halaman Masuk
                    </a>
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
