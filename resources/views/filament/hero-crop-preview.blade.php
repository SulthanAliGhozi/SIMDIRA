@php
    $state = $get('image_path');
    $imagePath = null;
    if (is_string($state) && $state !== '') {
        $imagePath = $state;
    } elseif (is_array($state) && ! empty($state)) {
        $first = reset($state);
        if (is_string($first) && ! str_starts_with($first, 'livewire-file:')) {
            $imagePath = $first;
        }
    }

    $imageUrl = $imagePath
        ? (str_starts_with($imagePath, 'http') || str_starts_with($imagePath, '/')
            ? $imagePath
            : asset('storage/' . ltrim($imagePath, '/')))
        : null;

    $fx = max(0, min(100, (int) ($get('focal_x') ?? 50)));
    $fy = max(0, min(100, (int) ($get('focal_y') ?? 38)));
@endphp

<div class="space-y-2">
    <div class="flex items-center justify-between text-xs font-medium text-gray-600 dark:text-gray-300">
        <span>Preview Tampilan Hero Beranda (klik / geser pada gambar untuk atur posisi fokus)</span>
        <span class="font-mono font-bold text-[#005DA3]">X: {{ $fx }}% · Y: {{ $fy }}%</span>
    </div>

    @if ($imageUrl)
        <div x-data="{
                fx: {{ $fx }},
                fy: {{ $fy }},
                dragging: false,
                setFromEvent(e) {
                    const rect = e.currentTarget.getBoundingClientRect();
                    const x = Math.round(Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100)));
                    const y = Math.round(Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100)));
                    this.fx = x;
                    this.fy = y;
                    $wire.set('mountedActions.0.data.focal_x', x);
                    $wire.set('mountedActions.0.data.focal_y', y);
                }
             }"
             x-effect="fx = {{ $fx }}; fy = {{ $fy }};"
             @mousedown="dragging = true; setFromEvent($event)"
             @mousemove="if (dragging) setFromEvent($event)"
             @mouseup.window="dragging = false"
             class="relative w-full overflow-hidden rounded-xl border border-gray-300 bg-[#001529] select-none cursor-crosshair dark:border-gray-700"
             style="aspect-ratio: 1366 / 520;">
            <img src="{{ $imageUrl }}"
                 alt="Preview Hero Framing"
                 draggable="false"
                 class="pointer-events-none h-full w-full object-cover"
                 :style="'object-position: ' + fx + '% ' + fy + '%;'">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#001529]/75 via-[#001529]/20 to-transparent"></div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#001529]/65 via-transparent to-transparent"></div>

            {{-- Crosshair indicator showing focal point --}}
            <div class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2"
                 :style="'left: ' + fx + '%; top: ' + fy + '%;'">
                <div class="h-6 w-6 rounded-full border-2 border-[#FACC15] bg-[#005DA3]/60 shadow"></div>
            </div>

            <div class="pointer-events-none absolute bottom-3 left-4 max-w-[42%] text-white">
                <p class="truncate text-sm font-extrabold">{{ $get('title') ?: 'Judul Slide Hero' }}</p>
                <p class="truncate text-[10px] text-slate-200">{{ $get('subtitle') ?: 'Subjudul tampil di kiri bawah agar tidak menutupi pengurus di tengah' }}</p>
            </div>
        </div>
    @else
        <div class="flex h-36 items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 text-xs text-gray-500 dark:border-gray-700 dark:bg-gray-900">
            Unggah dan simpan foto terlebih dahulu untuk melihat preview framing Hero. Gunakan tombol ikon pensil pada foto di atas untuk crop langsung (16:9 / 21:9).
        </div>
    @endif
</div>
