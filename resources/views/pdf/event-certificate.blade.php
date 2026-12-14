<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Sertifikat {{ $registration->name }} · {{ $registration->certificate_code }}</title>
    <style>
        @page {
            size: 297mm 210mm;
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
        }
        html, body {
            width: 297mm;
            height: 210mm;
            overflow: hidden;
            font-family: DejaVu Sans, sans-serif;
            background-color: #F4F7FA;
            color: #0F172A;
        }

        /* ===== FIXED FULL-PAGE FRAME ARCHITECTURE (ZERO OVERFLOW, GUARANTEED 1 PAGE) ===== */
        .cert-paper {
            position: fixed;
            top: 8mm;
            left: 8mm;
            right: 8mm;
            bottom: 8mm;
            background-color: #FFFFFF;
            border: 3pt solid #001D36;
        }
        .accent-top-navy {
            position: fixed;
            top: 8mm;
            left: 8mm;
            right: 8mm;
            height: 3.2mm;
            background-color: #005DA3;
        }
        .accent-top-gold {
            position: fixed;
            top: 11.2mm;
            left: 8mm;
            right: 8mm;
            height: 1.1mm;
            background-color: #EAB308;
        }
        .accent-bottom-navy {
            position: fixed;
            bottom: 8mm;
            left: 8mm;
            right: 8mm;
            height: 2.6mm;
            background-color: #001D36;
        }
        .accent-bottom-gold {
            position: fixed;
            bottom: 10.6mm;
            left: 8mm;
            right: 8mm;
            height: 0.9mm;
            background-color: #EAB308;
        }

        .frame-gold {
            position: fixed;
            top: 15mm;
            left: 12mm;
            right: 12mm;
            bottom: 14mm;
            border: 1.2pt solid #D99B00;
        }
        .frame-hairline {
            position: fixed;
            top: 17mm;
            left: 14mm;
            right: 14mm;
            bottom: 16mm;
            border: 0.6pt solid #CBD5E1;
        }

        /* 4 Corner Institutional L-Brackets */
        .corner {
            position: fixed;
            width: 10mm;
            height: 10mm;
        }
        .corner-tl {
            top: 15mm;
            left: 12mm;
            border-top: 3pt solid #001D36;
            border-left: 3pt solid #001D36;
        }
        .corner-tr {
            top: 15mm;
            right: 12mm;
            border-top: 3pt solid #001D36;
            border-right: 3pt solid #001D36;
        }
        .corner-bl {
            bottom: 14mm;
            left: 12mm;
            border-bottom: 3pt solid #001D36;
            border-left: 3pt solid #001D36;
        }
        .corner-br {
            bottom: 14mm;
            right: 12mm;
            border-bottom: 3pt solid #001D36;
            border-right: 3pt solid #001D36;
        }

        /* Subtle Center Watermark */
        .watermark {
            position: fixed;
            top: 56mm;
            left: 103.5mm;
            width: 90mm;
            height: 90mm;
            opacity: 0.045;
            text-align: center;
        }
        .watermark img {
            width: 90mm;
            height: 90mm;
        }

        /* ===== SAFE PRINTABLE CANVAS (257mm x 170mm) ===== */
        .canvas {
            position: fixed;
            top: 20.5mm;
            left: 20mm;
            right: 20mm;
            bottom: 19.5mm;
        }

        /* Header Kop */
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-col {
            width: 64px;
            text-align: center;
        }
        .logo-col img {
            width: 54px;
            height: 54px;
        }
        .head-center {
            text-align: center;
            padding: 0 10px;
        }
        .inst-line {
            font-size: 8pt;
            letter-spacing: 1.8pt;
            text-transform: uppercase;
            color: #475569;
            font-weight: bold;
        }
        .org-line {
            font-size: 9.8pt;
            font-weight: bold;
            color: #001D36;
            margin-top: 3pt;
            letter-spacing: 0.25pt;
        }
        .cab-line {
            font-size: 8.5pt;
            font-weight: bold;
            color: #005DA3;
            margin-top: 2.5pt;
            letter-spacing: 1pt;
            text-transform: uppercase;
        }
        .header-divider {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8pt;
        }
        .header-divider td {
            height: 1.5pt;
            padding: 0;
        }
        .div-slate { background-color: #E2E8F0; width: 40%; }
        .div-gold { background-color: #EAB308; width: 20%; }

        /* Certificate Title */
        .title-section {
            text-align: center;
            margin-top: 12pt;
        }
        .cert-heading {
            font-size: 27pt;
            font-weight: bold;
            color: #001D36;
            letter-spacing: 6pt;
            text-transform: uppercase;
            line-height: 1.05;
        }
        .cert-sub {
            font-size: 8pt;
            font-weight: bold;
            color: #64748B;
            letter-spacing: 2.5pt;
            text-transform: uppercase;
            margin-top: 3pt;
        }
        .cert-no-wrap {
            margin-top: 6pt;
        }
        .cert-no-pill {
            display: inline-block;
            background-color: #EFF6FF;
            border: 0.8pt solid #BFDBFE;
            color: #005DA3;
            font-family: DejaVu Sans Mono, monospace;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 2.5pt 12pt;
            letter-spacing: 0.5pt;
        }

        /* Recipient Block */
        .recipient-section {
            text-align: center;
            margin-top: 12pt;
        }
        .given-label {
            font-size: 9.5pt;
            color: #475569;
        }
        .recipient-name {
            font-weight: bold;
            color: #005DA3;
            margin-top: 6pt;
            padding: 0 28pt 4pt;
            display: inline-block;
            border-bottom: 1.8pt solid #D99B00;
            line-height: 1.15;
        }
        .recipient-meta {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 8.5pt;
            color: #64748B;
            margin-top: 5pt;
        }
        .role-line {
            font-size: 9.5pt;
            color: #334155;
            margin-top: 9pt;
        }
        .role-badge {
            display: inline-block;
            background-color: #001D36;
            color: #FACC15;
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
            padding: 1.5pt 8pt;
            text-transform: uppercase;
        }
        .event-name {
            font-weight: bold;
            color: #001D36;
            margin: 6pt auto 5pt;
            width: 88%;
            line-height: 1.25;
        }
        .event-desc {
            font-size: 9pt;
            color: #475569;
            line-height: 1.5;
            width: 82%;
            margin: 0 auto;
        }

        /* Bottom Signature & Verification Bar (Fixed to Page Box — Always Perfectly Anchored) */
        .footer-wrap {
            position: fixed;
            left: 22mm;
            right: 22mm;
            bottom: 20.5mm;
        }
        .footer-bar {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-bar td {
            vertical-align: bottom;
            text-align: center;
        }
        .sign-col {
            width: 37%;
            font-size: 8.8pt;
            color: #1E293B;
        }
        .sign-place {
            color: #475569;
            font-size: 8.3pt;
        }
        .sign-role {
            font-weight: bold;
            color: #001D36;
            margin-top: 2pt;
            font-size: 9pt;
        }
        .sign-space {
            height: 34pt;
        }
        .sign-name {
            width: 170pt;
            margin: 0 auto;
            border-bottom: 1pt solid #0F172A;
            padding: 0 8pt 2pt;
            font-weight: bold;
            font-size: 9pt;
            color: #001D36;
        }
        .sign-org {
            font-size: 7.6pt;
            color: #64748B;
            margin-top: 3pt;
        }
        .qr-col {
            width: 26%;
        }
        .qr-frame {
            display: inline-block;
            border: 1pt solid #CBD5E1;
            background-color: #FFFFFF;
            padding: 4pt;
        }
        .qr-frame img {
            width: 60pt;
            height: 60pt;
            display: block;
        }
        .qr-caption {
            font-size: 6.8pt;
            color: #64748B;
            margin-top: 3pt;
            line-height: 1.35;
        }
        .qr-code-text {
            font-family: DejaVu Sans Mono, monospace;
            font-weight: bold;
            color: #005DA3;
            font-size: 7.2pt;
        }
    </style>
</head>
<body>
    @php
        $orgMap = \App\Models\OrganizationSetting::allMap();
        $activeCab = $cabinet ?? \App\Models\Cabinet::active();
        $cabShort = strtoupper($activeCab?->short_name ?: ($orgMap['cabinet_name'] ?? 'KABINET RESONANSI'));
        $period = $activeCab?->start_date?->format('Y') ?? ($orgMap['cabinet_period'] ?? '2026');
        $ketuaName = trim((string) ($orgMap['ketua_name'] ?? ''));

        $recipientName = trim((string) ($registration->name ?: 'Peserta Kegiatan'));
        $nameLen = mb_strlen($recipientName);
        $nameFontPt = $nameLen > 34 ? '16pt' : ($nameLen > 24 ? '19pt' : '22pt');

        $eventTitle = trim((string) ($registration->event?->title ?? 'Program Kerja HIMADIRA'));
        $eventLen = mb_strlen($eventTitle);
        $eventFontPt = $eventLen > 68 ? '11pt' : ($eventLen > 48 ? '12.5pt' : '14pt');

        $divisionName = $registration->event?->division?->name ?? 'HIMADIRA Telkom University';
        $eventDate = $registration->event?->start_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
        $eventLocation = $registration->event?->location ?: 'Fakultas Ilmu Terapan (FIT), Telkom University';
        $issuedDate = ($registration->attended_at ?? now())->translatedFormat('d F Y');
    @endphp

    {{-- Fixed Full-Page Decorative Borders & Accents --}}
    <div class="cert-paper"></div>
    <div class="accent-top-navy"></div>
    <div class="accent-top-gold"></div>
    <div class="accent-bottom-navy"></div>
    <div class="accent-bottom-gold"></div>
    <div class="frame-gold"></div>
    <div class="frame-hairline"></div>
    <div class="corner corner-tl"></div>
    <div class="corner corner-tr"></div>
    <div class="corner corner-bl"></div>
    <div class="corner corner-br"></div>

    @if (! empty($logos['himadira']))
        <div class="watermark">
            <img src="{{ $logos['himadira'] }}" alt="">
        </div>
    @endif

    {{-- Safe Printable Content Canvas --}}
    <div class="canvas">
        <table class="header-table">
            <tr>
                <td class="logo-col">
                    @if (! empty($logos['himadira']))
                        <img src="{{ $logos['himadira'] }}" alt="Logo HIMADIRA">
                    @endif
                </td>
                <td class="head-center">
                    <div class="inst-line">{{ $orgMap['institution_name'] ?? 'Universitas Telkom · Fakultas Ilmu Terapan' }}</div>
                    <div class="org-line">{{ strtoupper($orgMap['org_full_name'] ?? 'HIMPUNAN MAHASISWA D3 REKAYASA PERANGKAT LUNAK APLIKASI (HIMADIRA)') }}</div>
                    <div class="cab-line">{{ $cabShort }} · PERIODE {{ $period }}</div>
                </td>
                <td class="logo-col">
                    @if (! empty($logos['resonansi']))
                        <img src="{{ $logos['resonansi'] }}" alt="Logo Kabinet">
                    @endif
                </td>
            </tr>
        </table>

        <table class="header-divider">
            <tr>
                <td class="div-slate"></td>
                <td class="div-gold"></td>
                <td class="div-slate"></td>
            </tr>
        </table>

        <div class="title-section">
            <div class="cert-heading">SERTIFIKAT</div>
            <div class="cert-sub">Certificate of Appreciation</div>
            <div class="cert-no-wrap">
                <span class="cert-no-pill">NOMOR: {{ $registration->certificate_code }}</span>
            </div>
        </div>

        <div class="recipient-section">
            <div class="given-label">Diberikan dengan penuh apresiasi kepada:</div>
            <div>
                <span class="recipient-name" style="font-size: {{ $nameFontPt }};">{{ $recipientName }}</span>
            </div>
            <div class="recipient-meta">
                NIM: {{ $registration->nim ?: '-' }} &nbsp;&middot;&nbsp; Kode Registrasi: {{ $registration->registration_code }}
            </div>

            <div class="role-line">
                Atas partisipasi aktif sebagai &nbsp;<span class="role-badge">PESERTA</span>&nbsp; dalam kegiatan:
            </div>

            <div class="event-name" style="font-size: {{ $eventFontPt }};">{{ $eventTitle }}</div>

            <div class="event-desc">
                yang diselenggarakan oleh <strong>{{ $divisionName }}</strong> pada tanggal
                <strong>{{ $eventDate }}</strong> bertempat di {{ $eventLocation }}.
            </div>
        </div>
    </div>

    <div class="footer-wrap">
        <table class="footer-bar">
            <tr>
                <td class="sign-col">
                    <div class="sign-place">Mengetahui,</div>
                    <div class="sign-role">Ketua Himpunan HIMADIRA</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">{!! $ketuaName !== '' ? e($ketuaName) : '&nbsp;' !!}</div>
                    <div class="sign-org">{{ $cabShort }} &middot; Periode {{ $period }}</div>
                </td>
                <td class="qr-col">
                    <div class="qr-frame">
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi Sertifikat">
                    </div>
                    <div class="qr-caption">
                        Pindai QR untuk verifikasi keaslian<br>
                        <span class="qr-code-text">{{ $registration->certificate_code }}</span>
                    </div>
                </td>
                <td class="sign-col">
                    <div class="sign-place">Bandung, {{ $issuedDate }}</div>
                    <div class="sign-role">Ketua Pelaksana Kegiatan</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">&nbsp;</div>
                    <div class="sign-org">{{ $divisionName }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
