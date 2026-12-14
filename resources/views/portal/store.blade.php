@extends('layouts.portal')

@section('title', 'Dira Store · Merchandise Resmi HIMADIRA')

@section('content')
    @php
        $portalUser = session('portal_user');
    @endphp
    <section class="bg-[#001D36] text-white">
        <div class="h-1 w-full bg-gradient-to-r from-[#005DA3] via-[#38BDF8] to-[#FACC15]" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Departemen Ekonomi Kreatif · HIMADIRA</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">Dira Store · Merchandise &amp; PDH Resmi</h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-200">
                        Pesan PDH HIMADIRA, lanyard, dan merchandise resmi D3 RPLA secara daring. Pembayaran mendukung Midtrans (QRIS / Virtual Account) maupun transfer manual dan otomatis tercatat ke kas himpunan.
                    </p>
                </div>

                {{-- Form Lacak Pesanan Dira Store --}}
                <form id="track-store-order-form" class="w-full max-w-sm rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-xs">
                    <label for="track-order-code" class="block text-xs font-semibold text-[#FACC15]">Lacak Pesanan Dira Store</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="track-order-code"
                               type="text"
                               placeholder="Masukkan kode STR-..."
                               required
                               class="min-h-[40px] flex-1 rounded-lg border border-white/25 bg-white px-3 font-mono text-xs uppercase text-slate-900 placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:border-[#FACC15] focus:outline-none">
                        <button type="submit"
                                class="btn-press inline-flex min-h-[40px] shrink-0 items-center rounded-lg bg-[#FACC15] px-4 text-xs font-extrabold text-[#001D36] hover:bg-amber-300">
                            Lacak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="bg-[#F4F7FA] py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-12">
                {{-- Katalog Produk --}}
                <div class="lg:col-span-8">
                    <div class="grid gap-6 sm:grid-cols-2">
                        @forelse ($products as $item)
                            <article data-soa="fade-up" class="card-lift flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                <div>
                                    <div class="aspect-[4/3] w-full overflow-hidden bg-[#001529]">
                                        @if (! empty($item['image']))
                                            <img src="/storage/{{ ltrim($item['image'], '/') }}"
                                                 alt="{{ $item['name'] }}"
                                                 class="photo-zoom h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full items-center justify-center text-sm font-bold text-slate-300">
                                                {{ $item['name'] }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="p-5">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="rounded bg-[#EDF4FA] px-2.5 py-0.5 font-bold text-[#005DA3]">{{ $item['category'] }}</span>
                                            <span class="font-semibold {{ $item['stock'] > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                                {{ $item['stock'] > 0 ? "Stok: {$item['stock']}" : 'Habis' }}
                                            </span>
                                        </div>
                                        <h2 class="mt-2.5 text-lg font-extrabold text-slate-900">{{ $item['name'] }}</h2>
                                        <p class="mt-1 text-xl font-extrabold text-[#005DA3]">Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                                        @if (! empty($item['description']))
                                            <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                                        @endif
                                        @if (! empty($item['sizes']))
                                            <div class="mt-3 flex flex-wrap gap-1.5">
                                                @foreach ($item['sizes'] as $sz)
                                                    <span class="rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $sz }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="border-t border-slate-100 p-4">
                                    <button type="button"
                                            data-pick-product="{{ $item['id'] }}"
                                            @if ($item['stock'] <= 0) disabled @endif
                                            class="btn-press inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-4 text-sm font-semibold text-white hover:bg-[#00447A] disabled:cursor-not-allowed disabled:bg-slate-300">
                                        {{ $item['stock'] > 0 ? 'Pilih Produk Ini' : 'Stok Habis' }}
                                    </button>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">
                                Belum ada produk Dira Store yang tersedia saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Form Pemesanan --}}
                <aside class="lg:col-span-4">
                    <div id="order-form-card" class="sticky top-24 rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 class="text-lg font-extrabold text-slate-900">Form Pemesanan Dira Store</h2>
                        <p class="mt-1 text-xs text-slate-500">Pilih produk, isi ukuran/jumlah, lalu lanjut pembayaran Midtrans atau transfer manual.</p>

                        <form method="POST" action="{{ route('portal.store.order.submit') }}" class="mt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="store-product" class="block text-xs font-semibold text-slate-700">Produk</label>
                                <select id="store-product" name="merchandise_product_id" required
                                        class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-[#005DA3]">
                                    @foreach ($products as $item)
                                        <option value="{{ $item['id'] }}"
                                                @selected((int) old('merchandise_product_id') === (int) $item['id'])
                                                @disabled((int) ($item['stock'] ?? 0) <= 0)>
                                            {{ $item['name'] }} — Rp {{ number_format($item['price'], 0, ',', '.') }}{{ (int) ($item['stock'] ?? 0) <= 0 ? ' (Stok Habis)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="store-size-select" class="block text-xs font-semibold text-slate-700">Ukuran</label>
                                    <select id="store-size-select" name="size"
                                            class="mt-1 hidden min-h-[42px] w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-[#005DA3]">
                                    </select>
                                    <input id="store-size-input" type="text" name="size" value="{{ old('size') }}" placeholder="All Size / Opsional"
                                           class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-[#005DA3]">
                                </div>
                                <div>
                                    <label for="store-qty" class="block text-xs font-semibold text-slate-700">Jumlah</label>
                                    <input id="store-qty" type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" required
                                           class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-[#005DA3]">
                                    <p id="store-stock-note" class="mt-1 text-[11px] text-slate-500"></p>
                                </div>
                            </div>

                            {{-- Live Total Estimate --}}
                            <div class="flex items-center justify-between rounded-xl border border-[#005DA3]/20 bg-[#EDF4FA] px-4 py-3">
                                <span class="text-xs font-semibold text-[#001D36]">Estimasi Total</span>
                                <span id="store-live-total" class="text-base font-extrabold text-[#005DA3] tabular-nums">Rp 0</span>
                            </div>

                            <div>
                                <label for="store-name" class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                                <input id="store-name" type="text" name="buyer_name" value="{{ old('buyer_name', $portalUser['name'] ?? '') }}" required
                                       class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-[#005DA3]">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="store-nim" class="block text-xs font-semibold text-slate-700">NIM</label>
                                    <input id="store-nim" type="text" name="buyer_nim" value="{{ old('buyer_nim', $portalUser['nim'] ?? '') }}"
                                           class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 font-mono text-sm focus:border-[#005DA3]">
                                </div>
                                <div>
                                    <label for="store-phone" class="block text-xs font-semibold text-slate-700">WhatsApp</label>
                                    <input id="store-phone" type="text" name="buyer_phone" value="{{ old('buyer_phone', $portalUser['phone'] ?? '') }}" required
                                           class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-[#005DA3]">
                                </div>
                            </div>

                            <div>
                                <label for="store-email" class="block text-xs font-semibold text-slate-700">Email</label>
                                <input id="store-email" type="email" name="buyer_email" value="{{ old('buyer_email', $portalUser['email'] ?? '') }}" required
                                       class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-[#005DA3]">
                            </div>

                            <div>
                                <label for="store-notes" class="block text-xs font-semibold text-slate-700">Catatan (Opsional)</label>
                                <textarea id="store-notes" name="notes" rows="2" placeholder="Misal: nama bordir PDH / warna"
                                          class="mt-1 w-full rounded-lg border border-slate-300 p-3 text-sm focus:border-[#005DA3]">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn-press inline-flex min-h-[46px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-bold text-white hover:bg-[#00447A]">
                                Buat Pesanan &amp; Lanjut Bayar
                            </button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const products = @json($products);
        const orderBaseUrl = @json(url('/toko/pesanan'));
        const oldSize = @json((string) old('size', ''));

        const trackForm = document.getElementById('track-store-order-form');
        const trackInput = document.getElementById('track-order-code');
        trackForm?.addEventListener('submit', function (e) {
            e.preventDefault();
            const code = (trackInput?.value || '').trim().toUpperCase();
            if (!code) return;
            window.location.href = orderBaseUrl + '/' + encodeURIComponent(code);
        });

        const selectEl = document.getElementById('store-product');
        const sizeSelect = document.getElementById('store-size-select');
        const sizeInput = document.getElementById('store-size-input');
        const qtyEl = document.getElementById('store-qty');
        const stockNote = document.getElementById('store-stock-note');
        const liveTotalEl = document.getElementById('store-live-total');
        const formCard = document.getElementById('order-form-card');

        function formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function getSelectedProduct() {
            if (!selectEl) return null;
            const val = String(selectEl.value);
            return (products || []).find(function (p) { return String(p.id) === val; }) || null;
        }

        function updateTotal() {
            const prod = getSelectedProduct();
            const qty = Math.max(1, parseInt(qtyEl?.value || '1', 10) || 1);
            const total = prod ? (Number(prod.price || 0) * qty) : 0;
            if (liveTotalEl) liveTotalEl.textContent = formatRupiah(total);
        }

        function syncProductMeta() {
            const prod = getSelectedProduct();
            if (!prod) {
                updateTotal();
                return;
            }

            const stock = Math.max(1, Number(prod.stock || 1));
            const maxQty = Math.min(20, stock);
            if (qtyEl) {
                qtyEl.max = String(maxQty);
                if (parseInt(qtyEl.value || '1', 10) > maxQty) {
                    qtyEl.value = String(maxQty);
                }
            }
            if (stockNote) {
                stockNote.textContent = 'Maks. ' + maxQty + ' pcs (stok: ' + stock + ')';
            }

            const sizes = Array.isArray(prod.sizes) ? prod.sizes.filter(Boolean) : [];
            if (sizes.length > 0 && sizeSelect && sizeInput) {
                sizeSelect.innerHTML = '';
                sizes.forEach(function (sz) {
                    const opt = document.createElement('option');
                    opt.value = sz;
                    opt.textContent = sz;
                    if (oldSize && oldSize === sz) opt.selected = true;
                    sizeSelect.appendChild(opt);
                });
                sizeSelect.disabled = false;
                sizeSelect.classList.remove('hidden');
                sizeInput.disabled = true;
                sizeInput.classList.add('hidden');
            } else if (sizeSelect && sizeInput) {
                sizeSelect.disabled = true;
                sizeSelect.classList.add('hidden');
                sizeInput.disabled = false;
                sizeInput.classList.remove('hidden');
            }

            updateTotal();
        }

        selectEl?.addEventListener('change', syncProductMeta);
        qtyEl?.addEventListener('input', updateTotal);

        document.querySelectorAll('[data-pick-product]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (selectEl) {
                    selectEl.value = btn.getAttribute('data-pick-product') || '';
                    syncProductMeta();
                }
                if (formCard) formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        syncProductMeta();
    })();
</script>
@endpush
