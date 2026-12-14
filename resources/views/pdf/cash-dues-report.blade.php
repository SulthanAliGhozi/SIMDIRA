<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Iuran Kas Pengurus HIMADIRA</title>
    <style>
        @page {
            margin: 16mm 15mm 19mm 15mm;
        }
        .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Hal. " counter(page); }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #111827;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .letterhead { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .letterhead td { vertical-align: middle; }
        .lh-logo { width: 58px; text-align: center; }
        .lh-logo img { width: 50px; height: 50px; }
        .lh-center { text-align: center; padding: 0 10px; }
        .lh-inst { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #334155; margin: 0; }
        .lh-org { font-size: 12px; font-weight: bold; color: #001529; margin: 2px 0 0; }
        .lh-cab { font-size: 9px; font-weight: bold; color: #005DA3; margin: 2px 0 0; }
        .lh-addr { font-size: 7.5px; color: #475569; margin: 2px 0 0; }
        .rule-thick { height: 2.4px; background-color: #001529; margin-top: 5px; }
        .rule-thin { height: 0.8px; background-color: #005DA3; margin-top: 2px; margin-bottom: 14px; }

        .doc-title-bar { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .doc-title-bar h1 { margin: 0; font-size: 12px; text-transform: uppercase; color: #001529; letter-spacing: 0.4px; }
        .doc-title-bar p { margin: 3px 0 0; font-size: 8.5px; color: #475569; }

        table.summary-grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary-grid > tbody > tr > td { vertical-align: top; width: 50%; }
        table.mini { width: 100%; border-collapse: collapse; }
        table.mini th {
            background-color: #f1f5f9;
            color: #001529;
            font-size: 8px;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
        }
        table.mini td { padding: 5px 8px; border: 1px solid #cbd5e1; font-size: 8.5px; }
        table.mini td.num { text-align: right; font-weight: bold; color: #001529; white-space: nowrap; }

        .section-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #001529;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 12px 0 8px;
        }

        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th {
            background-color: #001529;
            color: #ffffff;
            text-align: left;
            padding: 6px 6px;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #001529;
        }
        table.data td { border: 1px solid #cbd5e1; padding: 5.5px 6px; vertical-align: middle; font-size: 8.5px; }
        table.data tbody tr:nth-child(even) td { background-color: #f8fafc; }

        .text-right { text-align: right; white-space: nowrap; }
        .text-center { text-align: center; }
        .muted { color: #475569; font-size: 7.5px; }

        .pill {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #94a3b8;
            color: #1e293b;
            white-space: nowrap;
        }
        .pill-done { border-color: #15803d; color: #166534; }
        .pill-wait { border-color: #b45309; color: #92400e; }
        .pill-unpaid { border-color: #b91c1c; color: #991b1b; }

        .sign-wrap { width: 100%; margin-top: 24px; page-break-inside: avoid; }
        .sign-wrap td { width: 50%; text-align: center; vertical-align: top; font-size: 9px; }
        .sign-space { height: 50px; }
        .sign-line {
            display: inline-block;
            border-bottom: 1px solid #0f172a;
            padding: 0 22px 2px;
            font-weight: bold;
            color: #001529;
        }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Monitoring Iuran Kas Pengurus HIMADIRA Kabinet Resonansi · D3 RPLA Telkom University</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <table class="doc-title-bar">
        <tr>
            <td>
                <h1>Laporan Monitoring Iuran Kas Bulanan Pengurus</h1>
                <p>Disusun oleh Biro Administrasi &amp; Keuangan (Adkeu) · {{ $cabinet?->name ?? 'HIMADIRA · Kabinet Resonansi' }}</p>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p><strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    <table class="summary-grid">
        <tr>
            <td style="padding-right: 6px;">
                <table class="mini">
                    <thead><tr><th colspan="2">Rekap Status Pembayaran</th></tr></thead>
                    <tbody>
                        <tr><td>Sudah Lunas</td><td class="num" style="color: #166534;">{{ $summary['paid_count'] }} tagihan</td></tr>
                        <tr><td>Menunggu Verifikasi</td><td class="num" style="color: #92400e;">{{ $summary['pending_count'] }} tagihan</td></tr>
                        <tr><td>Belum Bayar</td><td class="num" style="color: #991b1b;">{{ $summary['unpaid_count'] }} tagihan</td></tr>
                    </tbody>
                </table>
            </td>
            <td style="padding-left: 6px;">
                <table class="mini">
                    <thead><tr><th colspan="2">Rekap Nominal Iuran</th></tr></thead>
                    <tbody>
                        <tr><td>Total Terkumpul (Lunas)</td><td class="num" style="color: #166534;">Rp {{ number_format($summary['total_collected'], 0, ',', '.') }}</td></tr>
                        <tr><td>Tertunggak / Belum Verifikasi</td><td class="num" style="color: #991b1b;">Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}</td></tr>
                        <tr><td><strong>Total Target Tagihan</strong></td><td class="num" style="color: #005DA3;">Rp {{ number_format($summary['total_target'], 0, ',', '.') }}</td></tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <p class="section-heading">Daftar Tagihan Iuran Kas ({{ $dues->count() }} Entri)</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 24%;">Nama Pengurus</th>
                <th style="width: 15%;">Biro / Dept</th>
                <th style="width: 14%;">Periode</th>
                <th style="width: 13%; text-align: right;">Nominal</th>
                <th style="width: 14%;">Status</th>
                <th style="width: 15%;">Metode / Tgl</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dues as $i => $due)
                @php
                    $statusText = match ($due->status) {
                        'paid' => 'Lunas',
                        'pending' => 'Verifikasi',
                        default => 'Belum Bayar',
                    };
                    $statusClass = match ($due->status) {
                        'paid' => 'pill-done',
                        'pending' => 'pill-wait',
                        default => 'pill-unpaid',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $due->user?->name ?? '-' }}</strong>
                        @if ($due->user?->position)
                            <br><span class="muted">{{ $due->user->position }}</span>
                        @endif
                    </td>
                    <td>{{ $due->user?->division?->code ?? $due->user?->division?->name ?? '-' }}</td>
                    <td>{{ $due->period_label }}</td>
                    <td class="text-right">Rp {{ number_format($due->amount, 0, ',', '.') }}</td>
                    <td><span class="pill {{ $statusClass }}">{{ $statusText }}</span></td>
                    <td>
                        @php
                            $methodLabel = match ($due->payment_method) {
                                'transfer_manual' => 'Transfer Manual',
                                'midtrans' => 'Midtrans',
                                'manual' => 'Manual (Tunai)',
                                default => $due->payment_method ? ucwords(str_replace('_', ' ', $due->payment_method)) : '-',
                            };
                        @endphp
                        {{ $methodLabel }}
                        @if ($due->paid_at)
                            <br><span class="muted">{{ $due->paid_at->translatedFormat('d M Y') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 14px;">Belum ada tagihan iuran kas tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @php
        $ketuaName = \App\Models\OrganizationSetting::getValue('ketua_name');
        $bendaharaName = \App\Models\OrganizationSetting::getValue('bendahara_name');
        $cabLabel = \App\Models\OrganizationSetting::getValue('cabinet_name', 'Kabinet Resonansi');
        $cabPeriod = \App\Models\OrganizationSetting::getValue('cabinet_period', '2026');
    @endphp
    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Ketua Himpunan HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{!! $ketuaName ? e($ketuaName) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</span><br>
                <span class="muted">{{ $cabLabel }} · Periode {{ $cabPeriod }}</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Kepala Biro Administrasi &amp; Keuangan</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{!! $bendaharaName ? e($bendaharaName) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</span><br>
                <span class="muted">Penanggung Jawab Monitoring Kas</span>
            </td>
        </tr>
    </table>

</body>
</html>
