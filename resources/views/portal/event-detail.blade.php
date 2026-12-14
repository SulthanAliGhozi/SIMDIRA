@extends('layouts.portal')

@section('title', $event['title'] . ' · SIMDIRA')

@section('content')
    @php
        $portalUser = session('portal_user');
    @endphp
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('portal.events') }}" class="text-sm font-medium text-[#005DA3] hover:underline">&larr; Kembali ke Daftar Event</a>

        <div class="mt-4 grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                <span class="rounded-full px-3 py-1 text-xs font-semibold text-white" style="background-color: {{ $event['tag_color'] ?? '#005DA3' }}">
                    {{ $event['division_name'] }}
                </span>
                <h1 class="mt-3 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $event['title'] }}</h1>
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $event['description'] }}</p>

                <div class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                    <div><span class="text-slate-500 block text-xs">Mulai</span><strong>{{ $event['start_label'] }} WIB</strong></div>
                    <div><span class="text-slate-500 block text-xs">Selesai</span><strong>{{ $event['end_label'] }} WIB</strong></div>
                    <div><span class="text-slate-500 block text-xs">Lokasi</span><strong>{{ $event['location'] ?: 'Telkom University' }}</strong></div>
                    <div><span class="text-slate-500 block text-xs">HTM / Tiket</span><strong>{{ ($event['ticket_price'] ?? 0) > 0 ? 'Rp ' . number_format($event['ticket_price'], 0, ',', '.') : 'Gratis' }}</strong></div>
                    <div><span class="text-slate-500 block text-xs">Sisa Kuota</span><strong>{{ ($event['quota'] ?? 0) > 0 ? $event['remaining_quota'] . ' kursi' : 'Terbuka' }}</strong></div>
                </div>
            </div>

            <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Form Pendaftaran Peserta</h2>
                @if (! $event['is_public_registration'])
                    <p class="mt-3 text-sm text-slate-600">Pendaftaran publik untuk kegiatan ini belum dibuka.</p>
                @elseif (($event['quota'] ?? 0) > 0 && ($event['remaining_quota'] ?? 0) <= 0)
                    <p class="mt-3 rounded-xl bg-rose-50 p-4 text-sm font-medium text-rose-700">Kuota pendaftaran sudah penuh.</p>
                @else
                    <form method="POST" action="{{ route('portal.event.register', $event['slug']) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="ev-name" class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                            <input id="ev-name" type="text" name="name" value="{{ old('name', $portalUser['name'] ?? '') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                        <div>
                            <label for="ev-nim" class="block text-xs font-semibold text-slate-700">NIM</label>
                            <input id="ev-nim" type="text" name="nim" value="{{ old('nim', $portalUser['nim'] ?? '') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm focus:border-[#005DA3]">
                        </div>
                        <div>
                            <label for="ev-email" class="block text-xs font-semibold text-slate-700">Email (Untuk pengiriman E-Tiket)</label>
                            <input id="ev-email" type="email" name="email" value="{{ old('email', $portalUser['email'] ?? '') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                        <div>
                            <label for="ev-phone" class="block text-xs font-semibold text-slate-700">No. WhatsApp</label>
                            <input id="ev-phone" type="text" name="phone" value="{{ old('phone', $portalUser['phone'] ?? '') }}" placeholder="0812xxxxxxxx" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                        <button type="submit" class="btn-press w-full rounded-xl bg-[#005DA3] px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-[#00447A]">
                            {{ ($event['ticket_price'] ?? 0) > 0 ? 'Daftar & Lanjut Pembayaran' : 'Daftar & Terbitkan E-Tiket' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
