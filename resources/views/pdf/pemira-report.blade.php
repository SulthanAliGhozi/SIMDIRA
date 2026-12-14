<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Rekapitulasi Pemira {{ $election->title }}</title>
    <style>
        @page { margin: 16mm 16mm 19mm 16mm; }
        .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Hal. " counter(page); }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; line-height: 1.5; margin: 0; padding: 0; }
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
        .doc-title { font-size: 12px; font-weight: bold; color: #001529; letter-spacing: 0.5px; text-transform: uppercase; margin: 0; text-decoration: underline; }
        .doc-number { font-size: 8.5px; color: #334155; margin: 3px 0 0; }
        .section-heading { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #001529; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin: 14px 0 8px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.meta td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.meta td.k { width: 25%; color: #475569; font-weight: bold; background-color: #f8fafc; }
        table.meta td.v { width: 25%; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background-color: #001529; color: #fff; text-align: left; padding: 6px; font-size: 8px; text-transform: uppercase; border: 1px solid #001529; }
        table.data td { border: 1px solid #cbd5e1; padding: 6px; font-size: 8.5px; }
        table.data tbody tr:nth-child(even) td { background-color: #f8fafc; }
        .sign-wrap { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .sign-wrap td { width: 50%; text-align: center; vertical-align: top; font-size: 9px; }
        .sign-space { height: 50px; }
        .sign-line { display: inline-block; border-bottom: 1px solid #0f172a; padding: 0 22px 2px; font-weight: bold; color: #001529; }
        .muted { color: #475569; font-size: 7.5px; }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Berita Acara Resmi Hasil Pemira HIMADIRA · D3 RPLA Telkom University</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <div class="doc-title-block">
        <p class="doc-title">Berita Acara Rekapitulasi Hasil Pemira HIMADIRA</p>
        <p class="doc-number"><strong>{{ $election->title }}</strong> · Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
    </div>

    <p class="section-heading">I. Ringkasan Pelaksanaan &amp; Partisipasi Pemilih</p>
    <table class="meta">
        <tr>
            <td class="k">Jadwal Mulai</td>
            <td class="v">{{ $election->start_at?->translatedFormat('d F Y, H:i') }} WIB</td>
            <td class="k">Jadwal Selesai</td>
            <td class="v">{{ $election->end_at?->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="k">Total DPT Terdaftar</td>
            <td class="v"><strong>{{ $totalDpt }} pemilih</strong></td>
            <td class="k">Total Suara Sah Masuk</td>
            <td class="v"><strong>{{ $totalVotes }} suara ({{ $turnoutPct }}%)</strong></td>
        </tr>
    </table>

    <p class="section-heading">II. Rekapitulasi Perolehan Suara Pasangan Calon</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 10%; text-align: center;">No. Urut</th>
                <th style="width: 34%;">Pasangan Calon (Ketua &amp; Wakil)</th>
                <th style="width: 28%;">Tagline / Kabinet Usungan</th>
                <th style="width: 14%; text-align: right;">Perolehan Suara</th>
                <th style="width: 14%; text-align: right;">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($election->candidates as $c)
                @php
                    $cnt = (int) ($c->votes_count ?? 0);
                    $pct = $totalVotes > 0 ? round(($cnt / $totalVotes) * 100, 1) : 0;
                @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold;">0{{ $c->candidate_number }}</td>
                    <td><strong>{{ $c->chair_name }}</strong> &amp; <strong>{{ $c->vice_name }}</strong></td>
                    <td>{{ $c->tagline ?: '-' }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $cnt }} suara</td>
                    <td style="text-align: right; font-weight: bold; color: #005DA3;">{{ $pct }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br><strong>Ketua Himpunan HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">HIMADIRA Telkom University</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br><strong>Ketua Komisi Pemilihan Umum (KPU) HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">Panitia Pelaksana Pemira</span>
            </td>
        </tr>
    </table>

</body>
</html>
