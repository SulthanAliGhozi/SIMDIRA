@php
    /** @var \App\Models\OprecApplication $record */
    $record = $getRecord();

    $resolveUrl = static function (?string $path): ?string {
        if (blank($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/' . ltrim($path, '/');
    };

    $docs = [
        [
            'label' => 'Curriculum Vitae (CV)',
            'path' => $record->cv_path,
            'url' => $resolveUrl($record->cv_path),
        ],
        [
            'label' => 'Scan Kartu Tanda Mahasiswa (KTM)',
            'path' => $record->ktm_path,
            'url' => $resolveUrl($record->ktm_path),
        ],
    ];
@endphp

<style>
    .sd-doc-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 640px) {
        .sd-doc-grid { grid-template-columns: 1fr; }
    }
    .sd-doc-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
    }
    .dark .sd-doc-card {
        border-color: rgba(255, 255, 255, 0.1);
        background: rgba(255, 255, 255, 0.03);
    }
    .sd-doc-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .dark .sd-doc-title { color: #f8fafc; }
    .sd-doc-sub {
        font-size: 11.5px;
        color: #64748b;
        margin: 3px 0 0;
        word-break: break-all;
    }
    .dark .sd-doc-sub { color: #a1a1aa; }
    .sd-doc-thumb {
        width: 100%;
        height: 150px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }
    .dark .sd-doc-thumb { border-color: rgba(255, 255, 255, 0.1); }
    .sd-doc-actions {
        display: flex;
        gap: 8px;
    }
    .sd-doc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        background: #005DA3;
        color: #ffffff;
    }
    .sd-doc-btn:hover { background: #00447A; }
    .sd-doc-btn-outline {
        background: transparent;
        border: 1px solid #cbd5e1;
        color: #334155;
    }
    .dark .sd-doc-btn-outline {
        border-color: rgba(255, 255, 255, 0.18);
        color: #e4e4e7;
    }
</style>

<div class="sd-doc-grid">
    @foreach ($docs as $doc)
        @php
            $isImage = $doc['path'] && preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', (string) $doc['path']);
        @endphp
        <div class="sd-doc-card">
            <div>
                <p class="sd-doc-title">{{ $doc['label'] }}</p>
                <p class="sd-doc-sub">{{ $doc['path'] ? basename($doc['path']) : 'Belum diunggah oleh pelamar' }}</p>
            </div>

            @if ($doc['url'] && $isImage)
                <img src="{{ $doc['url'] }}" alt="{{ $doc['label'] }}" class="sd-doc-thumb">
            @endif

            <div class="sd-doc-actions">
                @if ($doc['url'])
                    <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="sd-doc-btn">
                        Buka Berkas
                    </a>
                    <a href="{{ $doc['url'] }}" download class="sd-doc-btn sd-doc-btn-outline">
                        Unduh
                    </a>
                @else
                    <span style="font-size: 12px; color: #94a3b8; font-style: italic;">Tidak ada berkas</span>
                @endif
            </div>
        </div>
    @endforeach
</div>
