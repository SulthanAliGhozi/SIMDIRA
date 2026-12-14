@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $dues = $record->cashDues()->orderByDesc('year')->orderByDesc('month')->limit(24)->get();
@endphp

@if ($dues->isNotEmpty())
    <div style="overflow-x: auto;">
        <table class="sd-mini-table">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Metode / Tanggal</th>
                    <th>Bukti</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dues as $due)
                    @php
                        $cls = $due->status === 'paid' ? 'sd-pill-ok' : ($due->status === 'pending' ? 'sd-pill-warn' : 'sd-pill-no');
                        $label = match ($due->status) {
                            'paid' => 'Lunas',
                            'pending' => 'Verifikasi',
                            default => 'Belum Bayar',
                        };
                    @endphp
                    <tr>
                        <td><strong>{{ $due->period_label }}</strong></td>
                        <td>Rp {{ number_format($due->amount, 0, ',', '.') }}</td>
                        <td><span class="{{ $cls }}">{{ $label }}</span></td>
                        <td>
                            {{ $due->payment_method ? ucwords(str_replace('_', ' ', $due->payment_method)) : '-' }}
                            @if ($due->paid_at)
                                · {{ $due->paid_at->translatedFormat('d M Y') }}
                            @endif
                        </td>
                        <td>
                            @if ($due->proof_image)
                                <a href="/storage/{{ ltrim($due->proof_image, '/') }}" target="_blank" style="color: #005DA3; font-weight: 600; text-decoration: underline;">
                                    Lihat Bukti
                                </a>
                            @else
                                <span style="opacity: 0.5;">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p style="font-size: 13px; color: #64748b; padding: 8px 0;">Belum ada tagihan iuran kas untuk akun ini.</p>
@endif
