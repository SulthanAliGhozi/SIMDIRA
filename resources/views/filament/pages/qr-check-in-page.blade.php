<x-filament-panels::page>
    <style>
        .sd-qr-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 20px; }
        .sd-qr-left { grid-column: span 5 / span 5; }
        .sd-qr-right { grid-column: span 7 / span 7; }
        @media (max-width: 1024px) {
            .sd-qr-left, .sd-qr-right { grid-column: span 12 / span 12; }
        }
        .sd-qr-card {
            border: 1px solid #DCE7F2;
            border-radius: 14px;
            background: #FFFFFF;
            padding: 20px;
        }
        .dark .sd-qr-card {
            border-color: rgba(56, 189, 248, 0.16);
            background: #071F36;
        }
        .sd-qr-reader {
            width: 100%;
            min-height: 260px;
            border-radius: 12px;
            overflow: hidden;
            background: #001529;
            border: 2px dashed rgba(0, 93, 163, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #CBD5E1;
            font-size: 13px;
            text-align: center;
            padding: 12px;
        }
        .sd-qr-status-bar {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 10px;
            background: #F4F7FA;
            border: 1px solid #DCE7F2;
            font-size: 12px;
            color: #334155;
        }
        .dark .sd-qr-status-bar {
            background: #0B2742;
            border-color: rgba(56, 189, 248, 0.18);
            color: #CBD5E1;
        }
        .sd-qr-resume-btn {
            display: none;
            width: 100%;
            margin-top: 10px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #059669;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 800;
            border: none;
            cursor: pointer;
        }
        .sd-qr-resume-btn:hover { background: #047857; }
        .sd-qr-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .sd-qr-table th {
            text-align: left;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            background: #F0F6FC;
            color: #001D36;
            border-bottom: 1px solid #DCE7F2;
        }
        .dark .sd-qr-table th { background: #0B2742; color: #E2E8F0; border-bottom-color: rgba(56,189,248,0.16); }
        .sd-qr-table td { padding: 10px 12px; border-bottom: 1px solid #EEF2F6; vertical-align: middle; }
        .dark .sd-qr-table td { border-bottom-color: rgba(255,255,255,0.06); }
    </style>

    <div class="sd-qr-grid">
        {{-- Kiri: Kamera Scanner + Input Manual --}}
        <div class="sd-qr-left" style="display:flex;flex-direction:column;gap:16px;">
            <div class="sd-qr-card">
                {{-- wire:ignore menjaga stream video & state scanner tidak rusak saat Livewire me-render ulang --}}
                <div wire:ignore>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
                        <div>
                            <h3 style="margin:0;font-size:15px;font-weight:800;color:#001D36;" class="dark:text-white">Kamera Scanner QR</h3>
                            <p style="margin:2px 0 0;font-size:12px;color:#64748B;">Mendukung QR E-Tiket (Check-In) &amp; QR E-Sertifikat (Verifikasi Keaslian).</p>
                        </div>
                        <button type="button" id="sd-start-cam-btn"
                                style="padding:7px 14px;border-radius:8px;background:#005DA3;color:#fff;font-size:12px;font-weight:700;border:none;cursor:pointer;white-space:nowrap;">
                            Aktifkan Kamera
                        </button>
                    </div>

                    <div id="sd-qr-reader" class="sd-qr-reader">
                        Klik "Aktifkan Kamera" untuk mulai memindai QR E-Tiket
                    </div>

                    <button type="button" id="sd-resume-cam-btn" class="sd-qr-resume-btn">
                        Lanjut Scan Peserta Berikutnya &rarr;
                    </button>

                    <div class="sd-qr-status-bar">
                        <span id="sd-cam-status">Status: Kamera nonaktif</span>
                        <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" id="sd-auto-next" style="accent-color:#005DA3;">
                            <span>Auto-lanjut (antrean)</span>
                        </label>
                    </div>
                </div>

                <div style="margin-top:16px;padding-top:16px;border-top:1px solid #E2E8F0;">
                    <form wire:submit.prevent="processCheckIn" style="display:flex;gap:8px;">
                        <input type="text"
                               wire:model="manualCode"
                               placeholder="Ketik kode E-Tiket (EVT-...) atau Sertifikat (CERT-...)"
                               style="flex:1;padding:9px 12px;border-radius:8px;border:1px solid #CBD5E1;font-family:ui-monospace,monospace;font-size:13px;background:transparent;">
                        <button type="submit"
                                style="padding:9px 16px;border-radius:8px;background:#001D36;color:#fff;font-size:13px;font-weight:700;border:none;cursor:pointer;white-space:nowrap;">
                            Check-In
                        </button>
                    </form>
                </div>
            </div>

            @if ($lastResult)
                @php
                    $st = $lastResult['status'] ?? 'error';
                    $bg = match ($st) {
                        'checked_in' => '#ECFDF5',
                        'certificate_verified' => '#EFF6FF',
                        'already_checked_in' => '#FFFBEB',
                        default => '#FEF2F2',
                    };
                    $bd = match ($st) {
                        'checked_in' => '#6EE7B7',
                        'certificate_verified' => '#93C5FD',
                        'already_checked_in' => '#FCD34D',
                        default => '#FCA5A5',
                    };
                    $tx = match ($st) {
                        'checked_in' => '#065F46',
                        'certificate_verified' => '#1E3A8A',
                        'already_checked_in' => '#92400E',
                        default => '#991B1B',
                    };
                    $heading = match ($st) {
                        'checked_in' => 'CHECK-IN PESERTA BERHASIL',
                        'certificate_verified' => 'E-SERTIFIKAT ASLI TERVERIFIKASI',
                        'already_checked_in' => 'PESERTA SUDAH CHECK-IN SEBELUMNYA',
                        default => 'VERIFIKASI / CHECK-IN GAGAL',
                    };
                @endphp
                <div style="border:1px solid {{ $bd }};background:{{ $bg }};color:{{ $tx }};border-radius:12px;padding:14px 16px;">
                    <p style="margin:0;font-size:13px;font-weight:800;">{{ $heading }}</p>
                    <p style="margin:4px 0 0;font-size:12.5px;">{{ $lastResult['message'] ?? '' }}</p>
                    <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        @if (! empty($lastResult['certificate']['certificate_code']))
                            <span style="font-family:ui-monospace,monospace;font-size:11.5px;font-weight:700;padding:3px 8px;border-radius:6px;background:rgba(255,255,255,0.8);">
                                {{ $lastResult['certificate']['certificate_code'] }}
                            </span>
                            <a href="{{ route('portal.certificate.verify', $lastResult['certificate']['certificate_code']) }}"
                               target="_blank"
                               style="font-size:12px;font-weight:700;color:#005DA3;text-decoration:underline;">
                                Buka Halaman Verifikasi &rarr;
                            </a>
                        @endif
                        @if (! empty($lastResult['registration']['registration_code']))
                            <span style="font-family:ui-monospace,monospace;font-size:11.5px;font-weight:700;padding:3px 8px;border-radius:6px;background:rgba(255,255,255,0.8);">
                                {{ $lastResult['registration']['registration_code'] }}
                            </span>
                            <a href="{{ route('pdf.event-certificate', $lastResult['registration']['registration_code']) }}"
                               target="_blank"
                               style="font-size:12px;font-weight:700;color:#005DA3;text-decoration:underline;">
                                Unduh E-Sertifikat PDF &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- Kanan: Daftar Peserta Hadir Terbaru --}}
        <div class="sd-qr-right">
            <div class="sd-qr-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                    <div>
                        <h3 style="margin:0;font-size:15px;font-weight:800;color:#001D36;" class="dark:text-white">Riwayat Check-In Terbaru</h3>
                        <p style="margin:2px 0 0;font-size:12px;color:#64748B;">Peserta yang sudah check-in otomatis mendapatkan E-Sertifikat PDF.</p>
                    </div>
                    <span style="padding:4px 10px;border-radius:9999px;background:#E6F1FA;color:#005DA3;font-size:11.5px;font-weight:800;">
                        {{ $this->recentCheckIns->count() }} Terbaru
                    </span>
                </div>

                <div style="overflow-x:auto;">
                    <table class="sd-qr-table">
                        <thead>
                            <tr>
                                <th>Peserta</th>
                                <th>Event</th>
                                <th>Kode / Sertifikat</th>
                                <th>Waktu Hadir</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->recentCheckIns as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row->name }}</strong><br>
                                        <span style="font-size:11px;color:#64748B;font-family:ui-monospace,monospace;">{{ $row->nim }}</span>
                                    </td>
                                    <td style="font-size:12px;">{{ \Illuminate\Support\Str::limit($row->event?->title ?? '-', 30) }}</td>
                                    <td>
                                        <span style="font-family:ui-monospace,monospace;font-size:11.5px;font-weight:700;color:#005DA3;">{{ $row->registration_code }}</span>
                                        @if ($row->certificate_code)
                                            <br><span style="font-family:ui-monospace,monospace;font-size:10.5px;color:#15803D;">{{ $row->certificate_code }}</span>
                                        @endif
                                    </td>
                                    <td style="font-size:12px;">{{ $row->attended_at?->translatedFormat('d M Y, H:i') }} WIB</td>
                                    <td>
                                        <a href="{{ route('pdf.event-certificate', $row->registration_code) }}"
                                           target="_blank"
                                           style="display:inline-block;padding:4px 9px;border-radius:6px;background:#E6F1FA;color:#005DA3;font-size:11.5px;font-weight:700;text-decoration:none;">
                                            Sertifikat PDF
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align:center;padding:24px;color:#64748B;">Belum ada peserta yang check-in.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        (function () {
            const btn = document.getElementById('sd-start-cam-btn');
            const resumeBtn = document.getElementById('sd-resume-cam-btn');
            const box = document.getElementById('sd-qr-reader');
            const statusEl = document.getElementById('sd-cam-status');
            const autoNextEl = document.getElementById('sd-auto-next');
            if (!btn || !box || btn.dataset.sdBound === '1') return;
            btn.dataset.sdBound = '1';

            let scanner = null;
            let running = false;
            let paused = false;
            let isProcessing = false;
            let lastHandledCode = '';
            let lastHandledAt = 0;
            let autoTimer = null;

            function normalizeCode(raw) {
                const text = String(raw || '').trim();
                const match = text.match(/(EVT-[A-Z0-9\-]+|CERT-[A-Z0-9\-]+)/i);
                return (match ? match[1] : text).toUpperCase();
            }

            function setStatus(text) {
                if (statusEl) statusEl.textContent = 'Status: ' + text;
            }

            function resumeScanning() {
                if (autoTimer) {
                    clearTimeout(autoTimer);
                    autoTimer = null;
                }
                if (!scanner || !running) return;
                try {
                    scanner.resume();
                } catch (_) {}
                paused = false;
                isProcessing = false;
                if (resumeBtn) resumeBtn.style.display = 'none';
                setStatus('Kamera aktif · Siap memindai QR berikutnya');
            }

            async function stopCamera() {
                if (autoTimer) {
                    clearTimeout(autoTimer);
                    autoTimer = null;
                }
                if (scanner && running) {
                    try { await scanner.stop(); } catch (_) {}
                    try { await scanner.clear(); } catch (_) {}
                }
                scanner = null;
                running = false;
                paused = false;
                isProcessing = false;
                if (resumeBtn) resumeBtn.style.display = 'none';
                btn.textContent = 'Aktifkan Kamera';
                box.innerHTML = 'Kamera dihentikan. Klik "Aktifkan Kamera" untuk mulai lagi.';
                setStatus('Kamera nonaktif');
            }

            if (resumeBtn) {
                resumeBtn.addEventListener('click', function () {
                    // Izinkan scan kode baru (tetap reset kode terakhir bila panitia sengaja klik lanjut)
                    lastHandledCode = '';
                    lastHandledAt = 0;
                    resumeScanning();
                });
            }

            btn.addEventListener('click', async function () {
                if (typeof Html5Qrcode === 'undefined') {
                    box.innerHTML = 'Library kamera sedang dimuat atau offline. Gunakan input kode manual di bawah.';
                    return;
                }
                if (running) {
                    await stopCamera();
                    return;
                }
                try {
                    box.innerHTML = '';
                    scanner = new Html5Qrcode('sd-qr-reader');
                    await scanner.start(
                        { facingMode: 'environment' },
                        { fps: 8, qrbox: { width: 220, height: 220 } },
                        async function (decodedText) {
                            // Kunci ketat: abaikan semua frame tambahan saat sedang memproses atau jeda
                            if (isProcessing || paused) return;

                            const code = normalizeCode(decodedText);
                            const now = Date.now();
                            // Di mode auto-lanjut, abaikan QR yang SAMA selama 15 detik bila masih di depan kamera
                            if (code === lastHandledCode && (now - lastHandledAt) < 15000) {
                                return;
                            }

                            isProcessing = true;
                            paused = true;
                            lastHandledCode = code;
                            lastHandledAt = now;

                            // Segera bekukan kamera agar tidak membaca frame kedua
                            try { scanner.pause(true); } catch (_) {}
                            setStatus('Memverifikasi kode ' + code + '...');

                            try {
                                await @this.call('processCheckIn', decodedText);
                            } catch (_) {
                                // Error sudah ditampilkan oleh Livewire/Filament
                            } finally {
                                isProcessing = false;
                                if (!running) return;

                                if (autoNextEl && autoNextEl.checked) {
                                    setStatus('Selesai (' + code + ') · Siap QR berikutnya dalam 2 detik...');
                                    autoTimer = setTimeout(function () {
                                        if (running && paused) resumeScanning();
                                    }, 2000);
                                } else {
                                    setStatus('Selesai (' + code + ') · Kamera dijeda agar tidak spam');
                                    if (resumeBtn) resumeBtn.style.display = 'block';
                                }
                            }
                        }
                    );
                    running = true;
                    paused = false;
                    isProcessing = false;
                    btn.textContent = 'Matikan Kamera';
                    setStatus('Kamera aktif · Arahkan ke QR E-Tiket');
                } catch (err) {
                    box.innerHTML = 'Akses kamera tidak tersedia di perangkat/browser ini. Silakan gunakan input kode tiket manual di bawah.';
                    setStatus('Kamera tidak tersedia');
                }
            });

            // Matikan kamera otomatis jika panitia pindah halaman di Filament SPA
            document.addEventListener('livewire:navigating', function () {
                if (running) stopCamera();
            }, { once: true });
        })();
    </script>
</x-filament-panels::page>
