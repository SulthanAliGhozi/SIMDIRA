@extends('layouts.portal')

@section('title', 'Open Recruitment HIMADIRA · SIMDIRA')

@section('content')
    @php
        $portalUser = $portalUser ?? session('portal_user');
        $isPengurus = ! empty($portalUser['is_pengurus']);
        $batchList = [];
        if (! empty($batches) && is_array($batches)) {
            $batchList = array_values(array_filter($batches, fn ($b) => (bool) ($b['is_open'] ?? true)));
        } elseif (! empty($batch) && is_array($batch) && ($batch['is_open'] ?? true)) {
            $batchList = [$batch];
        }

        $isPengurusOnlyBatch = static function (array $b): bool {
            $aud = strtolower((string) ($b['audience'] ?? $b['target_audience'] ?? 'semua_mahasiswa'));
            return in_array($aud, ['khusus_pengurus', 'pengurus'], true);
        };

        $eligibleBatches = array_values(array_filter($batchList, fn ($b) => $isPengurus || ! $isPengurusOnlyBatch($b)));
        $requestedBatchId = (string) request()->query('batch', '');
        $defaultBatchId = '';
        if ($requestedBatchId !== '' && collect($eligibleBatches)->contains(fn ($b) => (string) $b['id'] === $requestedBatchId)) {
            $defaultBatchId = $requestedBatchId;
        } elseif (! empty($eligibleBatches)) {
            $defaultBatchId = (string) $eligibleBatches[0]['id'];
        } elseif (! empty($batchList)) {
            $defaultBatchId = (string) $batchList[0]['id'];
        }
        $selectedBatchId = (string) old('oprec_batch_id', $defaultBatchId);
    @endphp

    <section class="border-b border-slate-200 bg-[#F4F7FA] py-10 sm:py-14">
        <div class="mx-auto flex max-w-6xl flex-col justify-between gap-5 px-4 sm:flex-row sm:items-end sm:px-6 lg:px-8">
            <div data-soa="fade-up" class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Rekrutmen Terbuka</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Open Recruitment {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600 sm:text-base">
                    Daftar kepanitiaan program kerja maupun pengurus aktif {{ \App\Models\Cabinet::active()?->name ?? 'HIMADIRA' }} langsung melalui akun mahasiswa Anda.
                </p>
            </div>
            <a href="{{ route('portal.oprec.check') }}"
               class="btn-press inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-lg border border-[#005DA3] bg-white px-5 text-sm font-semibold text-[#005DA3] hover:bg-[#EDF4FA]">
                Cek Status Kelulusan
            </a>
        </div>
    </section>

    <section class="bg-white py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if (empty($batchList))
                <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-10 text-center">
                    <h2 class="text-lg font-bold text-slate-900">Belum ada gelombang Open Recruitment yang dibuka</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Gelombang pendaftaran pengurus dan kepanitiaan baru akan muncul di halaman ini begitu dibuka oleh panitia.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('portal.oprec.check') }}"
                           class="btn-press inline-flex min-h-[44px] items-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                            Cek Status Pendaftaran Sebelumnya
                        </a>
                        <a href="{{ route('portal.calendar') }}"
                           class="btn-press inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-800 hover:border-[#005DA3] hover:text-[#005DA3]">
                            Lihat Kalender Proker
                        </a>
                    </div>
                </div>
            @else
                <div class="grid gap-10 lg:grid-cols-12">
                    {{-- Left Column: All Active Oprec Batches --}}
                    <div class="space-y-5 lg:col-span-5" data-soa="fade-right">
                        <h2 class="text-lg font-bold text-slate-900">
                            Gelombang Aktif ({{ count($batchList) }})
                        </h2>

                        @foreach ($batchList as $item)
                            @php
                                $itemType = strtolower((string) ($item['oprec_type'] ?? 'pengurus'));
                                $isKepanitiaan = $itemType === 'kepanitiaan';
                                $typeLabel = $isKepanitiaan ? 'Oprec Kepanitiaan' : 'Oprec Pengurus';
                                $picStaff = $item['pic_user_name'] ?? $item['pic_staff_name'] ?? $item['pic_staff'] ?? null;
                                $picDivision = $item['pic_division_name'] ?? $item['pic_division'] ?? null;
                                $isRestricted = $isPengurusOnlyBatch($item);
                                $audienceLabel = $item['audience_label']
                                    ?? ($isRestricted ? 'Khusus Pengurus Aktif' : 'Terbuka untuk Semua Mahasiswa');
                                $startLabel = $item['start_label'] ?? $item['start_date_label'] ?? null;
                                $endLabel = $item['end_label'] ?? $item['end_date_label'] ?? '-';
                                $committeeDivs = is_array($item['committee_divisions'] ?? null) ? $item['committee_divisions'] : [];
                                $canPick = $isPengurus || ! $isRestricted;
                            @endphp
                            <article class="rounded-xl border border-slate-200 bg-white p-6 transition hover:border-[#005DA3]/60"
                                     data-batch-card="{{ $item['id'] }}">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded px-2.5 py-1 font-bold {{ $isKepanitiaan ? 'bg-[#001D36] text-[#FACC15]' : 'bg-[#005DA3] text-white' }}">
                                        {{ $typeLabel }}
                                    </span>
                                    <span class="rounded px-2.5 py-1 font-semibold {{ $isRestricted ? 'bg-amber-100 text-amber-800' : 'bg-[#EDF4FA] text-[#005DA3]' }}">
                                        {{ $audienceLabel }}
                                    </span>
                                </div>

                                <h3 class="mt-3 text-xl font-extrabold text-slate-900">{{ $item['title'] }}</h3>

                                @if (! empty($item['description']))
                                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                                @endif

                                <dl class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-xs">
                                    @if ($picStaff || $picDivision)
                                        <div class="flex flex-wrap justify-between gap-1">
                                            <dt class="font-semibold text-slate-500">Penanggung Jawab (PIC)</dt>
                                            <dd class="font-semibold text-slate-900 text-right">
                                                {{ $picStaff ?: 'Panitia Seleksi' }}{{ $picDivision ? ' (' . $picDivision . ')' : '' }}
                                            </dd>
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap justify-between gap-1">
                                        <dt class="font-semibold text-slate-500">Periode Pendaftaran</dt>
                                        <dd class="font-semibold text-slate-900 text-right">
                                            {{ $startLabel ? $startLabel . ' s.d. ' . $endLabel : 'Hingga ' . $endLabel }}
                                        </dd>
                                    </div>
                                </dl>

                                @if ($isKepanitiaan && ! empty($committeeDivs))
                                    <div class="mt-4 border-t border-slate-200 pt-4">
                                        <p class="text-xs font-bold text-slate-800">Divisi Kepanitiaan Dibuka</p>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($committeeDivs as $cDiv)
                                                @php $cName = is_array($cDiv) ? ($cDiv['name'] ?? $cDiv['label'] ?? '') : (string) $cDiv; @endphp
                                                @if ($cName !== '')
                                                    <span class="rounded border border-slate-200 bg-[#F4F7FA] px-2.5 py-1 text-xs font-medium text-slate-700">{{ $cName }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (! empty($item['requirements']))
                                    <div class="mt-4 border-t border-slate-200 pt-4">
                                        <p class="text-xs font-bold text-slate-800">Persyaratan</p>
                                        <p class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-slate-600">{{ $item['requirements'] }}</p>
                                    </div>
                                @endif

                                @if (! empty($portalUser))
                                    @if ($canPick)
                                        <button type="button"
                                                data-select-batch="{{ $item['id'] }}"
                                                class="btn-press mt-5 inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#005DA3] bg-[#EDF4FA] px-4 text-xs font-bold text-[#005DA3] hover:bg-[#005DA3] hover:text-white">
                                            Pilih Gelombang Ini
                                        </button>
                                    @else
                                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-center text-xs font-semibold text-amber-800">
                                            Khusus Pengurus Aktif HIMADIRA
                                        </div>
                                    @endif
                                @endif
                            </article>
                        @endforeach
                    </div>

                    {{-- Right Column: Login Gate OR Interactive Application Form --}}
                    <div class="lg:col-span-7" data-soa="fade-left">
                        @if (empty($portalUser))
                            <div class="rounded-xl border border-slate-200 bg-[#F4F7FA] p-7 sm:p-9">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#005DA3]">Verifikasi Akun Diperlukan</p>
                                <h2 class="mt-2 text-2xl font-extrabold text-slate-900">Masuk atau Daftar Akun Mahasiswa</h2>
                                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                    Sebelum mengisi formulir Open Recruitment, pendaftar wajib masuk menggunakan akun SIMDIRA atau mendaftar akun mahasiswa baru agar data NIM dan status seleksi tercatat resmi.
                                </p>

                                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                                    <a href="{{ route('portal.login', ['redirect' => request()->getRequestUri()]) }}"
                                       class="btn-press inline-flex min-h-[48px] flex-1 items-center justify-center rounded-lg bg-[#005DA3] px-5 text-sm font-semibold text-white hover:bg-[#00447A]">
                                        Masuk Akun
                                    </a>
                                    <a href="{{ route('portal.register', ['redirect' => request()->getRequestUri()]) }}"
                                       class="btn-press inline-flex min-h-[48px] flex-1 items-center justify-center rounded-lg border border-[#005DA3] bg-white px-5 text-sm font-semibold text-[#005DA3] hover:bg-[#EDF4FA]">
                                        Daftar Akun Mahasiswa
                                    </a>
                                </div>
                            </div>
                        @elseif (empty($eligibleBatches))
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-7 sm:p-9">
                                <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Akses Gelombang Terbatas</p>
                                <h2 class="mt-2 text-xl font-extrabold text-slate-900">Gelombang Aktif Saat Ini Khusus Pengurus</h2>
                                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                                    Seluruh gelombang Open Recruitment yang sedang dibuka saat ini ditujukan khusus untuk pengurus aktif HIMADIRA. Pantau kembali halaman ini untuk gelombang terbuka bagi seluruh mahasiswa D3 RPLA.
                                </p>
                            </div>
                        @else
                            <div class="rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-5">
                                    <div>
                                        <h2 class="text-xl font-extrabold text-slate-900">Formulir Pendaftaran Online</h2>
                                        <p class="mt-1 text-xs text-slate-600">
                                            Masuk sebagai <span class="font-semibold text-slate-900">{{ $portalUser['name'] ?? '' }}</span>
                                            @if (! empty($portalUser['nim']))
                                                (NIM {{ $portalUser['nim'] }})
                                            @endif
                                        </p>
                                    </div>
                                    <span class="rounded bg-[#EDF4FA] px-2.5 py-1 text-xs font-semibold text-[#005DA3]">
                                        {{ $isPengurus ? 'Akun Pengurus' : 'Akun Mahasiswa' }}
                                    </span>
                                </div>

                                <form method="POST"
                                      action="{{ route('portal.oprec.submit') }}"
                                      enctype="multipart/form-data"
                                      class="mt-6 space-y-5">
                                    @csrf

                                    <div>
                                        <label for="oprec_batch_id" class="block text-sm font-semibold text-slate-800">Pilih Gelombang Open Recruitment</label>
                                        <select id="oprec_batch_id"
                                                name="oprec_batch_id"
                                                required
                                                class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('oprec_batch_id') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            @foreach ($batchList as $item)
                                                @php
                                                    $itemTypeLabel = strtolower((string) ($item['oprec_type'] ?? 'pengurus')) === 'kepanitiaan' ? 'Kepanitiaan' : 'Pengurus';
                                                    $restrictedOption = ! $isPengurus && $isPengurusOnlyBatch($item);
                                                @endphp
                                                <option value="{{ $item['id'] }}"
                                                        @selected((string) $item['id'] === $selectedBatchId && ! $restrictedOption)
                                                        @disabled($restrictedOption)>
                                                    {{ $item['title'] }} ({{ $itemTypeLabel }}){{ $restrictedOption ? ' — Khusus Pengurus' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('oprec_batch_id')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    {{-- Dynamic Block A: Oprec Pengurus (Biro / Departemen) --}}
                                    <div id="pengurus-division-fields" class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="first_division_id" class="block text-sm font-semibold text-slate-800">Pilihan Biro / Departemen 1</label>
                                            <select id="first_division_id"
                                                    name="first_division_id"
                                                    class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('first_division_id') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                                <option value="">Pilih Biro atau Departemen</option>
                                                @foreach ($divisions ?? [] as $div)
                                                    <option value="{{ $div['id'] }}" @selected((string) old('first_division_id') === (string) $div['id'])>
                                                        {{ $div['name'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('first_division_id')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="second_division_id" class="block text-sm font-semibold text-slate-800">Pilihan Biro / Departemen 2 (Opsional)</label>
                                            <select id="second_division_id"
                                                    name="second_division_id"
                                                    class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('second_division_id') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                                <option value="">Tidak memilih pilihan 2</option>
                                                @foreach ($divisions ?? [] as $div)
                                                    <option value="{{ $div['id'] }}" @selected((string) old('second_division_id') === (string) $div['id'])>
                                                        {{ $div['name'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('second_division_id')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Dynamic Block B: Oprec Kepanitiaan (Committee Division Choice) --}}
                                    <div id="kepanitiaan-division-fields" class="hidden">
                                        <label for="committee_division_choice" class="block text-sm font-semibold text-slate-800">Pilihan Divisi Kepanitiaan</label>
                                        <select id="committee_division_choice"
                                                name="committee_division_choice"
                                                class="mt-1.5 min-h-[44px] w-full rounded-lg border {{ $errors->has('committee_division_choice') ? 'border-rose-500' : 'border-slate-300' }} bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            <option value="">Pilih Divisi Kepanitiaan</option>
                                        </select>
                                        <input id="committee_division_fallback"
                                               type="text"
                                               name="committee_division_choice"
                                               value="{{ old('committee_division_choice') }}"
                                               placeholder="Tulis divisi kepanitiaan yang diminati (mis. Acara / PDD / Humas)"
                                               disabled
                                               class="mt-1.5 hidden min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                        <p id="kepanitiaan-pic-hint" class="mt-1.5 text-xs text-slate-600"></p>
                                        @error('committee_division_choice')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="name" class="block text-sm font-semibold text-slate-800">Nama Lengkap</label>
                                            <input id="name"
                                                   type="text"
                                                   name="name"
                                                   value="{{ old('name', $portalUser['name'] ?? '') }}"
                                                   required
                                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            @error('name')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="nim" class="block text-sm font-semibold text-slate-800">NIM</label>
                                            <input id="nim"
                                                   type="text"
                                                   name="nim"
                                                   value="{{ old('nim', $portalUser['nim'] ?? '') }}"
                                                   required
                                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            @error('nim')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="email" class="block text-sm font-semibold text-slate-800">Email Aktif</label>
                                            <input id="email"
                                                   type="email"
                                                   name="email"
                                                   value="{{ old('email', $portalUser['email'] ?? '') }}"
                                                   required
                                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            @error('email')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="phone" class="block text-sm font-semibold text-slate-800">Nomor WhatsApp</label>
                                            <input id="phone"
                                                   type="tel"
                                                   name="phone"
                                                   value="{{ old('phone', $portalUser['phone'] ?? '') }}"
                                                   placeholder="08xxxxxxxxxx"
                                                   required
                                                   class="mt-1.5 min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-[#005DA3]">
                                            @error('phone')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label for="motivation" class="block text-sm font-semibold text-slate-800">Motivasi Bergabung</label>
                                        <textarea id="motivation"
                                                  name="motivation"
                                                  rows="4"
                                                  placeholder="Jelaskan alasan Anda mendaftar dan kontribusi yang ingin diberikan"
                                                  required
                                                  class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#005DA3]">{{ old('motivation') }}</textarea>
                                        @error('motivation')
                                            <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="cv" class="block text-sm font-semibold text-slate-800">Unggah CV (PDF/DOCX, maks. 4MB)</label>
                                            <input id="cv"
                                                   type="file"
                                                   name="cv"
                                                   accept=".pdf,.doc,.docx"
                                                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-[#F4F7FA] px-3 py-2.5 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#005DA3] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#00447A]">
                                            @error('cv')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="ktm" class="block text-sm font-semibold text-slate-800">Unggah Scan KTM (PDF/JPG/PNG)</label>
                                            <input id="ktm"
                                                   type="file"
                                                   name="ktm"
                                                   accept=".pdf,.jpg,.jpeg,.png"
                                                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-[#F4F7FA] px-3 py-2.5 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#005DA3] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#00447A]">
                                            @error('ktm')
                                                <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="pt-2">
                                        <button type="submit"
                                                class="btn-press inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-[#005DA3] px-6 text-sm font-semibold text-white hover:bg-[#00447A]">
                                            Kirim Pendaftaran
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const batches = @json($batchList);
        const batchSelect = document.getElementById('oprec_batch_id');
        const pengurusWrap = document.getElementById('pengurus-division-fields');
        const kepanitiaanWrap = document.getElementById('kepanitiaan-division-fields');
        const firstDivSelect = document.getElementById('first_division_id');
        const secondDivSelect = document.getElementById('second_division_id');
        const committeeSelect = document.getElementById('committee_division_choice');
        const committeeFallback = document.getElementById('committee_division_fallback');
        const picHint = document.getElementById('kepanitiaan-pic-hint');
        const oldCommitteeChoice = @json((string) old('committee_division_choice', ''));

        if (!batchSelect || !Array.isArray(batches) || batches.length === 0) return;

        function syncBatchFields() {
            const currentId = String(batchSelect.value);
            const batch = batches.find(function (b) { return String(b.id) === currentId; }) || batches[0];
            const oprecType = String((batch && batch.oprec_type) || 'pengurus').toLowerCase();
            const isKepanitiaan = oprecType === 'kepanitiaan';

            document.querySelectorAll('[data-batch-card]').forEach(function (card) {
                const isSelected = card.getAttribute('data-batch-card') === currentId;
                card.classList.toggle('border-[#005DA3]', isSelected);
                card.classList.toggle('ring-1', isSelected);
                card.classList.toggle('ring-[#005DA3]', isSelected);
            });

            if (isKepanitiaan) {
                pengurusWrap?.classList.add('hidden');
                kepanitiaanWrap?.classList.remove('hidden');

                if (firstDivSelect) {
                    firstDivSelect.required = false;
                    firstDivSelect.disabled = true;
                }
                if (secondDivSelect) {
                    secondDivSelect.disabled = true;
                }

                const rawList = Array.isArray(batch.committee_divisions) ? batch.committee_divisions : [];
                const cleanedDivs = rawList.map(function (entry) {
                    return typeof entry === 'string'
                        ? entry.trim()
                        : (entry && (entry.name || entry.label)) ? String(entry.name || entry.label).trim() : '';
                }).filter(Boolean);

                if (cleanedDivs.length > 0 && committeeSelect) {
                    committeeSelect.classList.remove('hidden');
                    committeeSelect.disabled = false;
                    committeeSelect.required = true;
                    committeeSelect.innerHTML = '';

                    const defaultOpt = document.createElement('option');
                    defaultOpt.value = '';
                    defaultOpt.textContent = 'Pilih Divisi Kepanitiaan';
                    committeeSelect.appendChild(defaultOpt);

                    cleanedDivs.forEach(function (label) {
                        const opt = document.createElement('option');
                        opt.value = label;
                        opt.textContent = label;
                        if (oldCommitteeChoice && oldCommitteeChoice === label) {
                            opt.selected = true;
                        }
                        committeeSelect.appendChild(opt);
                    });

                    if (committeeFallback) {
                        committeeFallback.classList.add('hidden');
                        committeeFallback.disabled = true;
                        committeeFallback.required = false;
                    }
                } else {
                    if (committeeSelect) {
                        committeeSelect.classList.add('hidden');
                        committeeSelect.disabled = true;
                        committeeSelect.required = false;
                    }
                    if (committeeFallback) {
                        committeeFallback.classList.remove('hidden');
                        committeeFallback.disabled = false;
                        committeeFallback.required = true;
                    }
                }

                if (picHint) {
                    const picStaff = batch.pic_user_name || batch.pic_staff_name || batch.pic_staff || '';
                    const picDiv = batch.pic_division_name || batch.pic_division || '';
                    const picStr = (picStaff || picDiv)
                        ? 'Penanggung jawab seleksi: ' + (picStaff || 'Panitia') + (picDiv ? ' (' + picDiv + ')' : '')
                        : '';
                    picHint.textContent = cleanedDivs.length === 0
                        ? (picStr ? picStr + ' · ' : '') + 'Daftar divisi belum dibatasi — ketik divisi kepanitiaan yang Anda minati.'
                        : picStr;
                }
            } else {
                pengurusWrap?.classList.remove('hidden');
                kepanitiaanWrap?.classList.add('hidden');

                if (firstDivSelect) {
                    firstDivSelect.disabled = false;
                    firstDivSelect.required = true;
                }
                if (secondDivSelect) {
                    secondDivSelect.disabled = false;
                }
                if (committeeSelect) {
                    committeeSelect.required = false;
                    committeeSelect.disabled = true;
                }
                if (committeeFallback) {
                    committeeFallback.required = false;
                    committeeFallback.disabled = true;
                }
            }
        }

        batchSelect.addEventListener('change', syncBatchFields);

        document.querySelectorAll('[data-select-batch]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-select-batch');
                if (targetId) {
                    batchSelect.value = targetId;
                    syncBatchFields();
                    batchSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    batchSelect.focus();
                }
            });
        });

        syncBatchFields();
    })();
</script>
@endpush
