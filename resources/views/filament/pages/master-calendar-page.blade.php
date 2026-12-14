<x-filament-panels::page>
    <style>
        /* Jaga teks event tetap rapi di dalam bar tanpa menimpa angka tanggal (.ec-day-head) */
        .ec-day-grid .ec-event {
            box-sizing: border-box !important;
            padding: 2px 5px !important;
            font-size: 0.72rem !important;
            line-height: 1.3 !important;
            overflow: hidden !important;
        }

        .ec-day-grid .ec-event-body {
            min-width: 0 !important;
            max-width: 100% !important;
            overflow: hidden !important;
        }

        .ec-day-grid .ec-event-title {
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
            min-width: 0 !important;
        }

        .ec-day-grid .ec-event-time {
            margin-right: 4px !important;
            font-weight: 700 !important;
            flex-shrink: 0 !important;
        }
    </style>

    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                    Periode Aktif: {{ $this->getActiveCabinet()?->name ?? 'Belum ada kabinet aktif' }}
                </h3>
                @if ($this->getActiveCabinet())
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Rentang kabinet: {{ $this->getActiveCabinet()->start_date->translatedFormat('d M Y') }} s.d. {{ $this->getActiveCabinet()->end_date->translatedFormat('d M Y') }} · Validasi anti-bentrok tanggal, jam, Full Day Lock, &amp; Blackout Date aktif otomatis (WIB).
                    </p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @foreach ($this->getScheduleTags() as $tag)
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium text-white" style="background-color: {{ $tag->color }}">
                        {{ $tag->name }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
