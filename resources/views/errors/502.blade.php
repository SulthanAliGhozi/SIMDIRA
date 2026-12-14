<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>502 Bad Gateway — Backend API SIMDIRA Tidak Aktif</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6">
    <div class="max-w-xl w-full rounded-2xl border border-rose-500/30 bg-slate-900 p-8 shadow-2xl space-y-5">
        <div class="inline-flex items-center gap-2 rounded-full bg-rose-500/15 px-3 py-1 text-xs font-bold text-rose-400">
            <span class="h-2 w-2 rounded-full bg-rose-500"></span>
            HTTP 502 BAD GATEWAY
        </div>

        <h1 class="text-2xl font-extrabold text-white">Backend REST API (Port 8001) Tidak Aktif</h1>

        <p class="text-sm leading-relaxed text-slate-300">
            {{ $message ?? 'Seluruh data SIMDIRA dikonsumsi secara langsung dari Backend REST API. Karena layanan backend pada Port 8001 sedang mati, data tidak dapat ditampilkan.' }}
        </p>

        <div class="rounded-xl border border-slate-700 bg-slate-950 p-4 font-mono text-xs text-emerald-400 space-y-1">
            <p class="text-slate-400"># Jalankan Backend REST API SIMDIRA di terminal terpisah:</p>
            <p>cd /home/ali/project/SIMDIRA/backend</p>
            <p>php artisan serve --host=127.0.0.1 --port=8001</p>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <a href="{{ url()->current() }}" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-500">
                Coba Muat Ulang
            </a>
            <a href="{{ url('/') }}" class="rounded-xl border border-slate-700 px-5 py-2.5 text-sm font-semibold text-slate-300 hover:bg-slate-800">
                Ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
