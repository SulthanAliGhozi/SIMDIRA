<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notulensi &amp; Presensi Rapat {{ $meeting->title }}</title>
    <style>
        @page {
            margin: 18mm 18mm 20mm 18mm;
        }
        .pdf-footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Hal. " counter(page); }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #111827;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        .letterhead { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .letterhead td { vertical-align: middle; }
        .lh-logo { width: 62px; text-align: center; }
        .lh-logo img { width: 54px; height: 54px; }
        .lh-center { text-align: center; padding: 0 10px; }
        .lh-inst { font-size: 8.5px; letter-spacing: 1px; text-transform: uppercase; color: #334155; margin: 0; }
        .lh-org { font-size: 12.5px; font-weight: bold; color: #001529; margin: 2px 0 0; }
        .lh-cab { font-size: 9.5px; font-weight: bold; color: #005DA3; margin: 2px 0 0; }
        .lh-addr { font-size: 7.5px; color: #475569; margin: 3px 0 0; }
        .rule-thick { height: 2.5px; background-color: #001529; margin-top: 6px; }
        .rule-thin { height: 0.8px; background-color: #005DA3; margin-top: 2px; margin-bottom: 16px; }

        .doc-title-block { text-align: center; margin-bottom: 16px; }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            color: #001529;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }
        .doc-number { font-size: 9px; color: #334155; margin: 4px 0 0; }

        .section-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #001529;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 14px 0 8px;
        }

        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.meta td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.meta td.k { width: 22%; color: #475569; font-weight: bold; background-color: #f8fafc; }
        table.meta td.v { width: 28%; color: #0f172a; }

        .content-block { border-left: 3px solid #005DA3; padding: 6px 0 6px 12px; margin: 6px 0 10px; }
        .content-body { margin: 0; color: #1e293b; white-space: pre-line; text-align: left; }

        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th {
            background-color: #001529;
            color: #ffffff;
            text-align: left;
            padding: 5.5px 6px;
            font-size: 8px;
            text-transform: uppercase;
            border: 1px solid #001529;
        }
        table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; font-size: 8.5px; }
        table.data tbody tr:nth-child(even) td { background-color: #f8fafc; }

        .muted { color: #475569; font-size: 7.5px; }
        .text-center { text-align: center; }

        .pill {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #15803d;
            color: #166534;
            white-space: nowrap;
        }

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
    <div class="pdf-footer"><table><tr><td>SIMDIRA · Berita Acara &amp; Notulensi Resmi Rapat HIMADIRA Kabinet Resonansi</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <div class="doc-title-block">
        <p class="doc-title">Berita Acara, Notulensi &amp; Daftar Hadir Rapat</p>
        <p class="doc-number">Kode Presensi: <strong>{{ $meeting->attendance_code }}</strong> · Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
    </div>

    <p class="section-heading">I. Identitas Rapat</p>
    <table class="meta">
        <tr>
            <td class="k">Agenda / Judul</td>
            <td class="v" colspan="3"><strong>{{ $meeting->title }}</strong></td>
        </tr>
        <tr>
            <td class="k">Hari &amp; Tanggal</td>
            <td class="v">{{ $meeting->start_at?->translatedFormat('l, d F Y') ?? '-' }}</td>
            <td class="k">Waktu</td>
            <td class="v">{{ $meeting->start_at?->format('H:i') ?? '-' }} s.d. {{ $meeting->end_at?->format('H:i') ?? '-' }} WIB</td>
        </tr>
        <tr>
            <td class="k">Lokasi / Media</td>
            <td class="v">{{ $meeting->location ?: '-' }}</td>
            <td class="k">Jumlah Kehadiran</td>
            <td class="v"><strong>{{ $meeting->attendances->count() }} pengurus</strong></td>
        </tr>
    </table>

    <p class="section-heading">II. Ringkasan Notulensi Rapat</p>
    <div class="content-block">
        <p class="content-body">{{ trim((string) ($meeting->ai_summary ?: $meeting->raw_notes ?: 'Belum ada catatan notulensi yang diinput pada rapat ini.')) }}</p>
    </div>

    @if (! empty($meeting->action_items) && is_array($meeting->action_items))
        <p class="section-heading">III. Daftar Tindak Lanjut (Action Items)</p>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 6%; text-align: center;">No</th>
                    <th style="width: 52%;">Tugas / Tindak Lanjut</th>
                    <th style="width: 24%;">PIC / Penanggung Jawab</th>
                    <th style="width: 18%;">Tenggat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($meeting->action_items as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item['task'] ?? '-' }}</td>
                        <td>{{ $item['pic'] ?? '-' }}</td>
                        <td>{{ $item['deadline'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="section-heading">{{ ! empty($meeting->action_items) ? 'IV' : 'III' }}. Daftar Hadir Pengurus</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">No</th>
                <th style="width: 30%;">Nama Pengurus</th>
                <th style="width: 24%;">Jabatan / Unit</th>
                <th style="width: 16%;">Status</th>
                <th style="width: 24%;">Waktu Presensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($meeting->attendances as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $att->user?->name ?? '-' }}</strong></td>
                    <td>{{ $att->user?->position ?? $att->user?->division?->name ?? '-' }}</td>
                    <td><span class="pill">{{ strtoupper($att->status ?: 'HADIR') }}</span></td>
                    <td>{{ $att->checked_in_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 12px;">Belum ada pengurus yang melakukan presensi pada rapat ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Ketua Himpunan HIMADIRA</strong>
                <div class="sign-space"></div>
                <span class="sign-line">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><br>
                <span class="muted">Kabinet Resonansi · Periode 2026</span>
            </td>
            <td>
                Bandung, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Notulis / Sekretaris Rapat</strong>
                <div class="sign-space"></div>
                <span class="sign-line">{{ $meeting->creator?->name ?: '___________________________' }}</span><br>
                <span class="muted">HIMADIRA · D3 RPLA Telkom University</span>
            </td>
        </tr>
    </table>

</body>
</html>
