<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Tiket Resmi {{ $registration->registration_code }}</title>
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
        .status-wait { border-color: #b45309; color: #92400e; }

        .response-block {
            border-left: 3px solid #001529;
            background-color: #f8fafc;
            padding: 9px 12px;
            margin: 10px 0 14px;
            font-size: 9px;
            color: #334155;
        }

        .approval-table { width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; }
        .approval-table td { vertical-align: top; }
        .qr-cell { width: 36%; border: 1px solid #e2e8f0; padding: 12px; text-align: center; }
        .qr-cell img { width: 112px; height: 112px; }
        .qr-caption { font-size: 8px; color: #475569; margin: 6px 0 0; line-height: 1.4; }
        .sign-cell { width: 64%; padding-left: 36px; text-align: center; }
        .sign-space { height: 60px; }
        .sign-name {
            font-weight: bold;
            color: #001529;
            border-bottom: 1px solid #0f172a;
            display: inline-block;
            padding: 0 16px 2px;
        }
        .sign-role { font-size: 8.5px; color: #475569; margin-top: 3px; }
    </style>
</head>
<body>
    <div class="pdf-footer"><table><tr><td>SIMDIRA · HIMADIRA Kabinet Resonansi · E-Tiket Resmi Peserta Kegiatan</td><td style="text-align:right;"><span class="page-num"></span></td></tr></table></div>
    @php
        $payLabel = match ($registration->payment_status) {
            'paid' => 'Lunas · Tiket Aktif',
            'free' => 'Gratis · Tiket Aktif',
            'pending' => 'Menunggu Pembayaran',
            default => strtoupper((string) $registration->payment_status),
        };
        $payClass = in_array($registration->payment_status, ['paid', 'free'], true) ? 'status-done' : 'status-wait';
    @endphp

    @include('pdf.partials.letterhead', ['cabinet' => $cabinet, 'logos' => $logos, 'mode' => 'portrait'])

    <div class="doc-title-block">
        <p class="doc-title">E-Tiket Resmi Peserta Kegiatan HIMADIRA</p>
        <p class="doc-number">Kode Registrasi: <strong>{{ $registration->registration_code }}</strong> · Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    <p class="section-heading">I. Informasi Kegiatan</p>
    <table class="meta">
        <tr>
            <td class="k">Nama Kegiatan</td>
            <td class="v" colspan="3"><strong>{{ $registration->event?->title ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="k">Penyelenggara</td>
            <td class="v">{{ $registration->event?->division?->name ?? 'HIMADIRA Kabinet Resonansi' }}</td>
            <td class="k">Lokasi</td>
            <td class="v">{{ $registration->event?->location ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">Waktu Mulai</td>
            <td class="v">{{ $registration->event?->start_at?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</td>
            <td class="k">Waktu Selesai</td>
            <td class="v">{{ $registration->event?->end_at?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</td>
        </tr>
    </table>

    <p class="section-heading">II. Data Peserta &amp; Status Pembayaran</p>
    <table class="meta">
        <tr>
            <td class="k">Nama Peserta</td>
            <td class="v"><strong>{{ $registration->name }}</strong></td>
            <td class="k">NIM</td>
            <td class="v">{{ $registration->nim ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">Email</td>
            <td class="v">{{ $registration->email ?: '-' }}</td>
            <td class="k">Nomor WhatsApp</td>
            <td class="v">{{ $registration->phone ?: '-' }}</td>
        </tr>
        <tr>
            <td class="k">Biaya HTM</td>
            <td class="v"><strong>{{ $registration->amount_paid > 0 ? 'Rp ' . number_format($registration->amount_paid, 0, ',', '.') : 'Gratis' }}</strong></td>
            <td class="k">Status Tiket</td>
            <td class="v"><span class="status-tag {{ $payClass }}">{{ $payLabel }}</span></td>
        </tr>
        @if ($registration->midtrans_order_id)
            <tr>
                <td class="k">Order ID Midtrans</td>
                <td class="v" colspan="3">{{ $registration->midtrans_order_id }}</td>
            </tr>
        @endif
    </table>

    <div class="response-block">
        <strong>Ketentuan Check-In:</strong>
        Harap membawa E-Tiket ini (cetak maupun digital di ponsel) untuk dipindai QR Code-nya oleh panitia registrasi di lokasi acara minimal 15 menit sebelum kegiatan dimulai.
    </div>

    <table class="approval-table">
        <tr>
            <td class="qr-cell">
                <img src="{{ $qrDataUri }}" alt="QR Check-In">
                <p class="qr-caption">
                    <strong>QR Code Check-In Peserta</strong><br>
                    {{ $registration->registration_code }}<br>
                    Portal SIMDIRA HIMADIRA
                </p>
            </td>
            <td class="sign-cell">
                <p style="margin: 0;">Bandung, {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 2px 0 0;">Diterbitkan Secara Elektronik,<br><strong>Panitia Pelaksana Kegiatan HIMADIRA</strong></p>
                <div class="sign-space"></div>
                <p style="margin: 0;">
                    <span class="sign-name">{{ $registration->event?->division?->name ?? 'HIMADIRA Kabinet Resonansi' }}</span>
                </p>
                <p class="sign-role">HIMADIRA · Fakultas Ilmu Terapan · Telkom University</p>
            </td>
        </tr>
    </table>

</body>
</html>
