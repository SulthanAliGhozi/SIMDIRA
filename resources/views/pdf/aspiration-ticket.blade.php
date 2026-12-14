<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Tindak Lanjut Lapor Dira {{ $aspiration->ticket_code }}</title>
    <style>
        @page {
            margin: 18mm 18mm 20mm 18mm;
        }
        .pdf-footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; }
        .pdf-footer table { width: 100%; border-collapse: collapse; }
        .pdf-footer .page-num:after { content: "Hal. " counter(page); }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111827;
            line-height: 1.55;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi 3 Kolom */
        .letterhead {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .letterhead td {
            vertical-align: middle;
        }
        .lh-logo {
            width: 62px;
            text-align: center;
        }
        .lh-logo img {
            width: 54px;
            height: 54px;
        }
        .lh-center {
            text-align: center;
            padding: 0 10px;
        }
        .lh-inst {
            font-size: 8.5px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #334155;
            margin: 0;
        }
        .lh-org {
            font-size: 12.5px;
            font-weight: bold;
            color: #001529;
            margin: 2px 0 0;
            letter-spacing: 0.3px;
        }
        .lh-cab {
            font-size: 9.5px;
            font-weight: bold;
            color: #005DA3;
            margin: 2px 0 0;
        }
        .lh-addr {
            font-size: 7.5px;
            color: #475569;
            margin: 3px 0 0;
        }
        .rule-thick {
            height: 2.5px;
            background-color: #001529;
            margin-top: 6px;
        }
        .rule-thin {
            height: 0.8px;
            background-color: #005DA3;
            margin-top: 2px;
            margin-bottom: 18px;
        }

        /* Judul Dokumen Formal */
        .doc-title-block {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-title {
            font-size: 12.5px;
            font-weight: bold;
            color: #001529;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }
        .doc-number {
            font-size: 9.5px;
            color: #334155;
            margin: 4px 0 0;
        }

        /* Bagian Bernomor */
        .section-heading {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #001529;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 16px 0 8px;
        }

        /* Tabel Metadata Bersih */
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.meta td {
            padding: 5.5px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        table.meta td.k {
            width: 24%;
            color: #475569;
            font-weight: bold;
            background-color: #f8fafc;
        }
        table.meta td.v {
            width: 26%;
            color: #0f172a;
        }

        /* Blok Uraian Formal (garis aksen kiri, tanpa kotak warna norak) */
        .content-block {
            border-left: 3px solid #005DA3;
            padding: 6px 0 6px 12px;
            margin: 8px 0 12px;
        }
        .content-subject {
            font-size: 11px;
            font-weight: bold;
            color: #001529;
            margin: 0 0 6px;
        }
        .content-body {
            margin: 0;
            color: #1e293b;
            white-space: pre-line;
            text-align: left;
        }

        .response-block {
            border-left: 3px solid #001529;
            background-color: #f8fafc;
            padding: 10px 12px;
            margin: 8px 0 14px;
        }
        .response-meta {
            margin: 8px 0 0;
            font-size: 8.5px;
            color: #475569;
            font-style: italic;
        }

        /* Tag Status Formal (monokrom + garis tegas, tidak mencolok) */
        .status-tag {
            display: inline-block;
            border: 1px solid #005DA3;
            color: #005DA3;
            padding: 2px 7px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }

        /* Pengesahan & QR */
        .approval-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .approval-table td {
            vertical-align: top;
        }
        .qr-cell {
            width: 34%;
            border: 1px solid #e2e8f0;
            padding: 10px;
            text-align: center;
        }
        .qr-cell img {
            width: 86px;
            height: 86px;
        }
        .qr-caption {
            font-size: 8px;
            color: #475569;
            margin: 5px 0 0;
            line-height: 1.35;
        }
        .sign-cell {
            width: 66%;
            padding-left: 36px;
            text-align: center;
        }
        .sign-space {
            height: 56px;
        }
        .sign-name {
            font-weight: bold;
            color: #001529;
            border-bottom: 1px solid #0f172a;
            display: inline-block;
            padding: 0 14px 2px;
        }
        .sign-role {
            font-size: 8.5px;
            color: #475569;
            margin-top: 3px;
        }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · HIMADIRA Kabinet Resonansi · Dokumen Resmi Layanan Lapor Dira</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @php
        $statusLabel = match ($aspiration->status) {
            'resolved' => 'Selesai Ditindaklanjuti',
            'escalated' => 'Diteruskan ke Prodi',
            'reviewed' => 'Sedang Ditinjau',
            default => 'Laporan Masuk',
        };
    @endphp

    {{-- Kop Surat Resmi HIMADIRA Telkom University --}}
    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    {{-- Judul Dokumen --}}
    <div class="doc-title-block">
        <p class="doc-title">Lembar Pencatatan &amp; Tindak Lanjut Lapor Dira</p>
        <p class="doc-number">Nomor Tiket: <strong>{{ $aspiration->ticket_code }}</strong> · Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    {{-- Bagian I: Identitas & Klasifikasi --}}
    <p class="section-heading">I. Identitas &amp; Klasifikasi Laporan</p>
    <table class="meta">
        <tr>
            <td class="k">Kode Tiket</td>
            <td class="v"><strong>{{ $aspiration->ticket_code }}</strong></td>
            <td class="k">Waktu Diterima</td>
            <td class="v">{{ $aspiration->created_at?->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="k">Identitas Pelapor</td>
            <td class="v">
                @if ($aspiration->is_anonymous)
                    Anonim (Identitas Dirahasiakan)
                @else
                    {{ $aspiration->sender_name ?: 'Mahasiswa D3 RPLA' }}
                @endif
            </td>
            <td class="k">Status Penanganan</td>
            <td class="v"><span class="status-tag">{{ $statusLabel }}</span></td>
        </tr>
        <tr>
            <td class="k">Kontak Pelapor</td>
            <td class="v">{{ $aspiration->is_anonymous ? 'Dirahasiakan' : ($aspiration->sender_email ?: '-') }}</td>
            <td class="k">Kategori Laporan</td>
            <td class="v">{{ $aspiration->ai_category ?: 'Umum' }}</td>
        </tr>
        <tr>
            <td class="k">Tingkat Urgensi</td>
            <td class="v"><strong>{{ $aspiration->ai_urgency ?: 'Sedang' }}</strong></td>
            <td class="k">Sentimen</td>
            <td class="v">{{ $aspiration->ai_sentiment ?: 'Netral' }}</td>
        </tr>
    </table>

    {{-- Bagian II: Uraian Laporan --}}
    <p class="section-heading">II. Uraian Aspirasi / Pengaduan</p>
    <div class="content-block">
        <p class="content-subject">{{ $aspiration->title }}</p>
        <p class="content-body">{{ $aspiration->content }}</p>
    </div>

    {{-- Bagian III: Tanggapan Resmi --}}
    <p class="section-heading">III. Tanggapan &amp; Tindak Lanjut Departemen Internal</p>
    <div class="response-block">
        <p class="content-body">{{ trim((string) ($aspiration->official_response ?: 'Laporan telah tercatat secara resmi melalui layanan Lapor Dira SIMDIRA dan sedang dalam antrean peninjauan Departemen Internal HIMADIRA.')) }}</p>
        @if ($aspiration->responded_at)
            <p class="response-meta">
                Dicatat oleh {{ $aspiration->responder?->name ?? 'Departemen Internal HIMADIRA' }} pada {{ $aspiration->responded_at->translatedFormat('d F Y, H:i') }} WIB.
            </p>
        @endif
    </div>

    {{-- Verifikasi QR & Blok Pengesahan --}}
    <table class="approval-table">
        <tr>
            <td class="qr-cell">
                <img src="{{ $qrDataUri }}" alt="QR Verifikasi">
                <p class="qr-caption">
                    <strong>Verifikasi Dokumen</strong><br>
                    Tiket {{ $aspiration->ticket_code }}<br>
                    Portal SIMDIRA HIMADIRA
                </p>
            </td>
            <td class="sign-cell">
                <p style="margin: 0;">Bandung, {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 2px 0 0;">Mengetahui,<br><strong>Departemen Internal HIMADIRA</strong></p>
                <div class="sign-space"></div>
                <p style="margin: 0;">
                    <span class="sign-name">{{ $aspiration->responder?->name ?? 'Ketua Departemen Internal' }}</span>
                </p>
                <p class="sign-role">HIMADIRA Kabinet Resonansi · Fakultas Ilmu Terapan</p>
            </td>
        </tr>
    </table>

</body>
</html>
