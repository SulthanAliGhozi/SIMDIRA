@extends('layouts.portal')

@section('title', 'Peminjaman Inventaris Sekretariat · SIMDIRA')

@section('content')
    @php
        $portalUser = session('portal_user');
        $todayStr = now()->toDateString();
        $defaultOrg = $portalUser['division_name'] ?? (! empty($portalUser['nim']) ? 'Mahasiswa D3 RPLA (' . $portalUser['nim'] . ')' : '');
    @endphp
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Departemen Ekonomi Kreatif · Logistik</p>
                <h1 class="mt-1 text-3xl font-extrabold text-slate-900">Inventaris Sekretariat {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}</h1>
                <p class="mt-2 text-sm text-slate-600">Cek ketersediaan stok barang secara real-time dan ajukan peminjaman online.</p>
            </div>
            <a href="{{ route('portal.inventory.track') }}" class="btn-press inline-flex min-h-[42px] items-center rounded-xl border border-[#005DA3]/25 bg-[#EDF4FA] px-4 py-2.5 text-sm font-semibold text-[#005DA3] hover:bg-sky-100">
                Lacak Status Peminjaman &rarr;
            </a>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-7 space-y-4">
                <div>
                    <label for="inventory-search" class="sr-only">Cari barang inventaris</label>
                    <input id="inventory-search"
                           type="search"
                           placeholder="Cari nama barang, kode, atau kategori..."
                           class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">
                </div>

                <div id="inventory-grid" class="grid gap-4 sm:grid-cols-2">
                    @forelse ($inventories as $item)
                        @php
                            $avail = (int) ($item['available_stock'] ?? 0);
                            $searchBlob = strtolower(($item['name'] ?? '') . ' ' . ($item['code'] ?? '') . ' ' . ($item['category'] ?? '') . ' ' . ($item['description'] ?? ''));
                        @endphp
                        <div data-inv-card
                             data-inv-search="{{ $searchBlob }}"
                             class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-[#005DA3]/40">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $item['code'] }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $avail > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        Tersedia {{ $avail }}/{{ $item['total_stock'] }}
                                    </span>
                                </div>
                                <h3 class="mt-2 text-base font-bold text-slate-900">{{ $item['name'] }}</h3>
                                <p class="mt-1 text-xs text-slate-500">Kategori: {{ $item['category'] }} · Kondisi: {{ ucfirst(str_replace('_', ' ', (string) ($item['condition'] ?? 'baik'))) }}</p>
                                @if (! empty($item['description']))
                                    <p class="mt-2 text-xs text-slate-600">{{ $item['description'] }}</p>
                                @endif
                            </div>

                            <div class="mt-4 border-t border-slate-100 pt-3">
                                <button type="button"
                                        data-pick-inventory="{{ $item['id'] }}"
                                        data-pick-stock="{{ $avail }}"
                                        @disabled($avail <= 0)
                                        class="btn-press inline-flex min-h-[38px] w-full items-center justify-center rounded-lg border border-[#005DA3] bg-[#EDF4FA] px-3 text-xs font-bold text-[#005DA3] hover:bg-[#005DA3] hover:text-white disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400">
                                    {{ $avail > 0 ? 'Pinjam Barang Ini' : 'Stok Sedang Dipinjam' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="sm:col-span-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                            Belum ada data barang inventaris yang tersedia untuk dipinjam saat ini.
                        </div>
                    @endforelse
                </div>

                <div id="inventory-search-empty" class="hidden rounded-2xl border border-slate-200 bg-[#F4F7FA] p-6 text-center text-sm text-slate-600">
                    Barang inventaris yang Anda cari tidak ditemukan.
                </div>
            </div>

            <div id="loan-form-card" class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs h-fit sticky top-24">
                <h2 class="text-lg font-bold text-slate-900">Form Pengajuan Pinjam Barang</h2>
                <form method="POST" action="{{ route('portal.inventory.submit') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="inv-select" class="block text-xs font-semibold text-slate-700">Pilih Barang</label>
                        <select id="inv-select" name="inventory_id" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                            @foreach ($inventories as $item)
                                @php $avail = (int) ($item['available_stock'] ?? 0); @endphp
                                <option value="{{ $item['id'] }}"
                                        data-stock="{{ $avail }}"
                                        @selected((string) old('inventory_id') === (string) $item['id'])
                                        @disabled($avail <= 0)>
                                    {{ $item['name'] }} (Tersedia: {{ $avail }} unit)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="inv-qty" class="block text-xs font-semibold text-slate-700">Jumlah Unit</label>
                            <input id="inv-qty" type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                            <p id="inv-stock-hint" class="mt-1 text-[11px] text-slate-500"></p>
                        </div>
                        <div>
                            <label for="inv-phone" class="block text-xs font-semibold text-slate-700">No. WhatsApp</label>
                            <input id="inv-phone" type="text" name="phone" value="{{ old('phone', $portalUser['phone'] ?? '') }}" placeholder="0812xxxxxxxx" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                    </div>
                    <div>
                        <label for="inv-borrower" class="block text-xs font-semibold text-slate-700">Nama Peminjam</label>
                        <input id="inv-borrower" type="text" name="borrower_name" value="{{ old('borrower_name', $portalUser['name'] ?? '') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                    </div>
                    <div>
                        <label for="inv-org" class="block text-xs font-semibold text-slate-700">Instansi / Ormawa / NIM</label>
                        <input id="inv-org" type="text" name="organization" value="{{ old('organization', $defaultOrg) }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                    </div>
                    <div>
                        <label for="inv-email" class="block text-xs font-semibold text-slate-700">Email (Notifikasi Status Peminjaman)</label>
                        <input id="inv-email" type="email" name="email" value="{{ old('email', $portalUser['email'] ?? '') }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="inv-loan-date" class="block text-xs font-semibold text-slate-700">Tanggal Pinjam</label>
                            <input id="inv-loan-date" type="date" name="loan_date" min="{{ $todayStr }}" value="{{ old('loan_date', $todayStr) }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                        <div>
                            <label for="inv-return-date" class="block text-xs font-semibold text-slate-700">Rencana Kembali</label>
                            <input id="inv-return-date" type="date" name="expected_return_date" min="{{ $todayStr }}" value="{{ old('expected_return_date', now()->addDays(2)->toDateString()) }}" required class="mt-1 min-h-[42px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">
                        </div>
                    </div>
                    <div>
                        <label for="inv-purpose" class="block text-xs font-semibold text-slate-700">Keperluan Peminjaman</label>
                        <textarea id="inv-purpose" name="purpose" rows="2" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#005DA3]">{{ old('purpose') }}</textarea>
                    </div>
                    <button type="submit" class="btn-press w-full rounded-xl bg-[#005DA3] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#00447A]">
                        Ajukan Peminjaman
                    </button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const searchEl = document.getElementById('inventory-search');
                const cards = Array.from(document.querySelectorAll('[data-inv-card]'));
                const emptyEl = document.getElementById('inventory-search-empty');
                const selectEl = document.getElementById('inv-select');
                const qtyEl = document.getElementById('inv-qty');
                const stockHintEl = document.getElementById('inv-stock-hint');
                const formCard = document.getElementById('loan-form-card');
                const loanDateEl = document.getElementById('inv-loan-date');
                const returnDateEl = document.getElementById('inv-return-date');

                function syncMaxStock() {
                    if (!selectEl || !qtyEl) return;
                    const opt = selectEl.options[selectEl.selectedIndex];
                    const stock = opt ? parseInt(opt.getAttribute('data-stock') || '1', 10) : 1;
                    const maxVal = Math.max(1, stock);
                    qtyEl.max = String(maxVal);
                    if (parseInt(qtyEl.value || '1', 10) > maxVal) {
                        qtyEl.value = String(maxVal);
                    }
                    if (stockHintEl) {
                        stockHintEl.textContent = 'Maksimal ' + maxVal + ' unit tersedia.';
                    }
                }

                selectEl?.addEventListener('change', syncMaxStock);
                syncMaxStock();

                document.querySelectorAll('[data-pick-inventory]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const id = btn.getAttribute('data-pick-inventory');
                        if (selectEl && id) {
                            selectEl.value = id;
                            syncMaxStock();
                        }
                        if (formCard) {
                            formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        qtyEl?.focus();
                    });
                });

                loanDateEl?.addEventListener('change', function () {
                    if (!returnDateEl) return;
                    returnDateEl.min = loanDateEl.value;
                    if (returnDateEl.value && returnDateEl.value < loanDateEl.value) {
                        returnDateEl.value = loanDateEl.value;
                    }
                });

                searchEl?.addEventListener('input', function () {
                    const q = searchEl.value.trim().toLowerCase();
                    let visible = 0;
                    cards.forEach(function (card) {
                        const blob = card.getAttribute('data-inv-search') || '';
                        const match = q === '' || blob.includes(q);
                        card.classList.toggle('hidden', !match);
                        if (match) visible++;
                    });
                    if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
                });
            })();
        </script>
    @endpush
@endsection
