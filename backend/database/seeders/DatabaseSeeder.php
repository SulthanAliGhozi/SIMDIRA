<?php

namespace Database\Seeders;

use App\Models\Archive;
use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\Division;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Gallery;
use App\Models\HeroSlide;
use App\Models\Inventory;
use App\Models\InventoryLoan;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\OprecApplication;
use App\Models\OprecBatch;
use App\Models\OrganizationSetting;
use App\Models\Post;
use App\Models\ScheduleTag;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles (Sesuai struktur Kabinet Resonansi HIMADIRA)
        $roleNames = [
            'super_admin',
            'pimpinan',
            'kepala_biro',
            'biro_adkeu',
            'biro_mo',
            'biro_minfo',
            'ketua_departemen',
            'wakil_departemen',
            'pengurus',
            'mahasiswa',
        ];

        foreach ($roleNames as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->call(RolePermissionSeeder::class);

        // 2. Kabinet Aktif · HIMADIRA Kabinet Resonansi
        $cabinet = Cabinet::create([
            'name' => 'HIMADIRA · Kabinet Resonansi',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
            'vision' => 'Mewujudkan HIMADIRA sebagai himpunan yang unggul dalam pengembangan akademik, menjadi penggerak solidaritas seluruh keluarga mahasiswa D3 RPLA, serta berkelanjutan melalui tata kelola organisasi yang optimal, adaptif, dan progresif.',
            'mission' => "1. Menjadi wadah pemersatu dan kolaboratif bagi seluruh keluarga mahasiswa D3 RPLA guna membangun solidaritas, kepedulian, dan kebersamaan.\n2. Mendorong peningkatan kualitas akademik mahasiswa RPLA melalui program pengembangan potensi, pendampingan belajar, dan kegiatan ilmiah yang inklusif.\n3. Menginisiasi kegiatan yang melibatkan seluruh mahasiswa RPLA tanpa batasan keanggotaan himpunan.\n4. Mengoptimalkan kinerja departemen HIMADIRA agar berjalan efektif, sinergis, dan berdampak nyata.\n5. Mewujudkan sistem organisasi yang tertata, transparan, dan berkelanjutan sebagai fondasi kepengurusan jangka panjang.",
            'philosophy' => "Titik Kuning: dirancang sebagai stimulus awal resonansi yang mewakili aspirasi mahasiswa, di mana posisinya di atas menjadi cahaya penunjuk arah dengan energi optimisme.\n\nLima Simbol Pengikat: terdiri dari bentuk lengkung dinamis yang saling mengunci untuk mencerminkan kolaborasi adaptif antar elemen organisasi yang saling menguatkan tanpa mendominasi.\n\nGaris Gelombang: memvisualisasikan getaran resonansi dari dampak nyata organisasi yang terukur, konsisten, dan memancar luas kebermanfaatannya ke luar.\n\nKabinet Resonansi mengadopsi konsep resonansi sebagai simbol organisasi HIMADIRA yang peka terhadap aspirasi, selaras dalam gerak, dan mampu menghasilkan dampak nyata bagi seluruh keluarga mahasiswa D3 RPLA Telkom University.",
            'logo_path' => 'himadira/logos/logo-resonansi.png',
        ]);

        // 3. Struktur Resmi: Pimpinan + 3 Biro (di bawah Sekjen) + 5 Departemen
        $pimpinan = Division::create([
            'name' => 'Pimpinan HIMADIRA',
            'slug' => 'pimpinan',
            'code' => 'PIMPINAN',
            'unit_type' => 'pimpinan',
            'sort_order' => 1,
            'banner_photo' => 'himadira/teams/pimpinan.jpg',
            'description' => 'Pimpinan inti Kabinet Resonansi yang terdiri dari Ketua Himpunan, Wakil Ketua Himpunan, dan Sekretaris Jenderal sebagai pengarah strategis organisasi.',
            'work_programs' => [
                'Pengarahan Strategis Kabinet Resonansi',
                'Koordinasi Pimpinan, Biro, & Departemen',
                'Evaluasi Kinerja & Tata Kelola Berkelanjutan',
            ],
        ]);

        $adkeu = Division::create([
            'name' => 'Biro Administrasi dan Keuangan',
            'slug' => 'biro-administrasi-dan-keuangan',
            'code' => 'ADKEU',
            'unit_type' => 'biro',
            'sort_order' => 2,
            'banner_photo' => 'himadira/teams/adkeu.jpg',
            'description' => 'Menyelenggarakan pengarsipan dan pengelolaan terhadap seluruh administrasi dan keuangan himpunan.',
            'work_programs' => [
                'Digitalisasi Arsip Berkas',
                'Manajemen Surat dan Proposal',
                'Manajemen Dana',
                'Audit Internal Kepanitiaan',
                'Rancangan Anggaran dan Pendapatan Belanja Organisasi (RAPBO)',
            ],
        ]);

        $minfo = Division::create([
            'name' => 'Biro Media Informasi',
            'slug' => 'biro-media-informasi',
            'code' => 'MINFO',
            'unit_type' => 'biro',
            'sort_order' => 3,
            'banner_photo' => 'himadira/teams/minfo.jpg',
            'description' => 'Menyediakan akses informasi dan pengelolaan sosial media resmi HIMADIRA Telkom University.',
            'work_programs' => [
                'Manajemen Media Sosial',
                'Layanan Desain dan Editing',
                'Foto Keanggotaan',
            ],
        ]);

        $mo = Division::create([
            'name' => 'Biro Manajerial Organisasi',
            'slug' => 'biro-manajerial-organisasi',
            'code' => 'MO',
            'unit_type' => 'biro',
            'sort_order' => 4,
            'banner_photo' => 'himadira/teams/mo.jpg',
            'description' => 'Melakukan pengelolaan dan monitoring terhadap aparatur himpunan serta sinkronisasi jadwal program kerja.',
            'work_programs' => [
                'Pelantikan Kepengurusan',
                'Rapat Kerja',
                'Rapat Pleno',
                'Manajemen Database Keanggotaan',
                'Koordinasi dan Sinkronisasi Program Kerja',
            ],
        ]);

        $internal = Division::create([
            'name' => 'Departemen Internal',
            'slug' => 'departemen-internal',
            'code' => 'INTERNAL',
            'unit_type' => 'departemen',
            'sort_order' => 5,
            'banner_photo' => 'himadira/teams/internal.jpg',
            'description' => 'Bertanggung jawab untuk menjaga keharmonisan dan koordinasi internal keluarga mahasiswa melalui pengelolaan komunikasi, apresiasi, dan pola pengadvokasian keluarga mahasiswa.',
            'work_programs' => [
                'Dira Proud',
                'Dira Zone',
                'Lapor Dira',
                'Diesnatalis D3 RPLA',
            ],
        ]);

        $eksternal = Division::create([
            'name' => 'Departemen Eksternal',
            'slug' => 'departemen-eksternal',
            'code' => 'EKSTERNAL',
            'unit_type' => 'departemen',
            'sort_order' => 6,
            'banner_photo' => 'himadira/teams/eksternal.jpg',
            'description' => 'Berperan menjalin hubungan strategis dengan pihak luar, termasuk industri, alumni, masyarakat, dan lembaga serupa melalui kolaborasi, pengabdian masyarakat, dan kajian isu strategis.',
            'work_programs' => [
                'PPK Ormawa',
                'Studi Banding',
                'Kunjungan Industri',
                'Bina Desa',
                'Dira Mengabdi',
                'Kajian Isu',
            ],
        ]);

        $kaderisasi = Division::create([
            'name' => 'Departemen Kaderisasi',
            'slug' => 'departemen-kaderisasi',
            'code' => 'KADER',
            'unit_type' => 'departemen',
            'sort_order' => 7,
            'banner_photo' => 'himadira/teams/kaderisasi.jpg',
            'description' => 'Berfokus pada pembinaan dan pengembangan keluarga mahasiswa baru melalui kaderisasi, peningkatan kompetensi kepemimpinan, dan penguatan solidaritas antar keluarga mahasiswa.',
            'work_programs' => [
                'Welcoming Party',
                'Kaderisasi ONION',
                'Upgrading Pengurus',
                'Penjahiman',
            ],
        ]);

        $pamb = Division::create([
            'name' => 'Departemen Pengembangan Akademik dan Minat Bakat',
            'slug' => 'departemen-pamb',
            'code' => 'PAMB',
            'unit_type' => 'departemen',
            'sort_order' => 8,
            'banner_photo' => 'himadira/teams/pamb.jpg',
            'description' => 'Memfasilitasi peningkatan potensi mahasiswa secara menyeluruh, baik melalui dukungan keilmuan akademik maupun penyaluran minat, bakat, dan kreativitas non-akademik agar meraih prestasi optimal.',
            'work_programs' => [
                'EXODIRA',
                'Funmatch',
                'Dira Berkarya',
                'Responsi',
                'Monitoring Asisten Praktikum',
                'Info Lomba',
                'Workshop IoT',
                'DIFERA',
            ],
        ]);

        $ekraf = Division::create([
            'name' => 'Departemen Ekonomi Kreatif',
            'slug' => 'departemen-ekonomi-kreatif',
            'code' => 'EKRAF',
            'unit_type' => 'departemen',
            'sort_order' => 9,
            'banner_photo' => 'himadira/teams/ekraf.jpg',
            'description' => 'Bergerak dalam menciptakan kemandirian finansial organisasi melalui inovasi kewirausahaan dan penjualan produk kreatif, sekaligus mewadahi pengembangan jiwa entrepreneurship bagi mahasiswa.',
            'work_programs' => [
                'Dira Store',
                'Peminjaman Inventaris Himpunan',
            ],
        ]);

        // 4. Seluruh 40 Pengurus Asli Kabinet Resonansi + Foto Portrait Asli dari PPTX
        $password = Hash::make('password');
        $nimSeq = 607062400001;

        $createMember = function (
            string $name,
            string $email,
            Division $division,
            string $position,
            string $portraitFile,
            array $roles = ['pengurus'],
            ?string $phone = null
        ) use (&$nimSeq, $password): User {
            $nim = (string) $nimSeq++;
            $user = User::create([
                'name' => $name,
                'nim' => $nim,
                'email' => $email,
                'phone' => $phone ?? ('0812' . substr($nim, -8)),
                'password' => $password,
                'division_id' => $division->id,
                'position' => $position,
                'avatar' => "himadira/portraits/{$portraitFile}",
                'is_active' => true,
            ]);
            $user->assignRole($roles);

            return $user;
        };

        // Pimpinan (3) · Slide 9
        $ketua = $createMember('Ketua Himpunan HIMADIRA', 'admin@simdira.test', $pimpinan, 'Ketua Himpunan', 'pimpinan-ketua.png', ['super_admin', 'pimpinan'], '081234567890');
        $wakil = $createMember('Wakil Ketua Himpunan', 'wakil@simdira.test', $pimpinan, 'Wakil Ketua Himpunan', 'pimpinan-wakil.png', ['pimpinan']);
        $sekjen = $createMember('Sekretaris Jenderal', 'sekjen@simdira.test', $pimpinan, 'Sekretaris Jenderal', 'pimpinan-sekjen.png', ['pimpinan', 'biro_mo']);

        // Biro Administrasi dan Keuangan (3) · Slide 12
        $kabiroAdkeu = $createMember('Kepala Biro Adkeu', 'adkeu@simdira.test', $adkeu, 'Kepala Biro Adkeu', 'adkeu-kepala.png', ['kepala_biro', 'biro_adkeu']);
        $createMember('Staff Adkeu 1', 'adkeu1@simdira.test', $adkeu, 'Staff Adkeu', 'adkeu-staff-1.png', ['biro_adkeu']);
        $createMember('Staff Adkeu 2', 'adkeu2@simdira.test', $adkeu, 'Staff Adkeu', 'adkeu-staff-2.png', ['biro_adkeu']);

        // Biro Media Informasi (3) · Slide 15
        $kabiroMinfo = $createMember('Kepala Biro Minfo', 'minfo@simdira.test', $minfo, 'Kepala Biro Minfo', 'minfo-kepala.png', ['kepala_biro', 'biro_minfo']);
        $createMember('Staff Minfo 1', 'minfo1@simdira.test', $minfo, 'Staff Minfo', 'minfo-staff-1.png', ['biro_minfo']);
        $createMember('Staff Minfo 2', 'minfo2@simdira.test', $minfo, 'Staff Minfo', 'minfo-staff-2.png', ['biro_minfo']);

        // Biro Manajerial Organisasi (3) · Slide 18
        $kabiroMo = $createMember('Kepala Biro MO', 'mo@simdira.test', $mo, 'Kepala Biro MO', 'mo-kepala.png', ['kepala_biro', 'biro_mo']);
        $createMember('Staff MO 1', 'mo1@simdira.test', $mo, 'Staff MO', 'mo-staff-1.png', ['biro_mo']);
        $createMember('Staff MO 2', 'mo2@simdira.test', $mo, 'Staff MO', 'mo-staff-2.png', ['biro_mo']);

        // Departemen Internal (5) · Slide 21
        $kadeptInternal = $createMember('Ketua Departemen Internal', 'internal@simdira.test', $internal, 'Ketua Departemen Internal', 'internal-ketua.png', ['ketua_departemen']);
        $createMember('Wakil Ketua Dept. Internal', 'wakil.internal@simdira.test', $internal, 'Wakil Ketua Departemen Internal', 'internal-wakil.png', ['wakil_departemen']);
        for ($i = 1; $i <= 3; $i++) {
            $createMember("Staff Internal {$i}", "internal{$i}@simdira.test", $internal, 'Staff Internal', "internal-staff-{$i}.png");
        }

        // Departemen Eksternal (7) · Slide 24
        $kadeptEksternal = $createMember('Ketua Departemen Eksternal', 'eksternal@simdira.test', $eksternal, 'Ketua Departemen Eksternal', 'eksternal-ketua.png', ['ketua_departemen']);
        $createMember('Wakil Ketua Dept. Eksternal', 'wakil.eksternal@simdira.test', $eksternal, 'Wakil Ketua Departemen Eksternal', 'eksternal-wakil.png', ['wakil_departemen']);
        $staffEksternal1 = null;
        for ($i = 1; $i <= 5; $i++) {
            $member = $createMember("Staff Eksternal {$i}", "eksternal{$i}@simdira.test", $eksternal, 'Staff Eksternal', "eksternal-staff-{$i}.png");
            if ($i === 1) {
                $staffEksternal1 = $member;
            }
        }

        // Departemen Kaderisasi (5) · Slide 27
        $kadeptKader = $createMember('Ketua Departemen Kaderisasi', 'kaderisasi@simdira.test', $kaderisasi, 'Ketua Departemen Kaderisasi', 'kaderisasi-ketua.png', ['ketua_departemen']);
        $createMember('Wakil Ketua Dept. Kaderisasi', 'wakil.kaderisasi@simdira.test', $kaderisasi, 'Wakil Ketua Departemen Kaderisasi', 'kaderisasi-wakil.png', ['wakil_departemen']);
        for ($i = 1; $i <= 3; $i++) {
            $createMember("Staff Kaderisasi {$i}", "kaderisasi{$i}@simdira.test", $kaderisasi, 'Staff Kaderisasi', "kaderisasi-staff-{$i}.png");
        }

        // Departemen PAMB (7) · Slide 30
        $kadeptPamb = $createMember('Ketua Departemen PAMB', 'pamb@simdira.test', $pamb, 'Ketua Departemen PAMB', 'pamb-ketua.png', ['ketua_departemen']);
        $createMember('Wakil Ketua Dept. PAMB', 'wakil.pamb@simdira.test', $pamb, 'Wakil Ketua Departemen PAMB', 'pamb-wakil.png', ['wakil_departemen']);
        for ($i = 1; $i <= 5; $i++) {
            $createMember("Staff PAMB {$i}", "pamb{$i}@simdira.test", $pamb, 'Staff PAMB', "pamb-staff-{$i}.png");
        }

        // Departemen Ekonomi Kreatif (4) · Slide 33
        $kadeptEkraf = $createMember('Ketua Departemen Ekraf', 'ekraf@simdira.test', $ekraf, 'Ketua Departemen Ekraf', 'ekraf-ketua.png', ['ketua_departemen']);
        $createMember('Wakil Ketua Dept. Ekraf', 'wakil.ekraf@simdira.test', $ekraf, 'Wakil Ketua Departemen Ekraf', 'ekraf-wakil.png', ['wakil_departemen']);
        for ($i = 1; $i <= 2; $i++) {
            $createMember("Staff Ekraf {$i}", "ekraf{$i}@simdira.test", $ekraf, 'Staff Ekraf', "ekraf-staff-{$i}.png");
        }

        // Demo Akun Mahasiswa Reguler D3 RPLA (Non-Pengurus, tidak dapat masuk /admin)
        $demoMahasiswa = User::create([
            'name' => 'Budi Santoso (Mahasiswa RPLA)',
            'nim' => '607062530099',
            'email' => 'mahasiswa@simdira.test',
            'phone' => '081234560099',
            'password' => $password,
            'division_id' => null,
            'position' => 'Mahasiswa D3 RPLA',
            'is_active' => true,
        ]);
        $demoMahasiswa->assignRole('mahasiswa');

        // Hero Carousel Beranda (4 Gaya Berbeda Full Kabinet Resonansi Landscape 3:2)
        HeroSlide::create([
            'title' => 'HIMADIRA Kabinet Resonansi',
            'subtitle' => 'Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi, Fakultas Ilmu Terapan, Telkom University.',
            'image_path' => 'himadira/teams/kabinet-hero-1.jpg',
            'focal_x' => 50,
            'focal_y' => 38,
            'cta_label' => 'Lihat Profil Kabinet',
            'cta_url' => '/kabinet',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        HeroSlide::create([
            'title' => 'Kolaborasi 3 Biro dan 5 Departemen',
            'subtitle' => 'Empat puluh pengurus aktif bergerak selaras dalam program kerja akademik, kaderisasi, dan pengabdian.',
            'image_path' => 'himadira/teams/kabinet-hero-2.jpg',
            'focal_x' => 50,
            'focal_y' => 30,
            'cta_label' => 'Cek Kalender Proker',
            'cta_url' => '/kalender',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        HeroSlide::create([
            'title' => 'Terbuka untuk Seluruh Keluarga D3 RPLA',
            'subtitle' => 'Daftar kegiatan, ikuti kepanitiaan proker, pinjam inventaris sekretariat, atau sampaikan aspirasi melalui Lapor Dira.',
            'image_path' => 'himadira/teams/kabinet-hero-3.jpg',
            'focal_x' => 50,
            'focal_y' => 30,
            'cta_label' => 'Daftar Event & Oprec',
            'cta_url' => '/event',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        HeroSlide::create([
            'title' => 'Peka Aspirasi, Selaras Dalam Gerak',
            'subtitle' => 'Sampaikan aspirasi lewat Lapor Dira, jelajahi galeri dokumentasi 1 periode, atau terhubung langsung dengan pengurus Kabinet Resonansi.',
            'image_path' => 'himadira/teams/kabinet-hero-4.jpg',
            'focal_x' => 50,
            'focal_y' => 30,
            'cta_label' => 'Buka Galeri Dokumentasi',
            'cta_url' => '/galeri',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        // 5. Schedule Tags (Koordinasi & Sinkronisasi Proker · Biro MO)
        $tagProkerBesar = ScheduleTag::create([
            'name' => 'Proker Besar (Full Day Lock)',
            'slug' => 'proker-besar',
            'color' => '#0284c7',
            'is_full_day_lock' => true,
            'is_blackout' => false,
            'description' => 'Mengunci 1 hari penuh (Full Day) untuk agenda besar HIMADIRA agar tidak bentrok dengan kegiatan lain.',
        ]);

        $tagKegiatanDivisi = ScheduleTag::create([
            'name' => 'Proker Biro / Departemen',
            'slug' => 'kegiatan-divisi',
            'color' => '#2563eb',
            'is_full_day_lock' => false,
            'is_blackout' => false,
            'description' => 'Mengunci rentang jam tertentu untuk program kerja Biro/Departemen.',
        ]);

        $tagRapat = ScheduleTag::create([
            'name' => 'Rapat Internal (Biro MO)',
            'slug' => 'rapat-internal',
            'color' => '#eab308',
            'is_full_day_lock' => false,
            'is_blackout' => false,
            'description' => 'Agenda Rapat Kerja, Rapat Pleno, atau koordinasi aparatur himpunan.',
        ]);

        $tagBlackout = ScheduleTag::create([
            'name' => 'Blackout Date (UTS/UAS/Libur)',
            'slug' => 'blackout-date',
            'color' => '#334155',
            'is_full_day_lock' => true,
            'is_blackout' => true,
            'description' => 'Tanggal dikunci penuh oleh Biro MO (Minggu UTS/UAS/Libur Nasional) agar tidak bisa diisi kegiatan.',
        ]);

        // 6. Program Kerja Nyata Kabinet Resonansi di Master Kalender (Terjadwal Rapi & Anti-Bentrok!)
        $eventDiesnatalis = Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $internal->id,
            'schedule_tag_id' => $tagProkerBesar->id,
            'created_by' => $kadeptInternal->id,
            'title' => 'Diesnatalis D3 RPLA · HIMADIRA Kabinet Resonansi',
            'slug' => 'seminar-nasional-himadira-2026',
            'description' => 'Perayaan hari jadi Program Studi D3 Rekayasa Perangkat Lunak Aplikasi (RPLA) Telkom University yang dikemas dengan malam puncak, apresiasi Dira Proud, dan temu keluarga besar mahasiswa & alumni D3 RPLA.',
            'location' => 'Auditorium Fakultas Ilmu Terapan (FIT) Telkom University',
            'start_at' => now()->addDays(6)->setTime(8, 0),
            'end_at' => now()->addDays(6)->setTime(17, 0),
            'is_full_day' => true,
            'quota' => 200,
            'ticket_price' => 25000,
            'budget_proposed' => 6500000,
            'is_public_registration' => true,
            'status' => 'approved',
            'approval_notes' => 'Disetujui Pimpinan & disinkronkan oleh Biro MO (Full Day Lock).',
        ]);

        $eventWorkshopIot = Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $pamb->id,
            'schedule_tag_id' => $tagKegiatanDivisi->id,
            'created_by' => $kadeptPamb->id,
            'title' => 'Workshop IoT & Smart Application · Dept. PAMB',
            'slug' => 'workshop-iot-himadira-2026',
            'description' => 'Pelatihan praktik langsung pengembangan perangkat Internet of Things (IoT) dan integrasi dashboard web untuk mahasiswa D3 RPLA Telkom University.',
            'location' => 'Lab FIT Telkom University Lt. 3',
            'start_at' => now()->addDays(10)->setTime(9, 0),
            'end_at' => now()->addDays(10)->setTime(13, 0),
            'is_full_day' => false,
            'quota' => 60,
            'ticket_price' => 0,
            'budget_proposed' => 1500000,
            'is_public_registration' => true,
            'status' => 'approved',
            'approval_notes' => 'Disetujui, gratis untuk seluruh keluarga mahasiswa D3 RPLA.',
        ]);

        Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $pamb->id,
            'schedule_tag_id' => $tagProkerBesar->id,
            'created_by' => $kadeptPamb->id,
            'title' => 'EXODIRA · Expo & Showcase Karya Mahasiswa D3 RPLA',
            'slug' => 'exodira-2026',
            'description' => 'Pameran karya proyek aplikasi, IoT, dan inovasi perangkat lunak mahasiswa D3 RPLA (Dira Berkarya) serta talkshow teknologi bersama praktisi industri.',
            'location' => 'Selasar & Aula Gedung Selaru FIT Telkom University',
            'start_at' => now()->addDays(12)->setTime(8, 30),
            'end_at' => now()->addDays(12)->setTime(16, 30),
            'is_full_day' => true,
            'quota' => 150,
            'ticket_price' => 0,
            'budget_proposed' => 4200000,
            'is_public_registration' => true,
            'status' => 'approved',
        ]);

        $eventKunjungan = Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $eksternal->id,
            'schedule_tag_id' => $tagProkerBesar->id,
            'created_by' => $kadeptEksternal->id,
            'title' => 'Studi Banding & Kunjungan Industri HIMADIRA',
            'slug' => 'studi-banding-himadira-2026',
            'description' => 'Forum kolaborasi, pertukaran tata kelola organisasi antar himpunan mahasiswa IT, dan kunjungan langsung ke perusahaan teknologi mitra.',
            'location' => 'Gedung FIT Telkom University & Mitra Industri Bandung',
            'start_at' => now()->addDays(14)->setTime(8, 0),
            'end_at' => now()->addDays(14)->setTime(16, 0),
            'is_full_day' => true,
            'quota' => 80,
            'ticket_price' => 0,
            'budget_proposed' => 3000000,
            'is_public_registration' => true,
            'status' => 'approved',
        ]);

        Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $kaderisasi->id,
            'schedule_tag_id' => $tagProkerBesar->id,
            'created_by' => $kadeptKader->id,
            'title' => 'Kaderisasi ONION & Welcoming Party D3 RPLA',
            'slug' => 'kaderisasi-onion-2026',
            'description' => 'Rangkaian pembinaan mahasiswa baru D3 RPLA untuk menumbuhkan solidaritas, karakter kepemimpinan, dan pengenalan keluarga besar HIMADIRA.',
            'location' => 'Auditorium & Lapangan FIT Telkom University',
            'start_at' => now()->addDays(16)->setTime(7, 30),
            'end_at' => now()->addDays(16)->setTime(16, 0),
            'is_full_day' => true,
            'quota' => 180,
            'ticket_price' => 0,
            'budget_proposed' => 5000000,
            'is_public_registration' => true,
            'status' => 'approved',
        ]);

        // Blackout Date (Hari +18 s.d. +20)
        Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $mo->id,
            'schedule_tag_id' => $tagBlackout->id,
            'created_by' => $kabiroMo->id,
            'title' => 'Minggu Tenang & UAS Semester Ganjil D3 RPLA',
            'slug' => 'blackout-uas-d3rpla-2026',
            'description' => 'Tanggal dikunci penuh oleh Biro Manajerial Organisasi (MO). Seluruh Biro & Departemen dilarang mengadakan proker atau rapat selama periode UAS.',
            'location' => 'Fakultas Ilmu Terapan Telkom University',
            'start_at' => now()->addDays(18)->startOfDay(),
            'end_at' => now()->addDays(20)->endOfDay(),
            'is_full_day' => true,
            'quota' => 0,
            'ticket_price' => 0,
            'budget_proposed' => 0,
            'is_public_registration' => false,
            'status' => 'approved',
        ]);

        // Pending Approval Demo (DIFERA)
        Event::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $pamb->id,
            'schedule_tag_id' => $tagProkerBesar->id,
            'created_by' => $kadeptPamb->id,
            'title' => 'DIFERA · Dira Festival & Funmatch RPLA',
            'slug' => 'difera-funmatch-2026',
            'description' => 'Kompetisi minat bakat, e-sport, olahraga (Funmatch), dan festival kreativitas keluarga besar mahasiswa D3 RPLA.',
            'location' => 'Telkom University Convention Hall',
            'start_at' => now()->addDays(24)->setTime(8, 0),
            'end_at' => now()->addDays(24)->setTime(17, 0),
            'is_full_day' => true,
            'quota' => 120,
            'ticket_price' => 15000,
            'budget_proposed' => 3800000,
            'is_public_registration' => false,
            'status' => 'pending',
        ]);

        // 7. Event Registrations
        EventRegistration::create([
            'event_id' => $eventDiesnatalis->id,
            'registration_code' => 'EVT-2026-SEM001',
            'name' => 'Azka Pratama',
            'nim' => '607062500010',
            'email' => 'azka@student.telkomuniversity.ac.id',
            'phone' => '081398765432',
            'amount_paid' => 25000,
            'payment_status' => 'paid',
            'is_attended' => true,
            'attended_at' => now()->subDay(),
        ]);

        EventRegistration::create([
            'event_id' => $eventWorkshopIot->id,
            'registration_code' => 'EVT-2026-WRK001',
            'name' => 'Sulthan Ali Ghozi',
            'nim' => '607062530015',
            'email' => 'ali@student.telkomuniversity.ac.id',
            'phone' => '081355667788',
            'amount_paid' => 0,
            'payment_status' => 'free',
            'is_attended' => false,
        ]);

        // 8. Rapat Kerja & Rapat Pleno (Biro Manajerial Organisasi)
        $meeting1 = Meeting::create([
            'cabinet_id' => $cabinet->id,
            'created_by' => $kabiroMo->id,
            'title' => 'Rapat Pleno Evaluasi Kabinet Resonansi (Biro MO)',
            'location' => 'Ruang Sekretariat HIMADIRA · Gedung FIT',
            'start_at' => now()->subDays(3)->setTime(19, 0),
            'end_at' => now()->subDays(3)->setTime(21, 0),
            'attendance_code' => 'RPT-PLENO1',
            'attendance_expires_at' => now()->addDays(2),
            'raw_notes' => 'Bahas sinkronisasi jadwal Diesnatalis D3 RPLA, EXODIRA, dan Workshop IoT agar tidak bentrok dengan minggu UAS. Biro Adkeu lapor progres RAPBO dan audit kepanitiaan. Dept Ekraf update peminjaman inventaris himpunan dan stok Dira Store. Dept Internal dorong sosialisasi Lapor Dira.',
            'ai_summary' => 'Rapat Pleno Kabinet Resonansi menyepakati penguncian jadwal UAS sebagai Blackout Date oleh Biro MO, percepatan publikasi Diesnatalis D3 RPLA & EXODIRA bersama Biro Minfo, audit berkala dana kepanitiaan oleh Biro Adkeu, serta optimalisasi layanan Lapor Dira & Peminjaman Inventaris Himpunan melalui SIMDIRA.',
            'action_items' => [
                ['task' => 'Kunci tanggal UAS & sinkronisasi kalender seluruh Biro/Departemen', 'pic' => 'Biro MO', 'deadline' => now()->addDays(2)->toDateString()],
                ['task' => 'Finalisasi RAPBO & rekap iuran kas pengurus bulan berjalan', 'pic' => 'Biro Adkeu', 'deadline' => now()->addDays(3)->toDateString()],
                ['task' => 'Publikasi poster Diesnatalis D3 RPLA, EXODIRA & Workshop IoT', 'pic' => 'Biro Minfo', 'deadline' => now()->addDays(4)->toDateString()],
                ['task' => 'Audit stok barang Peminjaman Inventaris Himpunan & Dira Store', 'pic' => 'Dept. Ekraf', 'deadline' => now()->addDays(5)->toDateString()],
            ],
        ]);

        foreach ([$ketua, $wakil, $sekjen, $kabiroAdkeu, $kabiroMinfo, $kabiroMo, $kadeptInternal, $kadeptEksternal, $kadeptKader, $kadeptPamb, $kadeptEkraf] as $leader) {
            MeetingAttendance::create([
                'meeting_id' => $meeting1->id,
                'user_id' => $leader->id,
                'status' => 'hadir',
                'checked_in_at' => now()->subDays(3)->setTime(19, 5),
            ]);
        }

        // 9. Arus Kas & RAPBO (Biro Administrasi dan Keuangan)
        $monthlySeeds = [
            ['months_ago' => 3, 'type' => 'income', 'category' => 'Dana Kemahasiswaan FIT', 'amount' => 7500000, 'desc' => 'Alokasi dana RAPBO Kabinet Resonansi tahap 1'],
            ['months_ago' => 3, 'type' => 'expense', 'category' => 'Pelantikan & Rapat Kerja', 'amount' => 1450000, 'desc' => 'Pelantikan Kepengurusan & Rapat Kerja (Biro MO)'],
            ['months_ago' => 2, 'type' => 'income', 'category' => 'Dira Store (Ekraf)', 'amount' => 2850000, 'desc' => 'Pendapatan penjualan PDH & merchandise Dira Store'],
            ['months_ago' => 2, 'type' => 'expense', 'category' => 'Program Kerja', 'amount' => 1900000, 'desc' => 'Upgrading Pengurus & Kaderisasi (Dept. Kaderisasi)'],
            ['months_ago' => 1, 'type' => 'income', 'category' => 'Iuran Kas Pengurus', 'amount' => 800000, 'desc' => 'Rekap iuran kas 40 pengurus Kabinet Resonansi'],
            ['months_ago' => 1, 'type' => 'expense', 'category' => 'Program Kerja', 'amount' => 1350000, 'desc' => 'Persiapan Studi Banding & Dira Mengabdi (Dept. Eksternal)'],
            ['months_ago' => 0, 'type' => 'income', 'category' => 'Tiket Event', 'amount' => 2250000, 'desc' => 'Pemasukan HTM Diesnatalis D3 RPLA (Batch 1)', 'event_id' => $eventDiesnatalis->id],
            ['months_ago' => 0, 'type' => 'expense', 'category' => 'Program Kerja', 'amount' => 1100000, 'desc' => 'DP Dekorasi, Spanduk & Audit Kepanitiaan Diesnatalis', 'event_id' => $eventDiesnatalis->id],
        ];

        foreach ($monthlySeeds as $seed) {
            Transaction::create([
                'cabinet_id' => $cabinet->id,
                'event_id' => $seed['event_id'] ?? null,
                'created_by' => $kabiroAdkeu->id,
                'type' => $seed['type'],
                'category' => $seed['category'],
                'amount' => $seed['amount'],
                'transaction_date' => now()->subMonths($seed['months_ago'])->startOfMonth()->addDays(5),
                'description' => $seed['desc'],
            ]);
        }

        // 10. Iuran Kas Bulanan Pengurus (11 Pimpinan/Kabiro/Kadept sebagai sampel aktif bulan ini)
        $currentMonth = (int) now()->format('n');
        $currentYear = (int) now()->format('Y');
        $sampleMembers = [$ketua, $wakil, $sekjen, $kabiroAdkeu, $kabiroMinfo, $kabiroMo, $kadeptInternal, $kadeptEksternal, $kadeptKader, $kadeptPamb, $kadeptEkraf];
        foreach ($sampleMembers as $idx => $u) {
            $paid = $idx < 6;
            $hasProof = $idx === 6;
            CashDue::create([
                'cabinet_id' => $cabinet->id,
                'user_id' => $u->id,
                'month' => $currentMonth,
                'year' => $currentYear,
                'amount' => 10000,
                'status' => $paid ? 'paid' : ($hasProof ? 'pending' : 'unpaid'),
                'payment_method' => $paid ? 'manual' : ($hasProof ? 'transfer_manual' : null),
                'proof_image' => $hasProof ? 'cash-dues/contoh-bukti-tf-himadira.png' : null,
                'paid_at' => $paid ? now()->subDays(2) : null,
            ]);
        }

        // 11. Peminjaman Inventaris Himpunan (Departemen Ekonomi Kreatif)
        $proyektor = Inventory::create([
            'code' => 'BRG-001',
            'name' => 'Proyektor Epson EB-X500',
            'category' => 'Elektronik',
            'total_stock' => 3,
            'available_stock' => 2,
            'condition' => 'baik',
            'description' => 'Proyektor resolusi XGA 3600 lumens + kabel HDMI (dikelola Dept. Ekraf HIMADIRA).',
            'is_borrowable' => true,
        ]);

        Inventory::create([
            'code' => 'BRG-002',
            'name' => 'Mic Wireless Dual Channel',
            'category' => 'Audio',
            'total_stock' => 4,
            'available_stock' => 4,
            'condition' => 'baik',
            'description' => 'Set mikrofon nirkabel untuk MC, Diesnatalis, EXODIRA, dan Responsi.',
            'is_borrowable' => true,
        ]);

        $ht = Inventory::create([
            'code' => 'BRG-003',
            'name' => 'Handy Talky (HT) Baofeng UV-5R',
            'category' => 'Komunikasi',
            'total_stock' => 10,
            'available_stock' => 6,
            'condition' => 'baik',
            'description' => 'Alat komunikasi panitia lapangan lengkap dengan charger dan headset.',
            'is_borrowable' => true,
        ]);

        Inventory::create([
            'code' => 'BRG-004',
            'name' => 'Sound System Portable 12 Inch',
            'category' => 'Audio',
            'total_stock' => 2,
            'available_stock' => 2,
            'condition' => 'baik',
            'description' => 'Speaker aktif portabel untuk kegiatan Dira Zone, Funmatch, dan Bina Desa.',
            'is_borrowable' => true,
        ]);

        InventoryLoan::create([
            'loan_code' => 'INV-2026-DEMO1',
            'inventory_id' => $proyektor->id,
            'borrower_name' => 'Rizky Ananda',
            'organization' => 'Kelompok Proyek Akhir D3 RPLA',
            'email' => 'rizky@student.telkomuniversity.ac.id',
            'phone' => '081299887766',
            'quantity' => 1,
            'loan_date' => now()->subDays(4),
            'expected_return_date' => now()->subDay(),
            'purpose' => 'Presentasi Demo Proyek Akhir di Gedung FIT',
            'status' => 'borrowed',
        ]);

        InventoryLoan::create([
            'loan_code' => 'INV-2026-DEMO2',
            'inventory_id' => $ht->id,
            'borrower_name' => 'Laila Nur Azizah',
            'organization' => 'BEM Fakultas Ilmu Terapan',
            'email' => 'laila@student.telkomuniversity.ac.id',
            'phone' => '081277665544',
            'quantity' => 4,
            'loan_date' => now()->addDays(2),
            'expected_return_date' => now()->addDays(4),
            'purpose' => 'Koordinasi panitia Festival FIT Telkom University',
            'status' => 'pending',
        ]);

        // 12. Manajemen Surat, Proposal & Digitalisasi Arsip Berkas (Biro Adkeu)
        Letter::create([
            'cabinet_id' => $cabinet->id,
            'created_by' => $kabiroAdkeu->id,
            'type' => 'outgoing',
            'category_code' => 'EXT',
            'subject' => 'Permohonan Izin Peminjaman Auditorium FIT · Diesnatalis D3 RPLA',
            'sender_or_recipient' => 'Dekanat Fakultas Ilmu Terapan Telkom University',
            'letter_date' => now()->subDays(5),
            'content' => 'Dengan hormat, kami dari HIMADIRA Kabinet Resonansi memohon izin peminjaman Auditorium FIT untuk penyelenggaraan Diesnatalis D3 RPLA.',
        ]);

        Letter::create([
            'cabinet_id' => $cabinet->id,
            'created_by' => $kabiroAdkeu->id,
            'type' => 'incoming',
            'category_code' => 'UND',
            'subject' => 'Undangan Studi Banding & Kolaborasi Himpunan Mahasiswa IT',
            'sender_or_recipient' => 'Himpunan Mahasiswa Mitra',
            'letter_date' => now()->subDays(2),
            'content' => 'Undangan kegiatan Studi Banding Departemen Eksternal HIMADIRA Kabinet Resonansi.',
        ]);

        Archive::create([
            'cabinet_id' => $cabinet->id,
            'uploaded_by' => $kabiroAdkeu->id,
            'title' => 'Company Profile & Program Kerja HIMADIRA · Kabinet Resonansi',
            'category' => 'Proposal',
            'description' => 'Dokumen resmi Filosofi Logo, Visi Misi, Struktur 3 Biro & 5 Departemen, serta Program Kerja Kabinet Resonansi.',
            'file_path' => 'himadira/slides/slide-01.png',
        ]);

        Archive::create([
            'cabinet_id' => $cabinet->id,
            'uploaded_by' => $kabiroAdkeu->id,
            'title' => 'Dokumen RAPBO & Pedoman Audit Internal Kepanitiaan',
            'category' => 'LPJ',
            'description' => 'Rancangan Anggaran dan Pendapatan Belanja Organisasi (Biro Adkeu).',
            'file_path' => 'himadira/slides/slide-13.png',
        ]);

        // 13. Open Recruitment & Kaderisasi (Dept. Kaderisasi & Kepanitiaan Proker)
        $batch = OprecBatch::create([
            'cabinet_id' => $cabinet->id,
            'title' => 'Open Recruitment Staf Muda & Panitia ONION - HIMADIRA Kabinet Resonansi',
            'slug' => 'oprec-himadira-kabinet-resonansi',
            'oprec_type' => 'pengurus',
            'pic_division_id' => $kaderisasi->id,
            'pic_user_id' => $kadeptKader->id,
            'audience' => 'semua_mahasiswa',
            'description' => 'Kesempatan bergabung bersama 3 Biro (Adkeu, Minfo, MO) dan 5 Departemen (Internal, Eksternal, Kaderisasi, PAMB, Ekraf) HIMADIRA Telkom University.',
            'requirements' => "1. Mahasiswa aktif D3 RPLA Telkom University.\n2. Siap berkomitmen dan selaras bergerak bersama Kabinet Resonansi.\n3. Mengunggah CV terbaru dan scan KTM.",
            'start_date' => now()->subDays(5),
            'end_date' => now()->addDays(20),
            'is_active' => true,
        ]);

        $batchKepanitiaan = OprecBatch::create([
            'cabinet_id' => $cabinet->id,
            'title' => 'Open Recruitment Kepanitiaan Kunjungan Industri 2026',
            'slug' => 'oprec-panitia-kunjungan-industri-2026',
            'oprec_type' => 'kepanitiaan',
            'pic_division_id' => $eksternal->id,
            'pic_user_id' => $staffEksternal1->id,
            'event_id' => $eventKunjungan->id,
            'audience' => 'semua_mahasiswa',
            'committee_divisions' => [
                'Acara',
                'Humas & Mitra Industri',
                'PDD & Dokumentasi',
                'Logistik & Transportasi',
                'Konsumsi',
                'Bendahara',
            ],
            'description' => 'Rekrutmen terbuka panitia pelaksana Kunjungan Industri HIMADIRA 2026 di bawah koordinasi Departemen Eksternal. Cocok bagi mahasiswa D3 RPLA yang ingin belajar manajemen acara, komunikasi mitra perusahaan teknologi, hingga produksi dokumentasi.',
            'requirements' => "1. Mahasiswa aktif D3 RPLA Telkom University (terbuka untuk pengurus maupun non-pengurus HIMADIRA).\n2. Mampu bekerja sama dalam tim dan bersedia mengikuti rapat koordinasi panitia.\n3. Memilih divisi kepanitiaan yang diminati serta menuliskan motivasi singkat.",
            'start_date' => now()->subDays(3),
            'end_date' => now()->addDays(18),
            'is_active' => true,
        ]);

        OprecApplication::create([
            'oprec_batch_id' => $batch->id,
            'application_code' => 'OPR-2026-DEMO1',
            'name' => 'Gita Maharani',
            'nim' => '607062500045',
            'email' => 'gita@student.telkomuniversity.ac.id',
            'phone' => '081344556677',
            'first_division_id' => $minfo->id,
            'second_division_id' => $pamb->id,
            'accepted_division_id' => $minfo->id,
            'motivation' => 'Ingin berkontribusi pada Layanan Desain & Editing serta Manajemen Media Sosial HIMADIRA.',
            'status' => 'accepted',
            'interview_score' => 92,
            'interview_notes' => 'Portofolio desain kuat dan siap bergabung di Biro Media Informasi.',
        ]);

        OprecApplication::create([
            'oprec_batch_id' => $batchKepanitiaan->id,
            'user_id' => $demoMahasiswa->id,
            'application_code' => 'OPR-2026-PAN01',
            'name' => 'Budi Santoso (Mahasiswa RPLA)',
            'nim' => '607062530099',
            'email' => 'mahasiswa@simdira.test',
            'phone' => '081234560099',
            'committee_division_choice' => 'PDD & Dokumentasi',
            'motivation' => 'Ingin belajar dokumentasi acara dan publikasi visual kegiatan Kunjungan Industri HIMADIRA 2026.',
            'status' => 'interview',
            'interview_score' => 88,
            'interview_notes' => 'Berpengalaman di fotografi dan desain poster, dijadwalkan wawancara dengan PIC Eksternal.',
        ]);

        OprecApplication::create([
            'oprec_batch_id' => $batchKepanitiaan->id,
            'application_code' => 'OPR-2026-PAN02',
            'name' => 'Nadia Putri Rahmawati',
            'nim' => '607062530112',
            'email' => 'nadia.putri@student.telkomuniversity.ac.id',
            'phone' => '081377889900',
            'committee_division_choice' => 'Humas & Mitra Industri',
            'motivation' => 'Tertarik membantu koordinasi komunikasi dengan perusahaan mitra teknologi untuk Kunjungan Industri.',
            'status' => 'document_passed',
            'interview_score' => null,
            'interview_notes' => 'Berkas CV dan KTM lengkap, lolos seleksi administrasi.',
        ]);

        // 14. Lapor Dira · Aspirasi & Advokasi Mahasiswa (Departemen Internal)
        Aspiration::create([
            'ticket_code' => 'ASP-2026-DEMO1',
            'sender_name' => null,
            'sender_email' => 'mahasiswa1@student.telkomuniversity.ac.id',
            'is_anonymous' => true,
            'title' => '[Lapor Dira] Perbaikan AC dan Wi-Fi Lab Praktikum D3 RPLA',
            'content' => 'Mohon Departemen Internal melalui Lapor Dira dapat menyampaikan ke pihak prodi agar AC dan Wi-Fi di Lab Praktikum D3 RPLA segera diperbaiki karena sering putus saat praktikum PBW2.',
            'ai_category' => 'Fasilitas',
            'ai_sentiment' => 'Negatif',
            'ai_urgency' => 'Tinggi',
            'status' => 'escalated',
            'official_response' => 'Terima kasih atas laporannya melalui Lapor Dira. Departemen Internal telah merekap dan meneruskan aduan ini secara resmi ke Kaprodi D3 RPLA serta pengelola Lab FIT.',
            'responded_by' => $kadeptInternal->id,
            'responded_at' => now()->subDay(),
        ]);

        Aspiration::create([
            'ticket_code' => 'ASP-2026-DEMO2',
            'sender_name' => 'Kevin Pratama',
            'sender_email' => 'kevin@student.telkomuniversity.ac.id',
            'is_anonymous' => false,
            'title' => 'Usulan Sesi Responsi PBW2 & Info Lomba Gemastik',
            'content' => 'Sangat terbantu dengan program Responsi dan Workshop IoT dari Dept. PAMB! Usul agar diadakan sesi responsi persiapan Assessment PBW2 dan pendampingan lomba Gemastik.',
            'ai_category' => 'Akademik',
            'ai_sentiment' => 'Positif',
            'ai_urgency' => 'Sedang',
            'status' => 'reviewed',
        ]);

        // Seed 100 laporan Lapor Dira tambahan (Positif, Negatif, Netral, Anonim & Non-Anonim)
        $this->call(LaporDiraSeeder::class);

        // 15. Berita, Dira Proud, & Info Lomba (Biro Minfo, Dept. Internal, Dept. PAMB)
        Post::create([
            'author_id' => $kabiroMinfo->id,
            'title' => '[Dira Proud] HIMADIRA Kabinet Resonansi Luncurkan SIMDIRA untuk Digitalisasi 3 Biro & 5 Departemen',
            'slug' => 'himadira-kabinet-resonansi-luncurkan-simdira',
            'category' => 'Pengumuman',
            'thumbnail' => 'himadira/teams/kabinet-hero-1.jpg',
            'content' => "HIMADIRA Telkom University Kabinet Resonansi resmi menghadirkan SIMDIRA sebagai fondasi tata kelola organisasi yang tertata, transparan, dan berkelanjutan.\n\nSeluruh program kerja dari Biro Administrasi & Keuangan (Digitalisasi Arsip & RAPBO), Biro Media Informasi, Biro Manajerial Organisasi (Koordinasi & Sinkronisasi Proker anti-bentrok), hingga Departemen Internal (Lapor Dira, Dira Proud, Diesnatalis D3 RPLA), Eksternal (Studi Banding, Kunjungan Industri, PPK Ormawa, Bina Desa), Kaderisasi (ONION, Welcoming Party), PAMB (EXODIRA, Workshop IoT, Responsi, DIFERA), dan Ekraf (Dira Store & Peminjaman Inventaris Himpunan) kini terintegrasi dalam satu portal.",
            'is_published' => true,
            'published_at' => now()->subDays(2),
        ]);

        Post::create([
            'author_id' => $kadeptPamb->id,
            'title' => '[Info Lomba & Dira Berkarya] Pendaftaran Karya EXODIRA & Workshop IoT Resmi Dibuka!',
            'slug' => 'info-lomba-exodira-workshop-iot-2026',
            'category' => 'Berita',
            'thumbnail' => null,
            'content' => "Departemen Pengembangan Akademik dan Minat Bakat (PAMB) mengundang seluruh mahasiswa D3 RPLA Telkom University untuk berpartisipasi dalam Workshop IoT dan pameran inovasi EXODIRA.\n\nSegera daftarkan dirimu di menu Event SIMDIRA untuk mendapatkan E-Tiket QR Code secara instan!",
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        // 15b. Galeri Dokumentasi 1 Periode Kabinet Resonansi (100% Foto Asli Sesuai Judul)
        Gallery::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $minfo->id,
            'title' => 'Foto Resmi Keluarga Besar HIMADIRA Kabinet Resonansi',
            'slug' => 'foto-resmi-kabinet-resonansi-2026',
            'category' => 'Kabinet',
            'description' => 'Sesi pemotretan resmi seluruh 40 pengurus HIMADIRA Kabinet Resonansi periode 2026 di tangga Gedung Fakultas Ilmu Terapan, Telkom University.',
            'event_date' => now()->subDays(14)->toDateString(),
            'location' => 'Tangga Gedung FIT, Telkom University',
            'cover_image' => 'himadira/teams/kabinet-hero-1.jpg',
            'photos' => [
                'himadira/teams/kabinet-hero-1.jpg',
                'himadira/teams/kabinet-hero-2.jpg',
                'himadira/teams/kabinet-hero-3.jpg',
                'himadira/teams/kabinet-hero-4.jpg',
            ],
            'google_drive_url' => 'https://drive.google.com/drive/folders/1uNn47iMk4WCqtwDzdezdUrLitJql7ySL',
            'photographer' => 'Biro Media Informasi HIMADIRA',
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 1,
        ]);

        Gallery::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $pimpinan->id,
            'title' => 'Dokumentasi Pimpinan dan 3 Biro (Adkeu, Minfo, MO)',
            'slug' => 'dokumentasi-pimpinan-dan-3-biro-resonansi',
            'category' => 'Kabinet',
            'description' => 'Potret kebersamaan jajaran Pimpinan inti bersama Biro Administrasi dan Keuangan (Adkeu), Biro Media Informasi (Minfo), dan Biro Manajerial Organisasi (MO).',
            'event_date' => now()->subDays(13)->toDateString(),
            'location' => 'Fakultas Ilmu Terapan, Telkom University',
            'cover_image' => 'himadira/teams/pimpinan.jpg',
            'photos' => [
                'himadira/teams/pimpinan.jpg',
                'himadira/teams/adkeu.jpg',
                'himadira/teams/minfo.jpg',
                'himadira/teams/mo.jpg',
            ],
            'google_drive_url' => 'https://drive.google.com/drive/folders/1kPwdCVdkqBNBZScLAp2FjnoDeQbicsJl',
            'photographer' => 'Biro Media Informasi HIMADIRA',
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 2,
        ]);

        Gallery::create([
            'cabinet_id' => $cabinet->id,
            'division_id' => $minfo->id,
            'title' => 'Dokumentasi 5 Departemen Kabinet Resonansi',
            'slug' => 'dokumentasi-5-departemen-resonansi',
            'category' => 'Kabinet',
            'description' => 'Potret resmi Departemen Internal, Departemen Eksternal, Departemen Kaderisasi, Departemen PAMB, dan Departemen Ekonomi Kreatif HIMADIRA.',
            'event_date' => now()->subDays(12)->toDateString(),
            'location' => 'Fakultas Ilmu Terapan, Telkom University',
            'cover_image' => 'himadira/teams/eksternal.jpg',
            'photos' => [
                'himadira/teams/internal.jpg',
                'himadira/teams/eksternal.jpg',
                'himadira/teams/kaderisasi.jpg',
                'himadira/teams/pamb.jpg',
                'himadira/teams/ekraf.jpg',
            ],
            'google_drive_url' => 'https://drive.google.com/drive/folders/1kPwdCVdkqBNBZScLAp2FjnoDeQbicsJl',
            'photographer' => 'Biro Media Informasi HIMADIRA',
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 3,
        ]);

        // 16. Pengaturan Resmi HIMADIRA Telkom University (dari Footer PPTX)
        $settings = [
            'org_name' => 'HIMADIRA',
            'org_full_name' => 'Himpunan Mahasiswa D3 RPLA · Telkom University',
            'tagline' => 'Peka Terhadap Aspirasi, Selaras Dalam Gerak, Menghasilkan Dampak Nyata.',
            'about' => 'HIMADIRA (Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi) Telkom University · Kabinet Resonansi hadir sebagai wadah pengembangan akademik, penggerak solidaritas seluruh keluarga mahasiswa D3 RPLA, dan tata kelola organisasi yang adaptif serta berkelanjutan.',
            'address' => 'Gedung Fakultas Ilmu Terapan (FIT), Telkom University, Bandung',
            'email' => 'himadiraofficial@gmail.com',
            'whatsapp' => '6281234567890',
            'instagram' => '@himadiraofficial',
            'youtube' => 'HIMADIRA Telkom University',
            'tiktok' => '@himadiratelu',
        ];

        foreach ($settings as $key => $value) {
            OrganizationSetting::setValue($key, $value);
        }
    }
}
