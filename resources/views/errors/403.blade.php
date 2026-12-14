<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — SIMDIRA HIMADIRA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#001D36] text-slate-100 flex items-center justify-center p-6">
    <div class="max-w-xl w-full overflow-hidden rounded-2xl border border-rose-500/30 bg-[#001529] shadow-2xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="p-8 space-y-5">
            <div class="inline-flex items-center gap-2 rounded-full bg-rose-500/15 px-3 py-1 text-xs font-bold text-rose-300">
                <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                HTTP 403 · AKSES DIBATASI
            </div>

            <h1 class="text-2xl font-extrabold text-white sm:text-3xl">Anda Tidak Memiliki Izin Mengakses Halaman Ini</h1>

            <p class="text-sm leading-relaxed text-slate-300">
                {{ $exception->getMessage() ?: 'Sumber daya atau dokumen ini dibatasi khusus untuk pengurus HIMADIRA atau pemilik akun terkait.' }}
            </p>

            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                    Kembali ke Beranda
                </a>
                <a href="{{ url('/login') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-white/20 px-5 text-sm font-semibold text-slate-200 hover:bg-white/10">
                    Masuk Akun Lain
                </a>
            </div>
        </div>
    </div>
</body>
</html>
