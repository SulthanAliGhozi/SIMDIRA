<?php

namespace Database\Seeders;

use App\Models\Aspiration;
use App\Models\User;
use Illuminate\Database\Seeder;

class LaporDiraSeeder extends Seeder
{
    public function run(): void
    {
        $responder = User::where('email', 'internal@simdira.test')->first()
            ?? User::where('email', 'admin@simdira.test')->first();

        $students = [
            ['Budi Santoso', 'mahasiswa@simdira.test'],
            ['Nadia Putri Rahmawati', 'nadia.putri@student.telkomuniversity.ac.id'],
            ['Fajar Ramadhan', 'fajar.ramadhan@student.telkomuniversity.ac.id'],
            ['Alya Nurul Azzahra', 'alya.azzahra@student.telkomuniversity.ac.id'],
            ['Dimas Prasetyo', 'dimas.prasetyo@student.telkomuniversity.ac.id'],
            ['Siti Rahma Aulia', 'siti.rahma@student.telkomuniversity.ac.id'],
            ['Rafi Akbar Maulana', 'rafi.maulana@student.telkomuniversity.ac.id'],
            ['Salma Khairunnisa', 'salma.khairunnisa@student.telkomuniversity.ac.id'],
            ['Muhammad Rizki Fadillah', 'rizki.fadillah@student.telkomuniversity.ac.id'],
            ['Tiara Kusuma Dewi', 'tiara.kusuma@student.telkomuniversity.ac.id'],
            ['Bagas Adi Saputra', 'bagas.saputra@student.telkomuniversity.ac.id'],
            ['Intan Permata Sari', 'intan.permata@student.telkomuniversity.ac.id'],
            ['Hafizh Alfarizi', 'hafizh.alfarizi@student.telkomuniversity.ac.id'],
            ['Nabila Syifa Azzahra', 'nabila.syifa@student.telkomuniversity.ac.id'],
            ['Ilham Kurniawan', 'ilham.kurniawan@student.telkomuniversity.ac.id'],
            ['Putri Wulandari', 'putri.wulandari@student.telkomuniversity.ac.id'],
            ['Yoga Pratama Wijaya', 'yoga.wijaya@student.telkomuniversity.ac.id'],
            ['Shinta Maharani', 'shinta.maharani@student.telkomuniversity.ac.id'],
            ['Arif Budiman', 'arif.budiman@student.telkomuniversity.ac.id'],
            ['Dewi Lestari', 'dewi.lestari@student.telkomuniversity.ac.id'],
            ['Reza Pahlevi', 'reza.pahlevi@student.telkomuniversity.ac.id'],
            ['Candra Wijaya', 'candra.wijaya@student.telkomuniversity.ac.id'],
            ['Zahra Aulia Putri', 'zahra.aulia@student.telkomuniversity.ac.id'],
            ['Bayu Setiawan', 'bayu.setiawan@student.telkomuniversity.ac.id'],
            ['Anisa Fitriani', 'anisa.fitriani@student.telkomuniversity.ac.id'],
        ];

        // 100 skenario nyata & bervariasi (Negatif, Positif, Netral across 5 kategori)
        $templates = [
            // === FASILITAS (22 laporan: negatif, netral, positif) ===
            ['Fasilitas', 'Negatif', 'Tinggi', 'Proyektor Ruang Kelas FIT Lt. 2 Buram dan Warna Berubah', 'Saat perkuliahan Pemrograman Berbasis Web 2 di ruang FIT 204, tampilan proyektor sangat buram dan kekuningan sehingga potongan kode di layar sulit dibaca dari bangku tengah ke belakang.'],
            ['Fasilitas', 'Negatif', 'Tinggi', 'Koneksi Wi-Fi Tel-U di Lab RPLA Sering Putus Saat Praktikum', 'Beberapa kali saat praktikum Laravel dan git push di Lab B4 FIT, jaringan Wi-Fi mendadak terputus selama 10-15 menit sehingga mengganggu pengumpulan tugas praktikum.'],
            ['Fasilitas', 'Negatif', 'Tinggi', 'Stop Kontak Meja Baris Belakang Lab Praktikum Rusak', 'Sebanyak 6 titik stop kontak di baris belakang Lab RPLA tidak mengalirkan listrik. Mahasiswa yang membawa laptop pribadi kesulitan saat sesi praktikum 3 jam.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'AC Ruang Kuliah FIT 302 Kurang Dingin Saat Siang Hari', 'Ketika kelas penuh sekitar 45 mahasiswa pada jadwal pukul 12.30-15.30 WIB, suhu ruangan terasa pengap dan AC hanya mengeluarkan angin biasa.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'Kursi di Ruang Kelas FIT 208 Banyak yang Mejanya Longgar', 'Beberapa kursi lipat di ruang 208 papan mejanya miring dan bautnya kendur sehingga kurang nyaman saat digunakan meletakkan laptop untuk coding.'],
            ['Fasilitas', 'Negatif', 'Tinggi', 'PC Lab Basis Data Banyak yang Lambat dan Belum Terinstal MySQL Workbench', 'Pada praktikum Basis Data, sekitar 8 unit komputer lab mengalami freeze dan belum terpasang perangkat lunak pendukung sesuai modul praktikum terbaru.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'Penerangan Koridor Lantai 4 Gedung FIT Redup Saat Sore', 'Setelah pukul 17.30 WIB lampu di ujung lorong lantai 4 sering berkedip dan padam sebagian, cukup gelap bagi mahasiswa yang pulang selesai praktikum sore.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'Dispenser Air Minum Dekat Selasar FIT Sering Kosong', 'Galon air minum isi ulang mahasiswa di lantai 1 sering kosong sejak siang hari dan belum diganti hingga sore.'],
            ['Fasilitas', 'Negatif', 'Tinggi', 'Kran Wudhu Musala Gedung FIT Bocor dan Lantai Licin', 'Dua kran di area wudhu putra musala FIT bocor terus-menerus sehingga membuat lantai licin dan berisiko membuat mahasiswa terpeleset.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'Area Parkir Motor Dekat FIT Padat Saat Jam Pergantian Kelas', 'Penataan parkir motor di sisi selatan FIT sering menumpuk sehingga motor yang masuk pagi kesulitan keluar saat jam istirahat.'],
            ['Fasilitas', 'Negatif', 'Rendah', 'Spidol Papan Tulis dan Penghapus di Ruang 206 Sering Habis', 'Beberapa kali dosen harus menunggu petugas mengambil spidol baru karena spidol di ruang kelas sudah kering sebelum kuliah dimulai.'],
            ['Fasilitas', 'Negatif', 'Tinggi', 'Kabel LAN Komputer Lab Jaringan Banyak yang Klipnya Patah', 'Kabel UTP di beberapa meja Lab Jaringan longgar karena klip RJ45 patah sehingga koneksi internet PC lab sering terputus-putus.'],
            ['Fasilitas', 'Netral', 'Sedang', 'Usulan Penambahan Meja Diskusi di Selasar Gedung FIT', 'Mohon pertimbangan pengadaan 3-4 set meja kerja kolaborasi berstopkontak di selasar lantai 2 agar mahasiswa D3 RPLA bisa mengerjakan tugas kelompok dengan nyaman.'],
            ['Fasilitas', 'Netral', 'Rendah', 'Permintaan Informasi Prosedur Peminjaman Ruang Lab di Luar Jam Kuliah', 'Apakah mahasiswa D3 RPLA bisa meminjam ruang lab pada hari Sabtu untuk latihan lomba Gemastik dan KMIPN? Mohon informasi alur perizinannya.'],
            ['Fasilitas', 'Netral', 'Sedang', 'Saran Penyediaan Loker Penyimpanan Sementara Dekat Lab Praktikum', 'Akan sangat membantu apabila tersedia loker kecil untuk menitipkan tas atau perlengkapan proyek IoT mahasiswa selama jam kuliah.'],
            ['Fasilitas', 'Netral', 'Rendah', 'Usulan Papan Informasi Digital Jadwal Ruang Kelas FIT', 'Jika layar TV di lobi menampilkan jadwal pemakaian ruang kelas dan lab hari itu secara real-time, mahasiswa baru tidak bingung mencari ruang pengganti.'],
            ['Fasilitas', 'Positif', 'Rendah', 'Apresiasi Perbaikan AC di Lab Praktikum RPLA Lt. 3', 'Terima kasih Departemen Internal HIMADIRA atas tindak lanjutnya. AC di Lab Lt. 3 sekarang sudah dingin kembali dan sangat nyaman untuk praktikum PBW2.'],
            ['Fasilitas', 'Positif', 'Rendah', 'Terima Kasih Penambahan Akses Point Wi-Fi di Selasar FIT', 'Sinyal Wi-Fi di area duduk selasar lantai 1 sekarang jauh lebih stabil dibandingkan semester lalu. Sangat membantu saat mengerjakan tugas antar kelas.'],
            ['Fasilitas', 'Positif', 'Rendah', 'Kebersihan Musala dan Toilet Lantai 2 Semakin Terjaga', 'Apresiasi untuk pengelola gedung dan mahasiswa yang menjaga kebersihan musala FIT. Sajadah bersih dan wangi sehingga nyaman beribadah.'],
            ['Fasilitas', 'Positif', 'Rendah', 'PC Baru di Lab Multimedia Sangat Lancar untuk Android Studio', 'Spesifikasi RAM dan SSD di komputer lab sekarang sangat memadai untuk menjalankan emulator Android Studio tanpa lag seperti dulu.'],
            ['Fasilitas', 'Negatif', 'Sedang', 'Pintu Ruang Sekretariat dan Lorong Samping Kurang Rapat', 'Engsel pintu menuju ruang diskusi mahasiswa bunyi keras dan sulit ditutup rapat saat hujan angin.'],
            ['Fasilitas', 'Netral', 'Sedang', 'Usulan Penambahan Rak Helm di Parkiran Dekat Gedung FIT', 'Banyak mahasiswa membawa helm ke dalam kelas karena khawatir hujan di parkiran. Penambahan rak helm beratap akan sangat membantu.'],

            // === AKADEMIK (24 laporan: negatif, netral, positif) ===
            ['Akademik', 'Negatif', 'Tinggi', 'Jadwal Praktikum Pengganti Bentrok dengan Mata Kuliah Wajib', 'Beberapa kelas D3 RPLA mendapatkan jadwal praktikum pengganti yang beririsan dengan jadwal kuliah wajib di hari Kamis siang. Mohon koordinasi dengan tim laboratorium.'],
            ['Akademik', 'Negatif', 'Tinggi', 'Modul Praktikum PBW2 Belum Diperbarui ke Versi Laravel Terbaru', 'Sebagian perintah pada modul praktikum masih menggunakan sintaks Laravel versi lama sehingga banyak mahasiswa kebingungan saat mengikuti langkah praktikum.'],
            ['Akademik', 'Negatif', 'Sedang', 'Durasi Kuis Assessment Terlalu Singkat Dibandingkan Jumlah Soal Coding', 'Pada assessment praktik kemarin, waktu 90 menit dirasa kurang cukup untuk membangun fitur CRUD beserta validasi dan integrasi API dari nol.'],
            ['Akademik', 'Negatif', 'Sedang', 'Pengumuman Nilai Tugas Besar Terlambat Muncul di LMS', 'Hingga menjelang minggu tenang UAS, sebagian nilai tugas mingguan belum dipublikasikan sehingga mahasiswa kesulitan mengevaluasi kekurangan sebelum ujian.'],
            ['Akademik', 'Negatif', 'Tinggi', 'Kurangnya Asisten Praktikum di Kelas Praktikum Sore', 'Pada shift praktikum pukul 15.30 WIB, jumlah asprak yang hadir hanya 2 orang untuk 40 mahasiswa sehingga antrean pengecekan error sangat lama.'],
            ['Akademik', 'Negatif', 'Sedang', 'Informasi Perubahan Jadwal Dosen Pengganti Terlalu Mendadak', 'Beberapa kali informasi kelas pindah ke daring diumumkan 15 menit sebelum kelas dimulai padahal mahasiswa sudah tiba di kampus.'],
            ['Akademik', 'Negatif', 'Sedang', 'Kesulitan Mencari Topik dan Pembimbing Proyek Akhir D3 RPLA', 'Mahasiswa tingkat akhir masih bingung mengenai daftar tema proyek akhir yang masih tersedia serta kuota tiap dosen pembimbing.'],
            ['Akademik', 'Netral', 'Sedang', 'Usulan Sesi Responsi Persiapan Assessment Struktur Data dan PBO', 'Mohon Dept. PAMB mengadakan sesi responsi khusus membahas studi kasus PBO Java dan Struktur Data minimal satu minggu sebelum assessment.'],
            ['Akademik', 'Netral', 'Sedang', 'Permintaan Workshop Persiapan Portofolio GitHub & Deploy Cloud', 'Banyak mahasiswa D3 RPLA sudah punya proyek kuliah bagus tapi belum terbiasa deploy ke VPS/Cloud. Usul diadakan kelas praktik deployment.'],
            ['Akademik', 'Netral', 'Rendah', 'Usulan Bank Soal Latihan Assessment di Portal HIMADIRA', 'Akan sangat membantu bila HIMADIRA menyediakan arsip soal latihan tahun-tahun sebelumnya secara legal untuk bahan belajar mandiri mahasiswa baru.'],
            ['Akademik', 'Netral', 'Sedang', 'Saran Pendampingan Tim Lomba KMIPN dan Gemastik Sejak Awal Semester', 'Supaya persiapan tim RPLA lebih matang, mohon Dept. PAMB membuat grup mentoring bersama alumni atau kakak tingkat pemenang lomba tahun sebelumnya.'],
            ['Akademik', 'Netral', 'Rendah', 'Pertanyaan Konversi Nilai Lomba Nasional ke Mata Kuliah Proyek', 'Mohon informasi syarat dan ketentuan penyetaraan prestasi lomba tingkat nasional terhadap nilai mata kuliah tertentu di Prodi D3 RPLA.'],
            ['Akademik', 'Netral', 'Sedang', 'Usulan Kelas Tambahan UI/UX Figma untuk Mahasiswa Semester 2', 'Mahasiswa semester awal ingin mengenal dasar perancangan antarmuka aplikasi sebelum masuk mata kuliah rekayasa perangkat lunak.'],
            ['Akademik', 'Netral', 'Sedang', 'Saran Sosialisasi Persiapan Magang Industri Sejak Semester 4', 'Mohon diadakan sesi sharing magang bersama tingkat akhir agar mahasiswa semester 4 tahu skill dan berkas apa saja yang perlu disiapkan.'],
            ['Akademik', 'Positif', 'Rendah', 'Apresiasi Program Responsi PBW2 dari Departemen PAMB', 'Sesi responsi kemarin sangat jelas dan langsung praktik studi kasus API + Filament. Nilai assessment kelas kami meningkat drastis, terima kasih PAMB!'],
            ['Akademik', 'Positif', 'Rendah', 'Workshop IoT HIMADIRA Sangat Aplikatif dan Mudah Dipahami', 'Materi integrasi ESP32 ke dashboard web pada Workshop IoT kemarin sangat keren. Pemateri sabar membimbing peserta dari awal sampai alat menyala.'],
            ['Akademik', 'Positif', 'Rendah', 'Terima Kasih Info Lomba Rutin yang Dibagikan Biro Minfo & PAMB', 'Berkat info lomba yang rajin diperbarui, tim kami akhirnya berani mendaftar kompetisi pengembangan web nasional dan lolos babak final.'],
            ['Akademik', 'Positif', 'Rendah', 'Monitoring Asisten Praktikum Membuat Praktikum Lebih Terarah', 'Semester ini asprak jauh lebih responsif dan runtut dalam menjelaskan konsep sebelum sesi live coding dimulai. Pertahankan!'],
            ['Akademik', 'Positif', 'Rendah', 'Sesi Sharing Proyek Akhir Alumni Sangat Membuka Wawasan', 'Penjelasan struktur buku Proyek Akhir dan demo aplikasi dari kakak tingkat membantu kami menghindari kesalahan umum saat sidang nanti.'],
            ['Akademik', 'Negatif', 'Sedang', 'Server Repository Git Kampus Kadang Lambat Saat Jam Sibuk', 'Saat pengumpulan serentak di akhir sesi praktikum, akses server pengumpulan tugas sering mengalami timeout.'],
            ['Akademik', 'Netral', 'Rendah', 'Usulan Study Club Mobile Flutter & Kotlin di Akhir Pekan', 'Banyak teman angkatan 2025 yang tertarik belajar pengembangan aplikasi Android sejak dini di luar jam kelas reguler.'],
            ['Akademik', 'Positif', 'Rendah', 'Apresiasi Dosen & HIMADIRA atas Dukungan Pameran EXODIRA', 'Pameran karya Dira Berkarya di EXODIRA memotivasi kami merapikan proyek aplikasi mata kuliah hingga layak dipresentasikan ke industri.'],
            ['Akademik', 'Negatif', 'Sedang', 'Kurangnya Sosialisasi Jadwal Pengambilan Sertifikasi Kompetensi', 'Beberapa mahasiswa baru mengetahui jadwal sertifikasi BNSP menjelang penutupan pendaftaran sehingga tidak sempat menyiapkan berkas.'],
            ['Akademik', 'Positif', 'Rendah', 'Responsi Basis Data Membantu Memahami Normalisasi dan Query Join', 'Penjelasan studi kasus ERD dan query SQL dari tutor sebaya sangat santai tapi langsung masuk ke logika pemrograman.'],

            // === KEMAHASISWAAN (20 laporan: negatif, netral, positif) ===
            ['Kemahasiswaan', 'Negatif', 'Tinggi', 'Informasi Beasiswa Internal Kurang Merata ke Mahasiswa Semester 2', 'Banyak mahasiswa baru belum mengetahui syarat dan tenggat pengajuan beasiswa potongan BPP karena informasinya hanya tersebar di beberapa grup kelas.'],
            ['Kemahasiswaan', 'Negatif', 'Sedang', 'Proses Pencairan Dana Delegasi Lomba Eksternal Cukup Lama', 'Tim yang sudah mengikuti lomba di luar kota menunggu pencairan reimbursement hampir dua bulan. Mohon bantuan advokasi alur pengajuannya.'],
            ['Kemahasiswaan', 'Negatif', 'Sedang', 'Antrean Pengurusan Surat Keterangan Aktif Kuliah di Layanan FIT Panjang', 'Saat periode pendaftaran beasiswa, antrean pengesahan berkas kemahasiswaan memakan waktu lama. Mohon dorongan digitalisasi layanan berkas.'],
            ['Kemahasiswaan', 'Negatif', 'Tinggi', 'Kejelasan Mekanisme Pengajuan Keringanan Cicilan BPP', 'Beberapa mahasiswa yang mengalami kendala ekonomi keluarga membutuhkan panduan jelas mengenai berkas pengajuan cicilan BPP sebelum masa registrasi ditutup.'],
            ['Kemahasiswaan', 'Negatif', 'Sedang', 'Jadwal Acara Kemahasiswaan Fakultas Terkadang Bentrok dengan Ujian Praktikum', 'Mohon HIMADIRA mengomunikasikan kalender ujian D3 RPLA ke BEM FIT agar agenda kemahasiswaan tidak berbenturan dengan jadwal assessment.'],
            ['Kemahasiswaan', 'Netral', 'Sedang', 'Usulan Kegiatan Bina Desa Berbasis Literasi Digital untuk UMKM Sekitar', 'Program Bina Desa dan PPK Ormawa akan sangat berdampak bila membantu UMKM sekitar Bojongsoang membuat katalog digital dan pencatatan keuangan sederhana.'],
            ['Kemahasiswaan', 'Netral', 'Rendah', 'Saran Menambah Cabang Olahraga Futsal Putri dan Badminton di DIFERA', 'Pada DIFERA dan Funmatch mendatang, mohon dibuka juga kategori olahraga untuk mahasiswi RPLA agar partisipasinya semakin meriah.'],
            ['Kemahasiswaan', 'Netral', 'Sedang', 'Permintaan Daftar Kontak Resmi Layanan Konseling Mahasiswa', 'Mohon HIMADIRA mempublikasikan informasi layanan konseling psikologis kampus bagi mahasiswa yang mengalami burnout akademik.'],
            ['Kemahasiswaan', 'Netral', 'Rendah', 'Usulan Kunjungan Industri ke Perusahaan Software House di Bandung & Jakarta', 'Mahasiswa sangat antusias dengan Kunjungan Industri. Usul agar perusahaan mitra yang dikunjungi relevan dengan stack web dan mobile D3 RPLA.'],
            ['Kemahasiswaan', 'Netral', 'Sedang', 'Saran Dokumentasi Prestasi Mahasiswa RPLA Lebih Rutin di Dira Proud', 'Masih ada beberapa teman yang menang lomba desain dan hackathon tapi belum tahu cara mengajukan publikasi ke kanal Dira Proud.'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Welcoming Party & Kaderisasi ONION Berjalan Sangat Ramah dan Edukatif', 'Sebagai mahasiswa baru, kegiatan ONION kemarin jauh dari kesan senioritas berlebihan dan benar-benar bikin kami akrab satu angkatan.'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Apresiasi Keterbukaan Kepanitiaan Kunjungan Industri untuk Non-Pengurus', 'Senang sekali mahasiswa non-pengurus diberi kesempatan ikut panitia Kunjungan Industri lewat SIMDIRA. Jadi bisa belajar manajemen event!'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Diesnatalis D3 RPLA Tahun Ini Meriah dan Mengundang Alumni', 'Sesi temu alumni pada Diesnatalis memberikan gambaran nyata dunia kerja lulusan D3 RPLA. Keren sekali acaranya!'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Funmatch & DIFERA Berhasil Menyatukan Angkatan 2023, 2024, dan 2025', 'Suasana sportif dan seru saat pertandingan futsal serta e-sport kemarin membuat solidaritas keluarga besar D3 RPLA makin terasa.'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Terima Kasih Advokasi Cepat Departemen Internal soal Jadwal Registrasi', 'Penjelasan alur registrasi KRS dan dispensasi dari HIMADIRA sangat membantu mahasiswa yang sempat terkendala sistem.'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Program Dira Mengabdi Memberikan Pengalaman Sosial yang Berkesan', 'Kegiatan berbagi dan mengajar komputer dasar bersama anak-anak sekitar kampus kemarin sangat menyentuh dan tertata rapi.'],
            ['Kemahasiswaan', 'Negatif', 'Sedang', 'Kurangnya Informasi Tentang Kuota TAK Minimal Sebelum Kelulusan', 'Sebagian mahasiswa semester 4 baru menyadari syarat poin TAK untuk sidang Proyek Akhir. Mohon dibuatkan infografis panduan TAK.'],
            ['Kemahasiswaan', 'Netral', 'Rendah', 'Usulan Malam Keakraban Lintas Angkatan di Awal Semester Genap', 'Akan seru jika diadakan sesi santai ngobrol teknologi dan games lintas angkatan di aula FIT agar komunikasi maba dan senior makin cair.'],
            ['Kemahasiswaan', 'Positif', 'Rendah', 'Studi Banding Antar Himpunan IT Membawa Banyak Ide Proker Baru', 'Rangkuman hasil studi banding yang dibagikan ke mahasiswa menunjukkan banyak inovasi tata kelola himpunan yang positif.'],
            ['Kemahasiswaan', 'Netral', 'Sedang', 'Usulan Bursa Kerja Mini & Review CV Khusus Mahasiswa Tingkat Akhir', 'Menjelang lulus D3 RPLA, mahasiswa sangat membutuhkan sesi bedah CV dan simulasi wawancara teknis bersama praktisi HR IT.'],

            // === INTERNAL HIMPUNAN (20 laporan: negatif, netral, positif) ===
            ['Internal Himpunan', 'Negatif', 'Tinggi', 'Respons Persetujuan Peminjaman Inventaris Kadang Melewati 24 Jam', 'Saat kelompok kami membutuhkan proyektor untuk presentasi esok pagi, status pengajuan inventaris masih pending hingga malam hari. Mohon percepatan verifikasi Dept. Ekraf.'],
            ['Internal Himpunan', 'Negatif', 'Sedang', 'Kabel HDMI pada Proyektor Inventaris BRG-001 Kadang Kendor', 'Saat meminjam proyektor himpunan kemarin, kabel HDMI bawaan harus diganjal agar gambar tidak berkedip. Sebaiknya segera diganti kabel baru.'],
            ['Internal Himpunan', 'Negatif', 'Sedang', 'Publikasi Poster Event Terkadang Baru Keluar H-3 Acara', 'Beberapa mahasiswa ingin ikut workshop tetapi terlambat tahu karena pengumuman di media sosial baru naik tiga hari sebelum pelaksanaan.'],
            ['Internal Himpunan', 'Negatif', 'Tinggi', 'Baterai Handy Talky (HT) Inventaris Cepat Habis Saat Acara Full Day', 'Ketika dipakai panitia lapangan dari pagi sampai sore, 2 unit HT hanya bertahan sekitar 3 jam. Perlu pengecekan baterai cadangan.'],
            ['Internal Himpunan', 'Negatif', 'Sedang', 'Stok Ukuran XL dan XXL di Dira Store Sering Cepat Habis', 'Saat ingin memesan korsa/merchandise HIMADIRA di Dira Store, pilihan ukuran besar cepat kosong dan waktu pre-order cukup lama.'],
            ['Internal Himpunan', 'Negatif', 'Sedang', 'Kurangnya Sosialisasi Fitur Cek Kalender Proker ke Ketua Kelas', 'Masih banyak mahasiswa yang belum tahu jadwal lengkap proker HIMADIRA bisa dilihat di kalender SIMDIRA sehingga sering menanyakan tanggal acara secara manual.'],
            ['Internal Himpunan', 'Netral', 'Sedang', 'Usulan Publikasi Ringkasan Laporan Keuangan Berkala di Portal', 'Sebagai bentuk transparansi organisasi, sangat bagus apabila ringkasan arus kas besar per triwulan ditampilkan juga informasinya kepada keluarga mahasiswa.'],
            ['Internal Himpunan', 'Netral', 'Rendah', 'Saran Tambah Variasi Stiker dan Lanyard RPLA di Dira Store', 'Desain merchandise Kabinet Resonansi sudah keren. Usul ditambah lanyard ID card bertema D3 RPLA dan stiker laptop programmer.'],
            ['Internal Himpunan', 'Netral', 'Sedang', 'Usulan Pembukaan Feedback Pasca Setiap Program Kerja Selesai', 'Setelah tiap proker besar selesai, mohon disediakan kuesioner evaluasi singkat agar panitia berikutnya bisa meningkatkan kualitas acara.'],
            ['Internal Himpunan', 'Netral', 'Rendah', 'Pertanyaan Jadwal Piket Sekretariat HIMADIRA untuk Pengambilan Barang', 'Jam berapa saja pengurus Dept. Ekraf standby di sekretariat agar peminjam inventaris tahu waktu terbaik mengambil dan mengembalikan barang?'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Sistem SIMDIRA Membuat Pendaftaran Event dan E-Tiket Jadi Super Praktis', 'Tidak perlu lagi isi Google Form berulang lalu menunggu konfirmasi manual. Daftar di SIMDIRA langsung dapat E-Tiket QR Code dan bayar via Midtrans!'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Fitur Anti-Bentrok Kalender Biro MO Sangat Membantu Koordinasi Proker', 'Sekarang jadwal proker antar departemen tertata rapi dan tidak lagi menabrak minggu UTS/UAS karena ada penguncian Blackout Date.'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Pelayanan Peminjaman Inventaris Ekraf Makin Rapi dengan Bukti PDF', 'Adanya kode tracking INV dan cetak surat bukti peminjaman PDF bikin urusan logistik acara kami jauh lebih tertib dan jelas.'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Desain Feed Instagram & Publikasi Biro Minfo Kabinet Resonansi Keren', 'Visual identitas biru HIMADIRA dan aksen Resonansi terlihat sangat profesional dan konsisten di semua poster kegiatan.'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Chatbot AI SIMDIRA Sangat Membantu Cek Stok Barang dan Jadwal Proker', 'Tengah malam mau cek stok proyektor dan jadwal event terdekat tinggal tanya chatbot SIMDIRA langsung dijawab akurat!'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Layanan Lapor Dira Anonim Bikin Mahasiswa Berani Menyampaikan Masukan', 'Adanya fitur anonim dan pelacakan kode tiket ASP membuat kami yakin aspirasi benar-benar dibaca dan ditindaklanjuti.'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Galeri Dokumentasi 1 Periode di SIMDIRA Memudahkan Cari Foto Kegiatan', 'Tidak perlu scroll jauh-jauh di grup chat buat cari link dokumentasi, semua album sudah dikelompokkan rapi di menu Galeri.'],
            ['Internal Himpunan', 'Negatif', 'Sedang', 'Keterlambatan Pengumuman Hasil Wawancara Oprec Panitia', 'Mohon jadwal pengumuman seleksi Oprec kepanitiaan diinformasikan tepat waktu sesuai tanggal yang tercantum agar peserta bisa mengatur jadwal.'],
            ['Internal Himpunan', 'Netral', 'Rendah', 'Saran Integrasi Jadwal Pengambilan Merchandise Dira Store di Portal', 'Jika status pre-order Dira Store juga bisa dipantau di portal, pemesan tidak perlu bolak-balik menanyakan progres produksi.'],
            ['Internal Himpunan', 'Positif', 'Rendah', 'Pengurus Kabinet Resonansi Ramah dan Terbuka Terhadap Kritik', 'Saat kami menyampaikan masukan terkait teknis acara kemarin, panitia langsung menerima dengan baik dan memperbaikinya di hari pelaksanaan.'],

            // === UMUM (14 laporan: negatif, netral, positif) ===
            ['Umum', 'Negatif', 'Sedang', 'Sampah Gelas Plastik Sering Menumpuk di Dekat Kursi Selasar Sore Hari', 'Beberapa mahasiswa masih meninggalkan gelas minuman di meja selasar setelah kelas berakhir. Perlu imbauan bersama dan penambahan tempat sampah terpilah.'],
            ['Umum', 'Negatif', 'Tinggi', 'Genangan Air di Jalan Setapak Menuju Gedung FIT Saat Hujan Deras', 'Saluran air di sisi jalur pejalan kaki menuju pintu timur FIT sering tersumbat sehingga air menggenang cukup dalam ketika hujan deras sore hari.'],
            ['Umum', 'Negatif', 'Sedang', 'Antrean Kantin FIT Sangat Padat pada Jam Istirahat 12.00 WIB', 'Waktu istirahat antar kelas hanya 30-60 menit namun antrean kantin sering sangat panjang sehingga beberapa mahasiswa terlambat masuk kelas siang.'],
            ['Umum', 'Negatif', 'Sedang', 'Kurangnya Penunjuk Arah Ruang Lab bagi Mahasiswa Baru di Gedung FIT', 'Pada pekan pertama kuliah, banyak mahasiswa baru tersesat mencari ruang lab di lantai 3 dan 4 karena papan petunjuk ruangan di dekat tangga kurang terlihat.'],
            ['Umum', 'Negatif', 'Tinggi', 'Lampu Penerangan Jalur Parkir Belakang FIT Mati Total', 'Bagi mahasiswa yang baru pulang rapat himpunan pukul 20.00 WIB, jalur menuju parkiran belakang cukup gelap dan rawan. Mohon diteruskan ke bagian keamanan kampus.'],
            ['Umum', 'Netral', 'Rendah', 'Usulan Kolaborasi Seminar Teknologi Bersama Himpunan Prodi Lain di FIT', 'Kolaborasi lintas himpunan di Fakultas Ilmu Terapan akan memperluas jejaring mahasiswa D3 RPLA dengan teman-teman dari D3 SI dan D3 TK.'],
            ['Umum', 'Netral', 'Rendah', 'Saran Pembuatan Grup Komunitas Open Source Mahasiswa RPLA', 'Akan menarik bila ada wadah kontribusi proyek open source bersama antar mahasiswa dan alumni D3 RPLA untuk membangun portofolio bersama.'],
            ['Umum', 'Netral', 'Sedang', 'Usulan Kampanye Bawa Tumbler di Lingkungan Gedung FIT', 'Untuk mengurangi sampah botol plastik saat acara seminar dan rapat, HIMADIRA bisa mengampanyekan gerakan bawa tumbler pribadi.'],
            ['Umum', 'Netral', 'Rendah', 'Permintaan Peta Denah Ruangan FIT Versi Digital di Portal SIMDIRA', 'Denah ruang kelas, lab, musala, dan ruang dosen FIT dalam bentuk gambar ringkas di web akan sangat membantu mahasiswa baru.'],
            ['Umum', 'Positif', 'Rendah', 'Suasana Kekeluargaan Mahasiswa D3 RPLA Terasa Sangat Hangat', 'Sebagai perantau, lingkungan pertemanan di D3 RPLA dan kegiatan HIMADIRA membuat proses adaptasi kuliah di Telkom University jauh lebih menyenangkan.'],
            ['Umum', 'Positif', 'Rendah', 'Apresiasi Satpam dan Petugas Kebersihan Gedung FIT yang Selalu Sigap', 'Petugas kebersihan dan keamanan di gedung FIT selalu ramah membantu mahasiswa saat kami mengadakan kegiatan hingga malam hari.'],
            ['Umum', 'Positif', 'Rendah', 'Lingkungan Kampus yang Asri Mendukung Diskusi Kelompok di Luar Kelas', 'Area taman dan selasar terbuka sekitar FIT sangat nyaman dipakai brainstorming ide proyek akhir bersama tim.'],
            ['Umum', 'Negatif', 'Rendah', 'Kucing Kampus Sering Masuk Ruang Kelas Lantai 1 Saat Pintu Terbuka', 'Lucu sih, tapi kadang mengganggu konsentrasi saat ujian berlangsung. Mohon pintu kelas lantai 1 dibiasakan ditutup kembali setelah masuk.'],
            ['Umum', 'Positif', 'Rendah', 'Terima Kasih HIMADIRA Selalu Menjadi Jembatan Suara Mahasiswa RPLA', 'Semoga semangat Kabinet Resonansi yang peka terhadap aspirasi dan menghasilkan dampak nyata terus terjaga hingga akhir periode kepengurusan!'],
        ];

        $responsesByCategory = [
            'Fasilitas' => [
                'resolved' => 'Terima kasih atas laporannya. Departemen Internal telah berkoordinasi dengan pengelola sarana prasarana FIT dan perbaikan telah selesai dilaksanakan pada minggu ini.',
                'escalated' => 'Laporan telah direkap beserta bukti kondisi lapangan dan diteruskan secara resmi oleh Departemen Internal ke bagian Logistik & Sarpras Fakultas Ilmu Terapan.',
                'reviewed' => 'Terima kasih atas masukannya. Tim Departemen Internal sedang melakukan pengecekan lokasi untuk melengkapi dokumen pengajuan ke pihak fakultas.',
            ],
            'Akademik' => [
                'resolved' => 'Aspirasi telah ditindaklanjuti bersama Kaprodi D3 RPLA dan Dept. PAMB. Penyesuaian jadwal/program pendampingan belajar telah dipublikasikan melalui kanal resmi HIMADIRA.',
                'escalated' => 'Masukan akademik ini telah dirangkum oleh Departemen Internal dan disampaikan dalam forum audiensi bersama Kaprodi serta koordinator praktikum D3 RPLA.',
                'reviewed' => 'Laporan diterima dengan baik. Departemen Internal bersama Departemen PAMB sedang menghimpun data pendukung dari perwakilan tiap kelas.',
            ],
            'Kemahasiswaan' => [
                'resolved' => 'Terima kasih atas partisipasinya! Informasi resmi dan tindak lanjut program kemahasiswaan terkait telah diumumkan melalui media sosial HIMADIRA dan Portal SIMDIRA.',
                'escalated' => 'Aspirasi telah diteruskan ke Layanan Kemahasiswaan FIT Telkom University untuk mendapatkan kejelasan prosedur dan dukungan lebih lanjut.',
                'reviewed' => 'Usulan telah dicatat dalam rapat koordinasi Departemen Internal dan akan dibahas bersama biro/departemen pelaksana terkait.',
            ],
            'Internal Himpunan' => [
                'resolved' => 'Terima kasih atas masukan konstruktifnya. Biro/Departemen terkait telah melakukan evaluasi SOP dan perbaikan layanan sudah diterapkan mulai pekan ini.',
                'escalated' => 'Masukan ini telah dibawa ke Rapat Pleno Kabinet Resonansi bersama Pimpinan dan Biro MO untuk evaluasi tata kelola internal.',
                'reviewed' => 'Terima kasih! Masukan Anda telah kami teruskan ke Kepala Biro/Ketua Departemen terkait untuk ditindaklanjuti.',
            ],
            'Umum' => [
                'resolved' => 'Terima kasih atas kepeduliannya terhadap lingkungan kampus FIT. Langkah tindak lanjut dan sosialisasi bersama telah dijalankan.',
                'escalated' => 'Aspirasi telah kami teruskan secara tertulis ke pengelola gedung FIT dan unit layanan kampus Telkom University.',
                'reviewed' => 'Laporan telah diterima Departemen Internal dan sedang dikaji bersama perwakilan mahasiswa D3 RPLA.',
            ],
        ];

        $positiveReply = 'Terima kasih banyak atas apresiasi dan dukungan positifnya! Masukan ini menjadi penyemangat seluruh pengurus HIMADIRA Kabinet Resonansi untuk terus memberikan layanan terbaik bagi keluarga mahasiswa D3 RPLA.';

        $statusCycle = ['resolved', 'resolved', 'escalated', 'reviewed', 'received', 'resolved', 'escalated', 'reviewed', 'resolved', 'received'];

        foreach ($templates as $idx => $tpl) {
            [$category, $sentiment, $urgency, $title, $content] = $tpl;
            $num = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            $ticketCode = "ASP-2026-LD{$num}";

            if (Aspiration::where('ticket_code', $ticketCode)->exists()) {
                continue;
            }

            // Pastikan 3 laporan terhubung ke akun demo mahasiswa@simdira.test (Budi Santoso) agar langsung tampil di /profil
            if (in_array($idx, [0, 14, 70], true)) {
                $studentName = 'Budi Santoso (Mahasiswa RPLA)';
                $studentEmail = 'mahasiswa@simdira.test';
                $isAnonymous = false;
            } else {
                $st = $students[($idx + 1) % count($students)];
                $isAnonymous = ($sentiment === 'Negatif' && $idx % 3 === 0) || ($idx % 7 === 0);
                $studentName = $isAnonymous ? null : $st[0];
                $studentEmail = $st[1];
            }

            $status = $sentiment === 'Positif'
                ? ($idx % 4 === 0 ? 'reviewed' : 'resolved')
                : $statusCycle[$idx % count($statusCycle)];

            $daysAgo = max(1, 102 - $idx);
            $createdAt = now()->subDays($daysAgo)->setTime(8 + ($idx % 12), ($idx * 7) % 60);

            $officialResponse = null;
            $respondedBy = null;
            $respondedAt = null;

            if ($status !== 'received') {
                if ($sentiment === 'Positif') {
                    $officialResponse = $positiveReply;
                } else {
                    $officialResponse = $responsesByCategory[$category][$status]
                        ?? 'Laporan telah diterima dan sedang ditindaklanjuti oleh Departemen Internal HIMADIRA.';
                }
                $respondedBy = $responder?->id;
                $respondedAt = (clone $createdAt)->addHours(6 + ($idx % 36));
            }

            $asp = new Aspiration([
                'ticket_code' => $ticketCode,
                'sender_name' => $studentName,
                'sender_email' => $studentEmail,
                'is_anonymous' => $isAnonymous,
                'title' => $title,
                'content' => $content,
                'ai_category' => $category,
                'ai_sentiment' => $sentiment,
                'ai_urgency' => $urgency,
                'status' => $status,
                'official_response' => $officialResponse,
                'responded_by' => $respondedBy,
                'responded_at' => $respondedAt,
            ]);
            $asp->created_at = $createdAt;
            $asp->updated_at = $respondedAt ?? $createdAt;
            $asp->saveQuietly();
        }
    }
}
