<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Evaluasi KPI Pengurus HIMADIRA</title>
    <style>
        @page { margin: 16mm 14mm 18mm 14mm; }
        .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Hal. " counter(page); }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #111827; line-height: 1.42; margin: 0; padding: 0; }
        .letterhead { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .letterhead td { vertical-align: middle; }
        .lh-logo { width: 58px; text-align: center; }
        .lh-logo img { width: 48px; height: 48px; }
        .lh-center { text-align: center; padding: 0 10px; }
        .lh-inst { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #334155; margin: 0; }
        .lh-org { font-size: 12px; font-weight: bold; color: #001529; margin: 2px 0 0; }
        .lh-cab { font-size: 9px; font-weight: bold; color: #005DA3; margin: 2px 0 0; }
        .lh-addr { font-size: 7.5px; color: #475569; margin: 2px 0 0; }
        .rule-thick { height: 2.3px; background-color: #001529; margin-top: 5px; }
        .rule-thin { height: 0.8px; background-color: #005DA3; margin-top: 2px; margin-bottom: 12px; }
        .doc-title-bar { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .doc-title-bar h1 { margin: 0; font-size: 11.5px; text-transform: uppercase; color: #001529; }
        .doc-title-bar p { margin: 2px 0 0; font-size: 8px; color: #475569; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th { background-color: #001529; color: #fff; text-align: left; padding: 5.5px 6px; font-size: 7.5px; text-transform: uppercase; border: 1px solid #001529; }
        table.data td { border: 1px solid #cbd5e1; padding: 4.5px 6px; vertical-align: middle; font-size: 8px; }
        table.data tbody tr:nth-child(even) td { background-color: #f8fafc; }
        .pill { display: inline-block; padding: 1.5px 5px; font-size: 7px; font-weight: bold; text-transform: uppercase; border: 1px solid #005DA3; color: #005DA3; white-space: nowrap; }
        .pill-a { border-color: #15803d; color: #166534; }
        .sign-wrap { width: 100%; margin-top: 22px; page-break-inside: avoid; }
        .sign-wrap td { width: 50%; text-align: center; vertical-align: top; font-size: 8.5px; }
        .sign-space { height: 46px; }
        .sign-line { display: inline-block; border-bottom: 1px solid #0f172a; padding: 0 22px 2px; font-weight: bold; color: #001529; }
        .muted { color: #475569; font-size: 7.5px; }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Rapor Evaluasi KPI Pengurus HIMADIRA · Biro Manajemen Organisasi</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <table class="doc-title-bar">
        <tr>
            <td>
                <h1>Rapor Evaluasi Keaktifan &amp; KPI Pengurus HIMADIRA</h1>
                <p>Disusun oleh Biro Manajemen Organisasi (MO) · Bobot: Kehadiran Rapat 50%, Ketepatan Iuran Kas 35%, Kontribusi Proker 15%</p>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p><strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">Rank</th>
                <th style="width: 24%;">Nama &amp; NIM</th>
                <th style="width: 18%;">Jabatan &amp; Unit</th>
                <th style="width: 13%; text-align: center;">Rapat (50%)</th>
                <th style="width: 13%; text-align: center;">Kas (35%)</th>
                <th style="width: 9%; text-align: center;">Skor</th>
                <th style="width: 18%;">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $r)
                <tr>
                    <td style="text-align: center; font-weight: bold;">#{{ $i + 1 }}</td>
                    <td><strong>{{ $r['name'] }}</strong><br><span class="muted">{{ $r['nim'] }}</span></td>
                    <td>{{ $r['position'] }}<br><span class="muted">{{ $r['division_code'] }}</span></td>
                    <td style="text-align: center;">{{ $r['att_pct'] }}% ({{ $r['attended'] }}/{{ $r['total_meetings'] }})</td>
                    <td style="text-align: center;">{{ $r['kas_pct'] }}% ({{ $r['dues_paid'] }}/{{ $r['dues_total'] }})</td>
                    <td style="text-align: center; font-weight: bold; color: #005DA3;">{{ $r['score'] }}</td>
                    <td><span class="pill {{ $r['score'] >= 85 ? 'pill-a' : '' }}">{{ $r['grade'] }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $ketuaName = \App\Models\OrganizationSetting::getValue('ketua_name');
        $cabShort = $cabinet?->short_name ?: \App\Models\OrganizationSetting::getValue('cabinet_name', 'Kabinet Resonansi');
    @endphp
    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br><strong>Ketua Himpunan HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{!! $ketuaName ? e($ketuaName) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</span><br>
                <span class="muted">{{ $cabShort }}</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br><strong>Kepala Biro Manajemen Organisasi</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">Evaluasi Kinerja Kepengurusan</span>
            </td>
        </tr>
    </table>

</body>
</html>
