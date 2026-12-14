@php
    $activeCab = \App\Models\Cabinet::active();
    $appName = \App\Models\OrganizationSetting::getValue('app_name', 'SIMDIRA');
    $cabinetName = $activeCab?->short_name ?: \App\Models\OrganizationSetting::getValue('cabinet_name', 'Kabinet Resonansi');
    $logoHimadira = \App\Models\OrganizationSetting::mediaUrl('logo_himadira', 'himadira/logos/logo-himadira.png');
    $cabLogoPath = $activeCab?->logo_path ?: \App\Models\OrganizationSetting::getValue('logo_cabinet', 'himadira/logos/logo-resonansi.png');
    $logoCabinet = (str_starts_with((string) $cabLogoPath, 'http') || str_starts_with((string) $cabLogoPath, '/'))
        ? $cabLogoPath
        : '/storage/' . ltrim((string) $cabLogoPath, '/');
@endphp

<style>
    .sd-brand-title {
        display: block !important;
        font-size: 1.04rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #005DA3;
        white-space: nowrap;
    }
    .dark .sd-brand-title {
        color: #FFFFFF;
    }
    .sd-brand-sub {
        display: block !important;
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #475569;
        margin-top: 2px;
        white-space: nowrap;
    }
    .dark .sd-brand-sub {
        color: #FACC15;
    }
</style>

<div x-data style="display:flex;align-items:center;gap:0.625rem;line-height:1;">
    <div style="display:flex;align-items:center;gap:0.375rem;flex-shrink:0;">
        <img
            src="{{ $logoHimadira }}"
            alt="Logo {{ \App\Models\OrganizationSetting::getValue('org_name', 'HIMADIRA') }}"
            width="32"
            height="32"
            style="height:2rem;width:2rem;object-fit:contain;border-radius:0.375rem;flex-shrink:0;"
        >
        <img
            x-show="$store.sidebar.isOpen"
            x-transition.opacity.duration.150ms
            src="{{ $logoCabinet }}"
            alt="Logo {{ $cabinetName }}"
            width="32"
            height="32"
            style="height:2rem;width:2rem;object-fit:contain;border-radius:0.375rem;flex-shrink:0;"
        >
    </div>
    <div x-show="$store.sidebar.isOpen"
         x-transition.opacity.duration.150ms
         style="line-height:1.15;text-align:left;min-width:0;">
        <span class="sd-brand-title">{{ $appName }}</span>
        <span class="sd-brand-sub">{{ $cabinetName }}</span>
    </div>
</div>
