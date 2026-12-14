<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Halaman Tidak Ditemukan — SIMDIRA HIMADIRA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#001D36] text-slate-100 flex items-center justify-center p-6">
    <div class="max-w-xl w-full overflow-hidden rounded-2xl border border-white/15 bg-[#001529] shadow-2xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="p-8 space-y-5">
            <div class="inline-flex items-center gap-2 rounded-full bg-[#FACC15]/15 px-3 py-1 text-xs font-bold text-[#FACC15]">
                <span class="h-2 w-2 rounded-full bg-[#FACC15]"></span>
                HTTP 404 · HALAMAN TIDAK DITEMUKAN
            </div>

            <h1 class="text-2xl font-extrabold text-white sm:text-3xl">Tautan yang Anda Cari Tidak Tersedia</h1>

            <p class="text-sm leading-relaxed text-slate-300">
                Halaman, kode tiket, atau data yang Anda akses mungkin sudah dipindahkan, dihapus, atau alamat URL keliru diketik.
            </p>

            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                    Kembali ke Beranda
                </a>
                <a href="{{ url('/event') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-white/20 px-5 text-sm font-semibold text-slate-200 hover:bg-white/10">
                    Jelajahi Event HIMADIRA
                </a>
            </div>
        </div>
    </div>
</body>
</html>
