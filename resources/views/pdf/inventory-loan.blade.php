<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Bukti Peminjaman Inventaris {{ $loan->loan_code }}</title>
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

        .letterhead { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .letterhead td { vertical-align: middle; }
        .lh-logo { width: 62px; text-align: center; }
        .lh-logo img { width: 54px; height: 54px; }
        .lh-center { text-align: center; padding: 0 10px; }
        .lh-inst { font-size: 8.5px; letter-spacing: 1px; text-transform: uppercase; color: #334155; margin: 0; }
        .lh-org { font-size: 12.5px; font-weight: bold; color: #001529; margin: 2px 0 0; letter-spacing: 0.3px; }
        .lh-cab { font-size: 9.5px; font-weight: bold; color: #005DA3; margin: 2px 0 0; }
        .lh-addr { font-size: 7.5px; color: #475569; margin: 3px 0 0; }
        .rule-thick { height: 2.5px; background-color: #001529; margin-top: 6px; }
        .rule-thin { height: 0.8px; background-color: #005DA3; margin-top: 2px; margin-bottom: 18px; }

        .doc-title-block { text-align: center; margin-bottom: 18px; }
        .doc-title {
            font-size: 12.5px;
            font-weight: bold;
            color: #001529;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }
        .doc-number { font-size: 9.5px; color: #334155; margin: 4px 0 0; }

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

        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.meta td { padding: 5.5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.meta td.k { width: 24%; color: #475569; font-weight: bold; background-color: #f8fafc; }
        table.meta td.v { width: 26%; color: #0f172a; }

        .content-block { border-left: 3px solid #005DA3; padding: 6px 0 6px 12px; margin: 8px 0 12px; }
        .content-body { margin: 0; color: #1e293b; white-space: pre-line; text-align: left; }

        .response-block { border-left: 3px solid #001529; background-color: #f8fafc; padding: 9px 12px; margin: 8px 0 14px; font-size: 9px; color: #334155; }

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
        .status-done { border-color: #15803d; color: #166534; }
        .status-danger { border-color: #b91c1c; color: #991b1b; }

        .approval-table { width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; }
        .approval-table td { vertical-align: top; }
        .qr-cell { width: 28%; border: 1px solid #e2e8f0; padding: 10px; text-align: center; }
        .qr-cell img { width: 84px; height: 84px; }
        .qr-caption { font-size: 7.5px; color: #475569; margin: 5px 0 0; line-height: 1.35; }
        .sign-cell { width: 36%; padding: 0 10px; text-align: center; font-size: 9px; }
        .sign-space { height: 54px; }
        .sign-name {
            font-weight: bold;
            color: #001529;
            border-bottom: 1px solid #0f172a;
            display: inline-block;
            padding: 0 12px 2px;
        }
        .sign-role { font-size: 8px; color: #475569; margin-top: 3px; }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · HIMADIRA Kabinet Resonansi · Surat Resmi Peminjaman Inventaris</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @php
        $statusLabel = match ($loan->status) {
            'approved' => 'Disetujui',
            'borrowed' => 'Sedang Dipinjam',
            'returned' => 'Dikembalikan',
            'rejected' => 'Ditolak',
            default => 'Menunggu Persetujuan',
        };
        $statusClass = match ($loan->status) {
            'approved', 'returned' => 'status-done',
            'rejected' => 'status-danger',
            default => '',
        };
    @endphp

    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <div class="doc-title-block">
        <p class="doc-title">Surat Bukti Peminjaman Inventaris HIMADIRA</p>
        <p class="doc-number">Nomor Peminjaman: <strong>{{ $loan->loan_code }}</strong> · Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    <p class="section-heading">I. Identitas Peminjam &amp; Status Permohonan</p>
    <table class="meta">
        <tr>
            <td class="k">Kode Peminjaman</td>
            <td class="v"><strong>{{ $loan->loan_code }}</strong></td>
            <td class="k">Status Permohonan</td>
            <td class="v"><span class="status-tag {{ $statusClass }}">{{ $statusLabel }}</span></td>
        </tr>
        <tr>
            <td class="k">Nama Peminjam</td>
            <td class="v">{{ $loan->borrower_name }}</td>
            <td class="k">Instansi / Ormawa</td>
            <td class="v">{{ $loan->organization ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">Email Peminjam</td>
            <td class="v">{{ $loan->email ?: '-' }}</td>
            <td class="k">Nomor WhatsApp</td>
            <td class="v">{{ $loan->phone ?: '-' }}</td>
        </tr>
    </table>

    <p class="section-heading">II. Rincian Barang &amp; Jadwal Peminjaman</p>
    <table class="meta">
        <tr>
            <td class="k">Nama Inventaris</td>
            <td class="v"><strong>{{ $loan->inventory?->name ?? '-' }}</strong></td>
            <td class="k">Kode Inventaris</td>
            <td class="v">{{ $loan->inventory?->code ?? '-' }}</td>
        </tr>
        <tr>
            <td class="k">Jumlah Dipinjam</td>
            <td class="v"><strong>{{ $loan->quantity }} unit</strong></td>
            <td class="k">Kondisi Pengembalian</td>
            <td class="v">{{ $loan->return_condition ?: 'Belum dikembalikan' }}</td>
        </tr>
        <tr>
            <td class="k">Tanggal Pinjam</td>
            <td class="v">{{ $loan->loan_date?->translatedFormat('d F Y') ?? '-' }}</td>
            <td class="k">Tenggat Kembali</td>
            <td class="v">{{ $loan->expected_return_date?->translatedFormat('d F Y') ?? '-' }}</td>
        </tr>
        @if ($loan->actual_return_date)
            <tr>
                <td class="k">Tanggal Kembali Aktual</td>
                <td class="v" colspan="3">{{ $loan->actual_return_date->translatedFormat('d F Y') }}</td>
            </tr>
        @endif
    </table>

    <p class="section-heading">III. Keperluan &amp; Ketentuan Peminjaman</p>
    <div class="content-block">
        <p class="content-body">{{ trim((string) ($loan->purpose ?: 'Keperluan kegiatan kemahasiswaan.')) }}</p>
    </div>

    <div class="response-block">
        <strong>Catatan &amp; Ketentuan:</strong>
        {{ trim((string) ($loan->notes ?: 'Peminjam wajib menjaga keutuhan barang inventaris HIMADIRA dan mengembalikannya sesuai tenggat waktu yang disepakati kepada Departemen Ekonomi Kreatif / Logistik HIMADIRA.')) }}
    </div>

    <table class="approval-table">
        <tr>
            <td class="qr-cell">
                <img src="{{ $qrDataUri }}" alt="QR Verifikasi">
                <p class="qr-caption">
                    <strong>Verifikasi Peminjaman</strong><br>
                    {{ $loan->loan_code }}<br>
                    Portal SIMDIRA HIMADIRA
                </p>
            </td>
            <td class="sign-cell">
                <p style="margin: 0;">&nbsp;</p>
                <p style="margin: 2px 0 0;">Peminjam,<br><strong>Penanggung Jawab Barang</strong></p>
                <div class="sign-space"></div>
                <p style="margin: 0;"><span class="sign-name">{{ $loan->borrower_name }}</span></p>
                <p class="sign-role">{{ $loan->organization ?: 'Peminjam Inventaris' }}</p>
            </td>
            <td class="sign-cell">
                <p style="margin: 0;">Bandung, {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 2px 0 0;">Menyetujui,<br><strong>Departemen Ekraf / Logistik</strong></p>
                <div class="sign-space"></div>
                <p style="margin: 0;"><span class="sign-name">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span></p>
                <p class="sign-role">HIMADIRA Kabinet Resonansi</p>
            </td>
        </tr>
    </table>

</body>
</html>
