<x-filament-panels::page>
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:4px;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <x-filament::button tag="a" href="{{ url('/admin/divisions') }}" size="sm" color="gray" icon="heroicon-o-squares-2x2">
                Edit Biro &amp; Departemen
            </x-filament::button>
            <x-filament::button tag="a" href="{{ url('/admin/users') }}" size="sm" color="gray" icon="heroicon-o-users">
                Edit Pengurus &amp; Foto (40)
            </x-filament::button>
            <x-filament::button tag="a" href="{{ url('/admin/cabinets') }}" size="sm" color="gray" icon="heroicon-o-building-library">
                Arsip Periode Kabinet
            </x-filament::button>
        </div>

        <x-filament::button tag="a" href="{{ url('/kabinet') }}" target="_blank" size="sm" color="primary" icon="heroicon-o-arrow-top-right-on-square">
            Pratinjau Halaman /kabinet
        </x-filament::button>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check-circle">
                Simpan Pengaturan &amp; Profil Kabinet
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
