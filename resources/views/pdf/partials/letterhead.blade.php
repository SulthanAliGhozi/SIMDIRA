@php
    $mode = $mode ?? 'portrait';
    $orgSettings = \App\Models\OrganizationSetting::allMap();
    $instName = $orgSettings['institution_name'] ?? 'Universitas Telkom · Fakultas Ilmu Terapan';
    $orgShort = strtoupper($orgSettings['org_name'] ?? 'HIMADIRA');
    $orgFull = strtoupper($orgSettings['org_full_name'] ?? 'HIMPUNAN MAHASISWA D3 REKAYASA PERANGKAT LUNAK APLIKASI');
    $activeCab = $cabinet ?? \App\Models\Cabinet::active();
    $cabName = strtoupper($activeCab?->short_name ?: ($orgSettings['cabinet_name'] ?? 'Kabinet Resonansi'));
    $periodYear = $activeCab?->start_date?->format('Y') ?? ($orgSettings['cabinet_period'] ?? '2026');
    $orgAddress = $orgSettings['address'] ?? 'Gedung Fakultas Ilmu Terapan, Jl. Telekomunikasi No. 1, Bandung';
    $orgEmail = $orgSettings['email'] ?? 'himadiraofficial@gmail.com';
@endphp

<table class="letterhead">
    <tr>
        <td class="lh-logo">
            @if (! empty($logos['himadira']))
                <img src="{{ $logos['himadira'] }}" alt="Logo {{ $orgShort }}">
            @endif
        </td>
        <td class="lh-center">
            <p class="lh-inst">{{ $instName }}</p>
            <p class="lh-org">{{ $orgFull }}{{ ($mode === 'landscape' && ! str_contains($orgFull, $orgShort)) ? ' (' . $orgShort . ')' : '' }}</p>
            <p class="lh-cab">{{ $mode === 'landscape' ? $cabName : ($orgShort . ' · ' . $cabName) }} · PERIODE {{ $periodYear }}</p>
            <p class="lh-addr">{{ $orgAddress }} · Email: {{ $orgEmail }}</p>
        </td>
        <td class="lh-logo">
            @if (! empty($logos['resonansi']))
                <img src="{{ $logos['resonansi'] }}" alt="Logo {{ $cabName }}">
            @endif
        </td>
    </tr>
</table>
<div class="rule-thick"></div>
<div class="rule-thin"></div>
