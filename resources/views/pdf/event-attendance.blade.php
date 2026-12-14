<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Peserta {{ $event->title }}</title>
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

        .doc-title-block { text-align: center; margin-bottom: 14px; }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            color: #001529;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }
        .doc-number { font-size: 8.5px; color: #334155; margin: 3px 0 0; }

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

        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.meta td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.meta td.k { width: 20%; color: #475569; font-weight: bold; background-color: #f8fafc; }
        table.meta td.v { width: 30%; color: #0f172a; }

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
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 6px 6px;
            vertical-align: middle;
            font-size: 8.5px;
        }
        table.data tbody tr:nth-child(even) td { background-color: #f8fafc; }

        .code { font-family: DejaVu Sans Mono, monospace; font-size: 7.5px; font-weight: bold; color: #005DA3; }
        .muted { color: #475569; font-size: 7.5px; }
        .text-center { text-align: center; }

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
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Daftar Hadir Resmi Kegiatan HIMADIRA Kabinet Resonansi · D3 RPLA Telkom University</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @php
        $totalReg = $event->registrations->count();
        $attendedCount = $event->registrations->where('is_attended', true)->count();
        $paidCount = $event->registrations->whereIn('payment_status', ['paid', 'free'])->count();
    @endphp

    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <div class="doc-title-block">
        <p class="doc-title">Daftar Hadir Peserta Kegiatan / Program Kerja</p>
        <p class="doc-number"><strong>{{ $event->title }}</strong> · Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
    </div>

    <p class="section-heading">I. Informasi Kegiatan &amp; Rekapitulasi Peserta</p>
    <table class="meta">
        <tr>
            <td class="k">Nama Kegiatan</td>
            <td class="v"><strong>{{ $event->title }}</strong></td>
            <td class="k">Penyelenggara</td>
            <td class="v">{{ $event->division?->name ?? 'HIMADIRA Kabinet Resonansi' }}</td>
        </tr>
        <tr>
            <td class="k">Jadwal Pelaksanaan</td>
            <td class="v">{{ $event->start_at?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</td>
            <td class="k">Lokasi</td>
            <td class="v">{{ $event->location ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">Total Terdaftar</td>
            <td class="v"><strong>{{ $totalReg }} peserta</strong> ({{ $paidCount }} terkonfirmasi)</td>
            <td class="k">Sudah Check-In</td>
            <td class="v"><strong>{{ $attendedCount }}</strong> dari {{ $totalReg }} peserta</td>
        </tr>
    </table>

    <p class="section-heading">II. Presensi Peserta</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 17%;">Kode Tiket</th>
                <th style="width: 15%;">NIM</th>
                <th style="width: 24%;">Nama Peserta</th>
                <th style="width: 12%;">Pembayaran</th>
                <th style="width: 14%;">Status Hadir</th>
                <th style="width: 13%; text-align: center;">Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($event->registrations as $i => $reg)
                @php
                    $payLabel = match ($reg->payment_status) {
                        'paid' => 'Lunas',
                        'free' => 'Gratis',
                        'pending' => 'Menunggu',
                        default => strtoupper((string) $reg->payment_status),
                    };
                    $payClass = in_array($reg->payment_status, ['paid', 'free'], true) ? 'pill-done' : 'pill-wait';
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td><span class="code">{{ $reg->registration_code }}</span></td>
                    <td>{{ $reg->nim ?: '-' }}</td>
                    <td>
                        <strong>{{ $reg->name }}</strong>
                        @if ($reg->email)
                            <br><span class="muted">{{ $reg->email }}</span>
                        @endif
                    </td>
                    <td><span class="pill {{ $payClass }}">{{ $payLabel }}</span></td>
                    <td>
                        @if ($reg->is_attended)
                            <span class="pill pill-done">Hadir</span>
                            @if ($reg->attended_at)
                                <br><span class="muted">{{ $reg->attended_at->format('H:i') }} WIB</span>
                            @endif
                        @else
                            <span class="muted">Belum Check-in</span>
                        @endif
                    </td>
                    <td style="height: 22px;"></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 14px;">Belum ada peserta terdaftar pada kegiatan ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Ketua Pelaksana Kegiatan</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">{{ $event->division?->name ?? 'HIMADIRA Kabinet Resonansi' }}</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Sekretaris Kegiatan</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">HIMADIRA · D3 RPLA Telkom University</span>
            </td>
        </tr>
    </table>

</body>
</html>
