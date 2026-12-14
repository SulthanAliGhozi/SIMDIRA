<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Lapor Dira HIMADIRA</title>
    <style>
        @page {
            margin: 15mm 14mm 17mm 14mm;
        }
        .pdf-footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Halaman " counter(page); }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            color: #111827;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi 3 Kolom */
        .letterhead {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead td {
            vertical-align: middle;
        }
        .lh-logo {
            width: 58px;
            text-align: center;
        }
        .lh-logo img {
            width: 48px;
            height: 48px;
        }
        .lh-center {
            text-align: center;
            padding: 0 10px;
        }
        .lh-inst {
            font-size: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #334155;
            margin: 0;
        }
        .lh-org {
            font-size: 12.5px;
            font-weight: bold;
            color: #001529;
            margin: 1px 0 0;
        }
        .lh-cab {
            font-size: 9px;
            font-weight: bold;
            color: #005DA3;
            margin: 1px 0 0;
        }
        .lh-addr {
            font-size: 7.5px;
            color: #475569;
            margin: 2px 0 0;
        }
        .rule-thick {
            height: 2.2px;
            background-color: #001529;
            margin-top: 5px;
        }
        .rule-thin {
            height: 0.8px;
            background-color: #005DA3;
            margin-top: 2px;
            margin-bottom: 12px;
        }

        .doc-title-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .doc-title-bar h1 {
            margin: 0;
            font-size: 11.5px;
            text-transform: uppercase;
            color: #001529;
            letter-spacing: 0.4px;
        }
        .doc-title-bar p {
            margin: 2px 0 0;
            font-size: 8px;
            color: #475569;
        }

        /* Ringkasan Eksekutif Formal (2 Tabel Kecil Berdampingan) */
        table.summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.summary-grid > tbody > tr > td {
            vertical-align: top;
            width: 50%;
        }
        table.mini {
            width: 100%;
            border-collapse: collapse;
        }
        table.mini th {
            background-color: #f1f5f9;
            color: #001529;
            font-size: 8px;
            text-transform: uppercase;
            text-align: left;
            padding: 4px 7px;
            border: 1px solid #cbd5e1;
        }
        table.mini td {
            padding: 4px 7px;
            border: 1px solid #cbd5e1;
            font-size: 8px;
        }
        table.mini td.num {
            text-align: right;
            font-weight: bold;
            color: #001529;
            width: 18%;
        }

        /* Tabel Data Utama (Repeating Header + Clean Page Break) */
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data tr {
            page-break-inside: avoid;
        }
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
            padding: 5px 6px;
            vertical-align: top;
        }
        table.data tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .code {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 7.5px;
            font-weight: bold;
            color: #005DA3;
        }
        .muted {
            color: #475569;
            font-size: 7.5px;
        }
        .cat-name {
            display: block;
            font-weight: bold;
            color: #001529;
            margin-bottom: 4px;
        }
        .pill {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #94a3b8;
            color: #1e293b;
        }
        .pill-high {
            border-color: #b91c1c;
            color: #991b1b;
        }
        .pill-done {
            border-color: #15803d;
            color: #166534;
        }
        .pill-esc {
            border-color: #005DA3;
            color: #005DA3;
        }

        /* Blok Tanda Tangan Akhir */
        .sign-wrap {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sign-wrap td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sign-space {
            height: 48px;
        }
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
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Rekapitulasi Resmi Lapor Dira HIMADIRA Kabinet Resonansi · D3 RPLA Telkom University</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    {{-- Kop Surat Resmi HIMADIRA --}}
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'landscape'])

    {{-- Judul Laporan --}}
    <table class="doc-title-bar">
        <tr>
            <td>
                <h1>Laporan Rekapitulasi Lapor Dira · Aspirasi &amp; Advokasi Mahasiswa D3 RPLA</h1>
                <p>Disusun oleh Departemen Internal HIMADIRA · Total {{ $summary['total'] }} Laporan Tercatat ({{ $summary['anonymous'] }} Anonim)</p>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p><strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    {{-- Ringkasan Eksekutif --}}
    <table class="summary-grid">
        <tr>
            <td style="padding-right: 8px;">
                <table class="mini">
                    <thead>
                        <tr>
                            <th colspan="4">Ringkasan Status &amp; Urgensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Laporan Masuk</td><td class="num">{{ $summary['received'] }}</td>
                            <td>Urgensi Tinggi</td><td class="num">{{ $summary['high_urgency'] }}</td>
                        </tr>
                        <tr>
                            <td>Sedang Ditinjau</td><td class="num">{{ $summary['reviewed'] }}</td>
                            <td>Urgensi Sedang</td><td class="num">{{ $summary['medium_urgency'] }}</td>
                        </tr>
                        <tr>
                            <td>Diteruskan ke Prodi/FIT</td><td class="num">{{ $summary['escalated'] }}</td>
                            <td>Urgensi Rendah</td><td class="num">{{ $summary['low_urgency'] }}</td>
                        </tr>
                        <tr>
                            <td>Selesai Ditindaklanjuti</td><td class="num">{{ $summary['resolved'] }}</td>
                            <td><strong>Total Keseluruhan</strong></td><td class="num">{{ $summary['total'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="padding-left: 8px;">
                <table class="mini">
                    <thead>
                        <tr>
                            <th colspan="4">Distribusi Sentimen &amp; Kategori Utama</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $cats = array_slice($summary['by_category'] ?? [], 0, 4, true);
                            $catKeys = array_keys($cats);
                            $catVals = array_values($cats);
                            $sentRows = [
                                ['Sentimen Negatif', $summary['negative']],
                                ['Sentimen Netral', $summary['neutral']],
                                ['Sentimen Positif', $summary['positive']],
                                ['Pengiriman Anonim', $summary['anonymous']],
                            ];
                        @endphp
                        @for ($i = 0; $i < 4; $i++)
                            <tr>
                                <td>{{ $sentRows[$i][0] }}</td>
                                <td class="num">{{ $sentRows[$i][1] }}</td>
                                <td>{{ $catKeys[$i] ?? '-' }}</td>
                                <td class="num">{{ $catVals[$i] ?? 0 }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    {{-- Tabel Data Lengkap --}}
    <table class="data">
        <thead>
            <tr>
                <th style="width: 3.5%; text-align: center;">No</th>
                <th style="width: 11%;">Tiket &amp; Tanggal</th>
                <th style="width: 11.5%;">Pelapor</th>
                <th style="width: 10.5%;">Kategori &amp; Analisis</th>
                <th style="width: 28.5%;">Judul &amp; Uraian Laporan</th>
                <th style="width: 9.5%;">Status</th>
                <th style="width: 25.5%;">Tanggapan Resmi Departemen Internal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($aspirations as $index => $item)
                @php
                    $statusText = match ($item->status) {
                        'resolved' => 'Selesai',
                        'escalated' => 'Diteruskan',
                        'reviewed' => 'Ditinjau',
                        default => 'Masuk',
                    };
                    $statusPillClass = match ($item->status) {
                        'resolved' => 'pill-done',
                        'escalated' => 'pill-esc',
                        default => '',
                    };
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>
                        <span class="code">{{ $item->ticket_code }}</span><br>
                        <span class="muted">{{ $item->created_at?->translatedFormat('d M Y') }}</span>
                    </td>
                    <td>
                        {{ $item->is_anonymous ? 'Anonim' : ($item->sender_name ?: 'Mahasiswa D3 RPLA') }}
                        @if (! $item->is_anonymous && $item->sender_email)
                            <br><span class="muted">{{ \Illuminate\Support\Str::limit($item->sender_email, 22) }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="cat-name">{{ $item->ai_category ?: 'Umum' }}</span>
                        <span class="pill {{ $item->ai_urgency === 'Tinggi' ? 'pill-high' : '' }}">{{ $item->ai_urgency ?: 'Sedang' }}</span>
                        <span class="muted"> · {{ $item->ai_sentiment ?: 'Netral' }}</span>
                    </td>
                    <td>
                        <strong>{{ $item->title }}</strong><br>
                        <span style="color: #334155;">{{ \Illuminate\Support\Str::limit($item->content, 175) }}</span>
                    </td>
                    <td>
                        <span class="pill {{ $statusPillClass }}">{{ $statusText }}</span>
                    </td>
                    <td>
                        {{ $item->official_response ? \Illuminate\Support\Str::limit($item->official_response, 155) : 'Menunggu peninjauan Departemen Internal.' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 14px;">Belum ada data Lapor Dira tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Blok Pengesahan --}}
    @php
        $ketuaName = \App\Models\OrganizationSetting::getValue('ketua_name');
        $internalName = \App\Models\OrganizationSetting::getValue('internal_head_name');
        $cabLabel = \App\Models\OrganizationSetting::getValue('cabinet_name', 'Kabinet Resonansi');
        $cabPeriod = \App\Models\OrganizationSetting::getValue('cabinet_period', '2026');
    @endphp
    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Ketua Himpunan HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{!! $ketuaName ? e($ketuaName) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</span><br>
                <span class="muted">{{ $cabLabel }} · Periode {{ $cabPeriod }}</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Ketua Departemen Internal HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{!! $internalName ? e($internalName) : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' !!}</span><br>
                <span class="muted">Penanggung Jawab Layanan Lapor Dira</span>
            </td>
        </tr>
    </table>

</body>
</html>
