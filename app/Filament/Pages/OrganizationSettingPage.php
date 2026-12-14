<?php

namespace App\Filament\Pages;

use App\Models\Cabinet;
use App\Models\OrganizationSetting;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class OrganizationSettingPage extends Page
{
    use HasPageShield;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | UnitEnum | null $navigationGroup = 'Konten & Keamanan';

    protected static ?string $navigationLabel = 'Pengaturan Himpunan';

    protected static ?string $title = 'Pengaturan Himpunan & Identitas Kabinet';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.organization-setting-page';

    public ?array $data = [];

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/organization-setting-page') => 'Pengaturan Himpunan',
        ];
    }

    public function mount(): void
    {
        $activeCabinet = Cabinet::active();

        $this->form->fill([
            // Tab 1: Identitas & Profil Lengkap Kabinet (/kabinet)
            'app_name' => OrganizationSetting::getValue('app_name', 'SIMDIRA'),
            'org_name' => OrganizationSetting::getValue('org_name', 'HIMADIRA'),
            'org_full_name' => OrganizationSetting::getValue('org_full_name', 'Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi'),
            'institution_name' => OrganizationSetting::getValue('institution_name', 'Universitas Telkom · Fakultas Ilmu Terapan'),
            'cabinet_name' => $activeCabinet?->name ?: OrganizationSetting::getValue('cabinet_name', 'HIMADIRA · Kabinet Resonansi'),
            'cabinet_period' => OrganizationSetting::getValue('cabinet_period', $activeCabinet?->start_date?->format('Y') ?? '2026'),
            'cabinet_start_date' => $activeCabinet?->start_date?->toDateString() ?? now()->startOfYear()->toDateString(),
            'cabinet_end_date' => $activeCabinet?->end_date?->toDateString() ?? now()->endOfYear()->toDateString(),
            'cabinet_vision' => $activeCabinet?->vision ?? '',
            'cabinet_mission' => $activeCabinet?->mission ?? '',
            'cabinet_philosophy' => $activeCabinet?->philosophy ?? '',
            'tagline' => OrganizationSetting::getValue('tagline'),
            'about' => OrganizationSetting::getValue('about'),
            'footer_copyright' => OrganizationSetting::getValue('footer_copyright', 'HIMADIRA Telkom University · Kabinet Resonansi'),

            // Tab 2: Logo & Aset Visual
            'logo_himadira' => OrganizationSetting::getValue('logo_himadira', 'himadira/logos/logo-himadira.png'),
            'logo_cabinet' => $activeCabinet?->logo_path ?: OrganizationSetting::getValue('logo_cabinet', 'himadira/logos/logo-resonansi.png'),
            'logo_university' => OrganizationSetting::getValue('logo_university', 'himadira/logos/logo-telu.png'),
            'logo_program' => OrganizationSetting::getValue('logo_program', 'himadira/logos/logo-rpla.png'),
            'cabinet_structure_image' => OrganizationSetting::getValue('cabinet_structure_image', 'himadira/slides/slide-07.png'),
            'primary_color' => OrganizationSetting::getValue('primary_color', '#005DA3'),
            'accent_color' => OrganizationSetting::getValue('accent_color', '#FACC15'),

            // Tab 3: Kontak & Media Sosial
            'address' => OrganizationSetting::getValue('address', 'Gedung Fakultas Ilmu Terapan, Jl. Telekomunikasi No. 1, Bandung'),
            'email' => OrganizationSetting::getValue('email', 'himadiraofficial@gmail.com'),
            'whatsapp' => OrganizationSetting::getValue('whatsapp', '6281234567890'),
            'instagram' => OrganizationSetting::getValue('instagram', '@himadiraofficial'),
            'youtube' => OrganizationSetting::getValue('youtube', 'HIMADIRA Telkom University'),
            'tiktok' => OrganizationSetting::getValue('tiktok', '@himadiratelu'),
            'linkedin' => OrganizationSetting::getValue('linkedin'),
            'website' => OrganizationSetting::getValue('website'),

            // Tab 4: Keuangan & Kop Surat PDF
            'default_monthly_due' => OrganizationSetting::getValue('default_monthly_due', '10000'),
            'bank_name' => OrganizationSetting::getValue('bank_name', 'Bank Mandiri · QRIS HIMADIRA'),
            'bank_account_number' => OrganizationSetting::getValue('bank_account_number', '1300024002026'),
            'bank_account_holder' => OrganizationSetting::getValue('bank_account_holder', 'HIMADIRA Telkom University'),
            'ketua_name' => OrganizationSetting::getValue('ketua_name', ''),
            'bendahara_name' => OrganizationSetting::getValue('bendahara_name', ''),
            'internal_head_name' => OrganizationSetting::getValue('internal_head_name', ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Pengaturan Himpunan')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Identitas & Kabinet')
                            ->icon('heroicon-o-building-library')
                            ->schema([
                                Section::make('Identitas Sistem & Himpunan')
                                    ->description('Ubah identitas utama saat pergantian periode kabinet. Perubahan langsung tercermin di Sidebar Admin, Portal Mahasiswa, dan Kop Surat PDF.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('app_name')
                                            ->label('Nama Sistem / Portal')
                                            ->placeholder('SIMDIRA')
                                            ->required()
                                            ->maxLength(40),
                                        TextInput::make('org_name')
                                            ->label('Nama Singkat Himpunan')
                                            ->placeholder('HIMADIRA')
                                            ->required()
                                            ->maxLength(60),
                                        TextInput::make('org_full_name')
                                            ->label('Nama Lengkap Himpunan')
                                            ->required()
                                            ->maxLength(200)
                                            ->columnSpanFull(),
                                        TextInput::make('institution_name')
                                            ->label('Institusi / Fakultas')
                                            ->placeholder('Universitas Telkom · Fakultas Ilmu Terapan')
                                            ->maxLength(160)
                                            ->columnSpanFull(),
                                        TextInput::make('cabinet_name')
                                            ->label('Nama Kabinet Aktif')
                                            ->placeholder('HIMADIRA · Kabinet Resonansi')
                                            ->required()
                                            ->maxLength(150)
                                            ->helperText('Otomatis memperbarui Periode Kabinet aktif, Sidebar Admin, Halaman /kabinet, dan Kop Surat PDF.'),
                                        TextInput::make('cabinet_period')
                                            ->label('Periode Kepengurusan')
                                            ->placeholder('2026 atau 2026/2027')
                                            ->required()
                                            ->maxLength(40),
                                        DatePicker::make('cabinet_start_date')
                                            ->label('Tanggal Mulai Periode Kabinet')
                                            ->required(),
                                        DatePicker::make('cabinet_end_date')
                                            ->label('Tanggal Selesai Periode Kabinet')
                                            ->required()
                                            ->after('cabinet_start_date'),
                                        TextInput::make('tagline')
                                            ->label('Tagline / Slogan Kabinet')
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        Textarea::make('about')
                                            ->label('Tentang Himpunan & Kabinet')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        TextInput::make('footer_copyright')
                                            ->label('Teks Hak Cipta Footer Portal')
                                            ->placeholder('HIMADIRA Telkom University · Kabinet Resonansi')
                                            ->maxLength(160)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Visi, Misi & Filosofi Kabinet (Tampil di Halaman /kabinet & Beranda)')
                                    ->description('Edit langsung seluruh teks Visi, Misi, dan Filosofi Logo kabinet aktif dari sini tanpa perlu pindah menu.')
                                    ->schema([
                                        Textarea::make('cabinet_vision')
                                            ->label('Visi Kabinet')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        Textarea::make('cabinet_mission')
                                            ->label('Misi Kabinet')
                                            ->rows(5)
                                            ->columnSpanFull(),
                                        Textarea::make('cabinet_philosophy')
                                            ->label('Filosofi Logo & Kabinet')
                                            ->rows(6)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Logo & Aset Visual')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Logo Resmi (Editable Saat Ganti Kabinet)')
                                    ->description('Unggah logo beresolusi tinggi (PNG transparan disarankan). Logo kabinet akan otomatis terganti di Sidebar Filament, Footer Portal, Halaman Kabinet, dan Kop Surat PDF.')
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('logo_himadira')
                                            ->label('Logo Himpunan (HIMADIRA)')
                                            ->image()
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['1:1', '4:3', null])
                                            ->disk('public')
                                            ->directory('himadira/logos')
                                            ->openable()
                                            ->downloadable()
                                            ->helperText('Dipakai di Navbar Portal, Favicon, Sidebar Admin, dan Kop Surat PDF kiri.'),
                                        FileUpload::make('logo_cabinet')
                                            ->label('Logo Kabinet Aktif')
                                            ->image()
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['1:1', '4:3', null])
                                            ->disk('public')
                                            ->directory('himadira/logos')
                                            ->openable()
                                            ->downloadable()
                                            ->helperText('Ganti file ini setiap kali berganti kabinet. Dipakai di Sidebar, Footer, Profil Kabinet, dan Kop Surat PDF kanan.'),
                                        FileUpload::make('logo_university')
                                            ->label('Logo Universitas (Telkom University)')
                                            ->image()
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['1:1', '4:3', null])
                                            ->disk('public')
                                            ->directory('himadira/logos')
                                            ->openable()
                                            ->downloadable(),
                                        FileUpload::make('logo_program')
                                            ->label('Logo Program Studi (D3 RPLA)')
                                            ->image()
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['1:1', '4:3', null])
                                            ->disk('public')
                                            ->directory('himadira/logos')
                                            ->openable()
                                            ->downloadable(),
                                        FileUpload::make('cabinet_structure_image')
                                            ->label('Bagan Struktur Organisasi Kabinet')
                                            ->image()
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['16:9', '4:3', '3:2', null])
                                            ->disk('public')
                                            ->directory('himadira/slides')
                                            ->openable()
                                            ->downloadable()
                                            ->helperText('Ditampilkan pada halaman publik /kabinet.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Palet Warna Identitas')
                                    ->columns(2)
                                    ->schema([
                                        ColorPicker::make('primary_color')
                                            ->label('Warna Utama (Primary)')
                                            ->default('#005DA3')
                                            ->helperText('Default HIMADIRA: #005DA3'),
                                        ColorPicker::make('accent_color')
                                            ->label('Warna Aksen Kabinet')
                                            ->default('#FACC15')
                                            ->helperText('Default Resonansi: #FACC15'),
                                    ]),
                            ]),

                        Tab::make('Kontak & Media Sosial')
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                Section::make('Alamat & Kanal Komunikasi Resmi')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('address')
                                            ->label('Alamat Sekretariat')
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        TextInput::make('email')
                                            ->label('Email Resmi')
                                            ->email()
                                            ->maxLength(120),
                                        TextInput::make('whatsapp')
                                            ->label('Nomor WhatsApp Resmi (628xxx)')
                                            ->maxLength(25),
                                        TextInput::make('instagram')
                                            ->label('Instagram')
                                            ->placeholder('@himadiraofficial')
                                            ->maxLength(100),
                                        TextInput::make('youtube')
                                            ->label('YouTube')
                                            ->placeholder('HIMADIRA Telkom University')
                                            ->maxLength(120),
                                        TextInput::make('tiktok')
                                            ->label('TikTok')
                                            ->placeholder('@himadiratelu')
                                            ->maxLength(100),
                                        TextInput::make('linkedin')
                                            ->label('LinkedIn (Opsional)')
                                            ->placeholder('HIMADIRA Telkom University')
                                            ->maxLength(120),
                                        TextInput::make('website')
                                            ->label('Website / Linktree (Opsional)')
                                            ->placeholder('https://linktr.ee/himadira')
                                            ->maxLength(200)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Keuangan & Kop Surat PDF')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Rekening & Iuran Kas Pengurus')
                                    ->description('Informasi rekening ini tampil di halaman pembayaran iuran kas manual untuk pengurus.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('default_monthly_due')
                                            ->label('Nominal Default Iuran Kas (Rp)')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->default(10000),
                                        TextInput::make('bank_name')
                                            ->label('Nama Bank / E-Wallet')
                                            ->placeholder('Bank Mandiri · QRIS HIMADIRA'),
                                        TextInput::make('bank_account_number')
                                            ->label('Nomor Rekening')
                                            ->placeholder('1300024002026'),
                                        TextInput::make('bank_account_holder')
                                            ->label('Atas Nama Rekening')
                                            ->placeholder('HIMADIRA Telkom University'),
                                    ]),

                                Section::make('Pejabat Penanda Tangan Dokumen PDF')
                                    ->description('Opsional. Jika diisi, nama pejabat akan tercetak otomatis di blok tanda tangan seluruh laporan & surat PDF resmi HIMADIRA.')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('ketua_name')
                                            ->label('Nama Ketua Himpunan')
                                            ->placeholder('Kosongkan untuk garis tanda tangan'),
                                        TextInput::make('bendahara_name')
                                            ->label('Nama Kepala Biro Adkeu / Bendahara')
                                            ->placeholder('Kosongkan untuk garis tanda tangan'),
                                        TextInput::make('internal_head_name')
                                            ->label('Nama Ketua Dept. Internal')
                                            ->placeholder('Kosongkan untuk garis tanda tangan'),
                                    ]),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $normalize = static function (mixed $value): ?string {
            if (is_array($value)) {
                $value = array_values($value)[0] ?? null;
            }

            return $value !== null ? trim((string) $value) : null;
        };

        $cabinetKeys = [
            'cabinet_start_date',
            'cabinet_end_date',
            'cabinet_vision',
            'cabinet_mission',
            'cabinet_philosophy',
        ];

        foreach ($state as $key => $value) {
            if (in_array($key, $cabinetKeys, true)) {
                continue;
            }
            OrganizationSetting::setValue($key, $normalize($value));
        }

        // Sinkronkan langsung ke record Periode Kabinet aktif agar /kabinet, Beranda, Sidebar, & PDF langsung berubah
        $activeCabinet = Cabinet::active();
        if ($activeCabinet) {
            $activeCabinet->update([
                'name' => $normalize($state['cabinet_name'] ?? null) ?: $activeCabinet->name,
                'start_date' => $normalize($state['cabinet_start_date'] ?? null) ?: $activeCabinet->start_date,
                'end_date' => $normalize($state['cabinet_end_date'] ?? null) ?: $activeCabinet->end_date,
                'vision' => $normalize($state['cabinet_vision'] ?? null),
                'mission' => $normalize($state['cabinet_mission'] ?? null),
                'philosophy' => $normalize($state['cabinet_philosophy'] ?? null),
                'logo_path' => $normalize($state['logo_cabinet'] ?? null) ?: $activeCabinet->logo_path,
            ]);
        }

        Cache::forget('org_settings_all_map');

        Notification::make()
            ->title('Pengaturan Himpunan & Profil Kabinet berhasil disimpan')
            ->body('Nama kabinet, visi, misi, filosofi, logo, bagan struktur, kontak, dan kop surat PDF sudah diperbarui sekaligus.')
            ->success()
            ->send();
    }
}
