# Product Requirements Document (PRD)
# SIMDIRA — Sistem Informasi Manajemen HIMADIRA

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Proyek / Kelompok** | **SIMDIRA** (*Sistem Informasi Manajemen HIMADIRA*) |
| **Studi Kasus** | Himpunan Mahasiswa (HIMADIRA) |
| **Mata Kuliah** | Tugas Besar Pemrograman Berbasis Web (PBW) |
| **Versi Dokumen** | 1.0 |
| **Tanggal** | 9 Desember 2026 |
| **Stack Utama** | Laravel, Filament v3 (+ Plugins), Livewire, Tailwind CSS, MySQL/PostgreSQL, RabbitMQ/Redis Queue |
| **API Eksternal** | Google Calendar API, Midtrans Payment Gateway API (Sandbox), Brevo Email API |
| **Layanan AI** | Google Gemini API (Chatbot Real-Time & AI Productivity Tools) |

---

## 1. Ringkasan Eksekutif

### 1.1 Latar Belakang
Pengelolaan operasional di lingkungan himpunan mahasiswa (HIMADIRA) umumnya masih tersebar di berbagai alat terpisah seperti spreadsheet manual, grup chat, dan Google Form. Hal ini menimbulkan beberapa kendala utama:
1. **Bentrok Jadwal Kegiatan:** Antar-divisi sering mengajukan program kerja atau rapat di tanggal dan jam yang sama, atau berbenturan dengan jadwal akademik (UTS/UAS).
2. **Transparansi & Pencatatan Keuangan:** Rekap arus kas, bukti nota, pembayaran HTM event, dan iuran kas bulanan pengurus sering terlambat dicatat dan rawan selisih.
3. **Kehilangan & Ketidaktertiban Inventaris:** Peminjaman aset sekretariat (proyektor, mic, HT, tenda) sulit dilacak ketersediaannya maupun jadwal pengembaliannya.
4. **Administrasi & Estafet Kabinet:** Penomoran surat sering dobel/salah format, arsip Proposal/LPJ mudah hilang saat pergantian kabinet, dan evaluasi keaktifan rapat pengurus belum terukur otomatis.
5. **Layanan Informasi Mahasiswa Lambat:** Mahasiswa harus bertanya berulang kali kepada pengurus mengenai jadwal event, ketersediaan alat, status Oprec, maupun tindak lanjut aspirasi.

### 1.2 Solusi yang Ditawarkan
**SIMDIRA** adalah platform manajemen organisasi himpunan mahasiswa terintegrasi berbasis web yang menggabungkan:
* **Panel Pengurus Berbasis Filament v3 & Plugins** untuk operasional internal yang cepat, terstruktur, dan aman dengan Multi-Role (RBAC) serta Audit Log.
* **Master Kalender Kabinet Anti-Bentrok** dengan sistem *Tag Prioritas*, *Full Day Lock*, dan *Blackout Date*.
* **Portal Publik Mahasiswa** untuk akses transparan jadwal proker, pendaftaran event online, peminjaman inventaris, Oprec, dan kotak aspirasi.
* **Arsitektur Event-Driven (Message Broker)** untuk pemrosesan *asynchronous* (sinkronisasi kalender, email notifikasi, webhook pembayaran, generate PDF/QR, dan analisis AI).
* **Integrasi API Eksternal & Google Gemini AI** untuk otomatisasi jadwal (Google Calendar), pembayaran (Midtrans), notifikasi (Brevo Email API), dan layanan Chatbot Asisten HIMADIRA berbasis data *real-time*.

---

## 2. Arsitektur Sistem & Tech Stack

### 2.1 Teknologi & Plugins
| Lapisan | Teknologi / Package | Kegunaan |
| :--- | :--- | :--- |
| **Framework Utama** | Laravel 11/12 (PHP 8.2+) | Backend, Routing, ORM (Eloquent), Events & Queue |
| **Admin Panel** | Filament v3 | Panel pengurus, CRUD, Widgets, Relation Managers, Custom Actions |
| **Filament Plugins** | `bezhansalleh/filament-shield` | Manajemen Role & Permission granular (RBAC) |
| **Filament Plugins** | `saade/filament-fullcalendar` | Master Kalender Kabinet visual interaktif |
| **Filament Plugins** | `spatie/laravel-activitylog` | Audit Log / pencatatan riwayat aktivitas sistem |
| **Frontend Publik** | Laravel Blade + Livewire + Tailwind CSS | Portal publik mahasiswa yang responsif & interaktif |
| **Dokumen & QR** | `barryvdh/laravel-dompdf`, `simplesoftwareio/simple-qrcode` | Export PDF (Laporan Keuangan, Bukti Pinjam, Daftar Hadir) & QR Code |
| **Database** | MySQL / PostgreSQL | Penyimpanan data relasional |
| **Message Broker** | RabbitMQ *(atau Redis Queue)* | Pemrosesan *event-driven* secara *asynchronous* |
| **API Eksternal** | Google Calendar API | Sinkronisasi otomatis jadwal Proker & Rapat ke Google Calendar |
| **API Eksternal** | Midtrans API (Sandbox) | Pembayaran HTM Event & Iuran Kas Bulanan (QRIS/VA + Webhook) |
| **API Eksternal** | Brevo Email API | Pengiriman email notifikasi & E-Tiket otomatis tanpa server SMTP sendiri |
| **Layanan AI** | Google Gemini API | Chatbot real-time (Tool Calling), perangkum notulensi, analisis aspirasi, & draft generator |
| **Kontak Manual** | Direct Link WhatsApp (`wa.me`) | Tombol buka chat WA langsung ke nomor tujuan dengan template teks (tanpa API WA) |

### 2.2 Diagram Arsitektur Sistem

```mermaid
flowchart TB
    subgraph Client["Pengguna"]
        U1["Pengurus HIMADIRA<br/>(Panel Filament)"]
        U2["Mahasiswa / Publik<br/>(Portal Frontend)"]
    end

    subgraph App["Aplikasi SIMDIRA (Laravel)"]
        FIL["Filament v3 Admin Panel<br/>(Shield, FullCalendar, ActivityLog)"]
        PUB["Portal Publik<br/>(Blade + Livewire + Chatbot UI)"]
        SVC["Domain Services<br/>(Anti-Bentrok, Auto-Stok, Auto-Surat, AI Tools)"]
        EVT["Laravel Events & Dispatcher"]
        DB[("Database Relasional<br/>(MySQL / PostgreSQL)")]
    end

    subgraph Broker["Event-Driven Layer"]
        MQ["Message Broker<br/>(RabbitMQ / Redis Queue)"]
        WRK["Laravel Queue Workers"]
    end

    subgraph External["API Eksternal & Layanan AI"]
        GCAL["Google Calendar API"]
        MID["Midtrans Sandbox API<br/>(+ Webhook)"]
        BREVO["Brevo Email API"]
        GEMINI["Google Gemini API"]
    end

    U1 --> FIL
    U2 --> PUB
    FIL --> SVC
    PUB --> SVC
    SVC --> DB
    SVC --> EVT
    EVT --> MQ
    MQ --> WRK

    WRK --> GCAL
    WRK --> BREVO
    WRK --> GEMINI
    SVC <--> MID
    MID -- "Payment Webhook" --> EVT
    SVC <--> GEMINI
```

---

## 3. Aktor & Hak Akses (RBAC)

Pengelolaan hak akses diterapkan menggunakan `bezhansalleh/filament-shield` berbasis Spatie Permission:

| Role | Deskripsi | Hak Akses Utama |
| :--- | :--- | :--- |
| **Ketua / Wakil (Super Admin / BPH)** | Pimpinan tertinggi kabinet | Akses penuh seluruh modul, **Approve/Reject Proker & Anggaran**, kelola Periode Kabinet, Role & Permission, dan melihat Audit Log. |
| **Bendahara** | Pengelola keuangan himpunan | Kelola Arus Kas (masuk/keluar + nota), Monitoring & Approval Iuran Kas Bulanan, verifikasi pembayaran, dan Export Laporan Keuangan PDF. |
| **Sekretaris / Logistik** | Administrasi & aset sekretariat | Kelola Master Kalender & *Blackout Date*, Rapat & Presensi/Notulensi, E-Persuratan (auto nomor), Brankas Arsip, Data Inventaris, dan Approval Peminjaman Barang. |
| **Kepala Divisi (Kadiv)** | Koordinator program kerja divisi | Mengajukan Proker & jadwal divisinya, melihat daftar pendaftar event & melakukan check-in peserta, serta melihat realisasi anggaran proker divisinya. |
| **Kominfo / PSDM** | Publikasi, Oprec, & Keaktifan | Kelola Berita & Dokumentasi Portal Publik, Profil Himpunan, Open Recruitment (seleksi & wawancara), Kotak Aspirasi, dan Rekap Keaktifan Pengurus. |
| **Pengurus / Anggota** | Anggota kabinet aktif | Melihat kalender kabinet, melakukan presensi rapat, membayar/upload bukti iuran kas bulanan pribadi, dan mengakses arsip kabinet. |
| **Mahasiswa / Publik** | Pengunjung portal (tanpa login) | Melihat profil/berita/kalender publik, mendaftar event & bayar HTM, mengajukan & melacak peminjaman inventaris, daftar Oprec & cek kelulusan, kirim & lacak aspirasi (termasuk anonim), serta menggunakan Chatbot AI. |

---

## 4. Spesifikasi Fungsional — Poin A: Panel Pengurus (Filament)

### Modul 1: Dashboard & Manajemen Organisasi
* **Dashboard Widgets:**
  * *Stats Overview:* Total Saldo Kas Saat Ini, Proker Aktif, Total Pendaftar Event, Inventaris Sedang Dipinjam, dan Aspirasi Belum Ditindaklanjuti.
  * *Chart Widget:* Grafik garis/batang perbandingan Pemasukan vs Pengeluaran per bulan pada kabinet aktif.
  * *Table Widgets:* Agenda Terdekat (7 hari ke depan) & Peringatan Inventaris Melewati Batas Kembali (*Overdue*).
* **Manajemen Periode Kabinet (`CabinetResource`):** Membuat periode kabinet (nama, tanggal mulai, tanggal selesai, toggle `is_active`). Hanya 1 kabinet yang aktif pada satu waktu.
* **Manajemen Divisi (`DivisionResource`):** CRUD data divisi dan deskripsi.
* **Manajemen Pengurus (`UserResource`):** CRUD pengurus lengkap dengan NIM, divisi, jabatan, nomor WA, status aktif, dan informasi ringkas persentase keaktifan rapat.

### Modul 2: Master Kalender Kabinet & Validasi Anti-Bentrok Jadwal
* **Halaman Master Kalender (`CalendarPage` — `saade/filament-fullcalendar`):**
  * Menampilkan seluruh Proker, Rapat, dan *Blackout Date* selama periode kabinet aktif dengan kode warna sesuai *Tag*.
  * Klik tanggal kosong dapat langsung membuka modal/form pengajuan kegiatan; klik item kalender membuka detail kegiatan.
* **Tag & Prioritas Jadwal (`ScheduleTagResource`):**
  * Pengaturan jenis tag beserta kode warna HEX dan flag `is_full_day_lock` / `is_blackout`:
    * 🔴 **Proker Besar (`Full Day Lock`)**: Mengunci 1 hari penuh (00:00–23:59), tidak ada kegiatan lain diperbolehkan di tanggal tersebut.
    * 🔵 **Kegiatan Divisi (`Time Slot Lock`)**: Mengunci rentang jam tertentu saja; kegiatan lain di hari yang sama diperbolehkan selama jam tidak bertabrakan.
    * 🟡 **Rapat Internal**: Mengunci rentang jam rapat.
    * ⚫ **Blackout Date (UTS / UAS / Libur Nasional)**: Memblokir rentang tanggal agar tidak bisa diisi kegiatan apapun.
* **Aturan Validasi Anti-Bentrok Otomatis (`ScheduleConflictService`):**
  * Dijalankan setiap kali Proker atau Rapat dibuat/diubah:
    1. Tanggal kegiatan wajib berada di dalam rentang `start_date` – `end_date` kabinet aktif.
    2. Jika tanggal menyentuh *Blackout Date*, sistem menolak dan menyebutkan nama blokirnya (misal: *"Minggu UAS"*).
    3. Jika di tanggal yang sama sudah ada kegiatan berstatus `pending`/`approved` dengan `is_full_day = true`, atau kegiatan baru bersifat `is_full_day = true` sementara di tanggal itu sudah ada jadwal lain, sistem menolak otomatis.
    4. Jika terjadi irisan waktu (`start_at_baru < end_at_lama AND end_at_baru > start_at_lama`), sistem menolak dan menampilkan detail bentrok: nama acara, divisi, serta tanggal & jamnya.

### Modul 3: Program Kerja (Proker) & Event
* **Pengajuan & Approval Proker (`EventResource`):**
  * Input: kabinet, divisi, tag jadwal, judul, deskripsi, poster, lokasi, `start_at`, `end_at`, `is_full_day`, estimasi anggaran, kuota peserta, harga tiket (`0` untuk gratis, `> 0` untuk berbayar via Midtrans), toggle buka pendaftaran publik.
  * **Alur Status:** `draft` -> `pending` -> `approved` / `revision` / `rejected` -> `completed`.
  * **Custom Actions (Khusus Ketua/BPH):** Tombol *Approve* (memicu event `EventApproved`), *Minta Revisi* (dengan catatan), dan *Tolak*.
* **Relation Managers pada Detail Event:**
  * **Peserta Event (`RegistrationsRelationManager`):** Melihat daftar pendaftar, status pembayaran (`free`/`pending`/`paid`), kode tiket, aksi *Check-in Kehadiran* (manual atau scan QR), tombol *Hubungi via WA (`wa.me`)*, dan Export Daftar Hadir (PDF/Excel).
  * **Rincian Pengeluaran Event (`TransactionsRelationManager`):** Menampilkan dan menambah pengeluaran khusus yang terhubung ke proker tersebut beserta selisih terhadap estimasi anggaran.

### Modul 4: Rapat, Presensi & Evaluasi Keaktifan Pengurus
* **Manajemen Rapat (`MeetingResource`):**
  * Terhubung ke Master Kalender Kabinet (menggunakan validasi anti-bentrok yang sama).
  * **Generate Kode / QR Presensi:** Membuat kode unik presensi beserta waktu kedaluwarsa (`attendance_expires_at`).
  * **Notulensi & Action Items:** Catatan rapat mentah/terstruktur + tombol **AI Ringkas Notulensi (Gemini)** yang merapikan poin keputusan & daftar tugas (*action items*).
* **Absensi & Rekap Keaktifan (`AttendancesRelationManager`):**
  * Mencatat kehadiran pengurus (`hadir`, `izin`, `sakit`, `alfa`).
  * Rekap otomatis persentase kehadiran per pengurus selama periode kabinet (export PDF).

### Modul 5: Keuangan, Arus Kas & Iuran Pengurus
* **Arus Kas (`TransactionResource`):**
  * Pencatatan kas masuk (`income`) dan kas keluar (`expense`) dengan kategori, nominal, tanggal, keterangan, relasi opsional ke `event_id`, dan upload foto bukti nota.
  * Perhitungan saldo kas aktual secara otomatis di dashboard & header.
  * **Export Laporan Keuangan PDF:** Filter berdasarkan rentang tanggal, bulan, proker, atau periode kabinet.
* **Monitoring Iuran Kas Bulanan (`CashDueResource`):**
  * Generate tagihan bulanan otomatis untuk seluruh pengurus aktif pada bulan tertentu (misal Rp10.000/bulan).
  * Mendukung pembayaran otomatis via **Midtrans Sandbox** (webhook auto-lunas) maupun verifikasi manual bukti transfer.
  * **Otomatisasi:** Saat status tagihan berubah menjadi `paid`, sistem otomatis membuat entri `income` di tabel `transactions` (Arus Kas) sehingga Bendahara tidak perlu input ganda.
  * Tombol *Tagih via WA (`wa.me`)* langsung ke nomor pengurus yang menunggak.

### Modul 6: Peminjaman Inventaris Sekretariat (Auto-Stok)
* **Data Inventaris (`InventoryResource`):**
  * Kelola kode barang, nama, kategori, `total_stock`, `available_stock`, kondisi (`baik`, `rusak_ringan`, `rusak_berat`), foto, dan status boleh dipinjam.
* **Peminjaman Inventaris (`InventoryLoanResource`):**
  * Menampilkan pengajuan masuk dari Portal Publik lengkap dengan `loan_code`, peminjam, instansi/NIM, nomor WA, email, barang, jumlah, tanggal pinjam & rencana kembali.
  * **Alur Status & Otomatisasi Stok:**
    * `pending` -> klik **Setujui** (`approved`) -> klik **Serahkan Barang** (`borrowed`: **`available_stock` otomatis berkurang** sesuai jumlah yang dipinjam; menolak jika stok tidak mencukupi).
    * Klik **Konfirmasi Pengembalian** (`returned`: **`available_stock` otomatis bertambah kembali**, catat kondisi barang saat kembali & catatan keterlambatan).
  * **Custom Actions:** Cetak PDF *Surat Bukti Peminjaman Barang* & tombol *Hubungi Peminjam via WA (`wa.me`)*.

### Modul 7: E-Persuratan & Brankas Arsip Kabinet
* **E-Persuratan (`LetterResource`):**
  * Manajemen **Surat Masuk** dan **Surat Keluar**.
  * **Auto-Generate Nomor Surat Keluar:** Format otomatis berurutan per kabinet, kategori surat, dan bulan Romawi, contoh: `001/EXT/HIMADIRA/XII/2026` (anti-duplikat).
  * Upload file PDF surat + tombol **AI Bantu Buat Draf Surat (Gemini)**.
* **Brankas Arsip Kabinet (`ArchiveResource`):**
  * Penyimpanan terpusat dokumen penting per periode kabinet dengan kategori (`AD/ART`, `GBHO`, `Proposal`, `LPJ`, `MoU`, `Sertifikat`, `Lainnya`), pencarian cepat, dan unduh file.

### Modul 8: Open Recruitment (Oprec) Pengurus & Panitia
* **Gelombang Oprec (`OprecBatchResource`):** Pengaturan nama gelombang (Oprec Pengurus Baru / Panitia Proker), tanggal buka-tutup, deskripsi syarat, dan status aktif.
* **Seleksi Pendaftar (`OprecApplicationResource`):**
  * Melihat data pelamar, pilihan divisi 1 & 2, motivasi, serta preview berkas CV/KTM/portofolio.
  * Alur status seleksi: `submitted` -> `document_passed` -> `interview` -> `accepted` / `rejected`, dilengkapi kolom skor & catatan wawancara.
  * **Custom Action "Jadikan Pengurus" (1-Klik):** Khusus pendaftar berstatus `accepted`, sistem otomatis membuatkan akun di tabel `users` sesuai divisi yang ditetapkan dan mengirim kredensial/ucapan selamat via Brevo Email API.

### Modul 9: Kotak Aspirasi & Pengaduan Mahasiswa
* **Manajemen Aspirasi (`AspirationResource`):**
  * Menampilkan kode tiket, pengirim (atau *"Anonim"* jika disembunyikan), isi aspirasi, **Kategori & Sentimen otomatis dari AI** (`Akademik`, `Fasilitas`, `Internal`, `Lainnya` + `Positif/Netral/Kritis`), status (`received`, `reviewed`, `escalated`, `resolved`), dan kolom **Tanggapan Resmi** yang dapat dibaca publik lewat kode tiket.

### Modul 10: Konten Portal Publik & Audit Keamanan
* **Berita & Dokumentasi (`PostResource`):** CRUD artikel berita, pengumuman, galeri foto kegiatan, status publish, + tombol **AI Bantu Tulis Pengumuman Event**.
* **Pengaturan Himpunan (`OrganizationSettingPage`):** Edit profil singkat, visi-misi, logo, struktur kabinet, alamat sekretariat, email, dan link media sosial.
* **Audit Log (`ActivityLogResource`):** Menampilkan seluruh riwayat perubahan data penting (siapa, model apa, aksi `created/updated/deleted`, waktu, dan perbandingan data lama vs baru).

---

## 5. Spesifikasi Fungsional — Poin B: Portal Publik / Mahasiswa (Frontend)

Dibangun dengan **Laravel Blade + Livewire + Tailwind CSS** agar cepat, modern, dan responsif (*mobile-friendly*):

1. **Beranda & Profil HIMADIRA (`/`):**
   * Hero profil HIMADIRA, visi-misi, statistik ringkas kabinet aktif, berita/dokumentasi terbaru, dan daftar event terdekat.
2. **Kalender Proker Publik (`/kalender`):**
   * Tampilan kalender *read-only* seluruh agenda kabinet yang sudah disetujui dan *Blackout Date*, lengkap dengan legenda warna tag.
3. **Daftar Event & Pendaftaran Online (`/event`, `/event/{slug}`):**
   * Katalog event yang sedang membuka pendaftaran, indikator sisa kuota *real-time*.
   * Form pendaftaran online (Nama, NIM, Email, No. WA):
     * Jika **Gratis**: langsung terbit halaman **E-Tiket QR Code** + kirim email.
     * Jika **Berbayar**: tampilkan **Midtrans Snap Popup** (QRIS/VA) -> setelah lunas via webhook, E-Tiket QR Code otomatis aktif dan terkirim via email.
   * Halaman cek/unduh ulang E-Tiket berdasarkan kode registrasi.
4. **Katalog & Peminjaman Inventaris (`/inventaris`, `/inventaris/lacak`):**
   * Daftar barang yang tersedia beserta foto, kondisi, dan stok *real-time*.
   * Form pengajuan pinjam online -> menghasilkan **Kode Peminjaman** (contoh: `INV-2026-0001`).
   * Halaman **Lacak Peminjaman** untuk mengecek status (`Pending / Disetujui / Dipinjam / Dikembalikan / Ditolak`) dan mengunduh PDF bukti peminjaman.
5. **Portal Open Recruitment (`/oprec`, `/oprec/cek-status`):**
   * Informasi gelombang Oprec aktif, form pendaftaran + upload berkas CV/KTM, dan halaman **Cek Status Kelulusan** menggunakan NIM & kode pendaftaran.
6. **Kotak Aspirasi Mahasiswa (`/aspirasi`, `/aspirasi/lacak`):**
   * Form penyampaian aspirasi/pengaduan dengan *toggle* **"Kirim sebagai Anonim"** -> menghasilkan **Kode Tiket** (contoh: `ASP-2026-0001`).
   * Halaman **Lacak Aspirasi** untuk melihat status penanganan dan tanggapan resmi HIMADIRA.
7. **Halaman Presensi Rapat Pengurus (`/presensi`):**
   * Form cepat bagi pengurus untuk memasukkan NIM & Kode Presensi (atau langsung lewat scan QR) selama sesi presensi masih aktif.
8. **Widget Live Chatbot Asisten HIMADIRA (Floating di seluruh halaman publik):**
   * Jendela chat interaktif untuk bertanya langsung ke AI berbasis data *real-time* SIMDIRA.

---

## 6. Spesifikasi Fungsional — Poin C: API Eksternal, Event-Driven, & Layanan AI

### 6.1 Arsitektur Event-Driven & Message Broker
Menggunakan **RabbitMQ** *(atau **Redis Queue**)* melalui Laravel Events, Listeners, dan Queued Jobs (`ShouldQueue`):

| Event | Pemicu (Trigger) | Job Asynchronous di Message Broker |
| :--- | :--- | :--- |
| `EventApproved` | Ketua klik *Approve* Proker / Rapat | 1. Sinkronisasi jadwal ke **Google Calendar API**.<br>2. Kirim email pengumuman jadwal ke pengurus via **Brevo Email API**. |
| `EventRegistrationPaid` | Pendaftaran event gratis ATAU Webhook `settlement` dari **Midtrans** | 1. Update status registrasi -> `paid` & catat otomatis ke **Arus Kas** (jika berbayar).<br>2. Generate QR Code E-Tiket.<br>3. Kirim email E-Tiket ke peserta via **Brevo Email API**. |
| `CashDuePaid` | Webhook `settlement` **Midtrans** ATAU Approval manual Bendahara | 1. Update iuran kas -> `paid`.<br>2. Catat entri `income` otomatis ke tabel `transactions`.<br>3. Kirim kuitansi digital via **Brevo Email API**. |
| `InventoryLoanStatusChanged` | Pengajuan pinjam baru / disetujui / ditolak / dikembalikan | 1. Generate PDF bukti peminjaman.<br>2. Kirim email status peminjaman ke peminjam via **Brevo Email API**. |
| `OprecStatusUpdated` | Panitia mengubah status seleksi Oprec / klik *Jadikan Pengurus* | Kirim email informasi hasil seleksi / detail akun pengurus baru via **Brevo Email API**. |
| `AspirationSubmitted` | Mahasiswa mengirim form Kotak Aspirasi | 1. Kirim teks aspirasi ke **Google Gemini API** untuk deteksi kategori & tingkat urgensi.<br>2. Simpan hasil analisis AI ke database.<br>3. Jika urgensi `Kritis/Tinggi`, kirim email alert ke pengurus via **Brevo Email API**. |

### 6.2 Detail Integrasi API Eksternal
1. **Google Calendar API**
   * Menggunakan *Service Account* (atau OAuth2) yang terhubung ke kalender khusus HIMADIRA.
   * Menyimpan `google_event_id` di tabel `events` dan `meetings` sehingga saat jadwal diubah atau dibatalkan, event di Google Calendar ikut ter-update/terhapus otomatis.
2. **Midtrans Payment Gateway API (Sandbox)**
   * Integrasi **Midtrans Snap** untuk pembayaran tiket event berbayar dan iuran kas bulanan.
   * Endpoint webhook `/api/webhooks/midtrans` dilengkapi verifikasi keamanan **Signature Key (`SHA-512`)** dan *idempotency check* agar transaksi tidak terproses ganda.
3. **Brevo Email API**
   * Menggunakan REST API Brevo (`https://api.brevo.com/v3/smtp/email`) dengan `BREVO_API_KEY` (gratis 300 email/hari, tanpa butuh server SMTP sendiri maupun domain berbayar).
   * Menangani seluruh pengiriman email transaksional (E-Tiket, status pinjam inventaris, pengumuman Oprec, kuitansi kas, dan alert aspirasi).

### 6.3 Detail Layanan AI (Google Gemini API)
1. **Chatbot Asisten HIMADIRA (Real-Time Tool Calling / Function Calling):**
   * AI dibekali fungsi/tool terkontrol yang membaca database SIMDIRA secara langsung (anti-halusinasi):
     * `getUpcomingEvents()` — Cek daftar event terdekat & sisa kuota.
     * `checkDateAvailability(date)` — Cek apakah tanggal tertentu kosong atau terisi/diblokir di kalender kabinet.
     * `checkInventoryStock(keyword)` — Cek ketersediaan stok barang inventaris sekretariat.
     * `getActiveOprec()` — Cek info & jadwal Oprec yang sedang buka.
     * `trackTicket(code)` — Cek status peminjaman inventaris (`INV-...`) atau aspirasi (`ASP-...`).
2. **AI Meeting Summarizer:** Merangkum catatan mentah rapat di Filament menjadi format terstruktur (Ringkasan, Keputusan Rapat, & Daftar *Action Items*).
3. **AI Auto-Categorizer & Sentiment Analysis:** Menganalisis setiap aspirasi masuk secara *asynchronous* di *background worker* untuk menghasilkan label kategori, sentimen, dan tingkat urgensi.
4. **AI Draft Generator:** Tombol asisten pintar di modul E-Persuratan dan Berita untuk menyusun draf isi surat resmi atau artikel/pengumuman event secara instan.

---

## 7. Rancangan Basis Data (ERD & Skema Tabel)

### 7.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    cabinets ||--o{ events : "memiliki"
    cabinets ||--o{ meetings : "memiliki"
    cabinets ||--o{ transactions : "memiliki"
    cabinets ||--o{ cash_dues : "memiliki"
    cabinets ||--o{ letters : "memiliki"
    cabinets ||--o{ archives : "memiliki"
    cabinets ||--o{ oprec_batches : "memiliki"

    divisions ||--o{ users : "beranggotakan"
    divisions ||--o{ events : "mengajukan"

    schedule_tags ||--o{ events : "menandai"

    events ||--o{ event_registrations : "memiliki"
    events ||--o{ transactions : "memiliki_pengeluaran"

    meetings ||--o{ meeting_attendances : "mencatat"
    users ||--o{ meeting_attendances : "menghadiri"
    users ||--o{ cash_dues : "membayar"
    users ||--o{ transactions : "mencatat"

    inventories ||--o{ inventory_loans : "dipinjam_dalam"

    oprec_batches ||--o{ oprec_applications : "menerima"
```

### 7.2 Daftar Tabel Utama
1. **`cabinets`**: `id`, `name`, `start_date`, `end_date`, `is_active`, `timestamps`
2. **`divisions`**: `id`, `name`, `slug`, `description`, `timestamps`
3. **`users`**: `id`, `name`, `nim`, `email`, `phone`, `password`, `division_id`, `position`, `is_active`, `timestamps`
4. **`schedule_tags`**: `id`, `name`, `color`, `is_full_day_lock`, `is_blackout`, `timestamps`
5. **`events`**: `id`, `cabinet_id`, `division_id`, `schedule_tag_id`, `created_by`, `title`, `slug`, `description`, `poster`, `location`, `start_at`, `end_at`, `is_full_day`, `quota`, `ticket_price`, `budget_proposed`, `is_public_registration`, `status`, `approval_notes`, `google_event_id`, `timestamps`
6. **`event_registrations`**: `id`, `event_id`, `registration_code`, `name`, `nim`, `email`, `phone`, `amount_paid`, `payment_status`, `midtrans_order_id`, `midtrans_snap_token`, `is_attended`, `attended_at`, `timestamps`
7. **`meetings`**: `id`, `cabinet_id`, `created_by`, `title`, `location`, `start_at`, `end_at`, `attendance_code`, `attendance_expires_at`, `raw_notes`, `ai_summary`, `action_items` (JSON), `google_event_id`, `timestamps`
8. **`meeting_attendances`**: `id`, `meeting_id`, `user_id`, `status` (`hadir`/`izin`/`sakit`/`alfa`), `checked_in_at`, `notes`, `timestamps`
9. **`transactions`**: `id`, `cabinet_id`, `event_id` (nullable), `created_by`, `type` (`income`/`expense`), `category`, `amount`, `transaction_date`, `description`, `receipt_image`, `reference_type`, `reference_id`, `timestamps`
10. **`cash_dues`**: `id`, `cabinet_id`, `user_id`, `month`, `year`, `amount`, `status` (`unpaid`/`pending`/`paid`), `payment_method`, `proof_image`, `midtrans_order_id`, `midtrans_snap_token`, `paid_at`, `timestamps`
11. **`inventories`**: `id`, `code`, `name`, `category`, `total_stock`, `available_stock`, `condition`, `image`, `is_borrowable`, `timestamps`
12. **`inventory_loans`**: `id`, `loan_code`, `inventory_id`, `borrower_name`, `organization`, `email`, `phone`, `quantity`, `loan_date`, `expected_return_date`, `actual_return_date`, `purpose`, `status`, `return_condition`, `notes`, `timestamps`
13. **`letters`**: `id`, `cabinet_id`, `created_by`, `type` (`incoming`/`outgoing`), `category_code` (`INT`/`EXT`/`SK`/`UND`), `letter_number`, `subject`, `sender_or_recipient`, `letter_date`, `content`, `file_path`, `timestamps`
14. **`archives`**: `id`, `cabinet_id`, `uploaded_by`, `title`, `category`, `description`, `file_path`, `timestamps`
15. **`oprec_batches`**: `id`, `cabinet_id`, `title`, `slug`, `description`, `start_date`, `end_date`, `is_active`, `timestamps`
16. **`oprec_applications`**: `id`, `oprec_batch_id`, `application_code`, `name`, `nim`, `email`, `phone`, `first_division_id`, `second_division_id`, `accepted_division_id`, `motivation`, `cv_path`, `ktm_path`, `status`, `interview_score`, `interview_notes`, `promoted_user_id`, `timestamps`
17. **`aspirations`**: `id`, `ticket_code`, `sender_name` (nullable), `sender_email` (nullable), `is_anonymous`, `title`, `content`, `ai_category`, `ai_sentiment`, `ai_urgency`, `status`, `official_response`, `responded_by`, `responded_at`, `timestamps`
18. **`posts`**: `id`, `author_id`, `title`, `slug`, `category`, `thumbnail`, `content`, `is_published`, `published_at`, `timestamps`
19. **`organization_settings`**: `id`, `key`, `value`, `timestamps`
20. **Tabel Pendukung Sistem:** `roles`, `permissions` (Spatie/Shield), `activity_log` (Spatie Activitylog), `jobs`, `failed_jobs`.

---

## 8. Kebutuhan Non-Fungsional

1. **Keamanan:**
   * Perlindungan RBAC di setiap resource & aksi Filament (`Filament Shield`).
   * Validasi *Signature Key* (`SHA-512`) pada endpoint Webhook Midtrans.
   * Perlindungan CSRF, XSS sanitization, dan validasi tipe/ukuran upload file (PDF/gambar).
   * Audit Log otomatis pada perubahan data sensitif (keuangan, inventaris, approval).
2. **Keandalan & Performa:**
   * Proses pemanggilan API eksternal & AI yang berat dijalankan secara *asynchronous* melalui Message Broker agar waktu respons UI tetap cepat (< 500ms).
   * Transaksi database (`DB::transaction`) + *row locking* (`lockForUpdate`) pada pengurangan kuota event dan pengurangan stok inventaris untuk mencegah *race condition*.
   * Mekanisme *retry* otomatis dan pencatatan `failed_jobs` apabila API eksternal mengalami gangguan sementara.
3. **Usabilitas:**
   * Antarmuka responsif (*desktop & mobile*) baik pada Portal Publik maupun Panel Filament.
   * Pesan error validasi informatif dalam Bahasa Indonesia (khususnya detail bentrok jadwal).

---

## 9. Roadmap Implementasi Bertahap

### Fase 1 — Poin A: Fondasi & Panel Pengurus (Filament)
1. Setup project Laravel + database + konfigurasi Filament v3 & seluruh plugins (`filament-shield`, `filament-fullcalendar`, `spatie/laravel-activitylog`, `dompdf`, `simple-qrcode`).
2. Pembuatan seluruh migrations, models, relasi Eloquent, dan seeder data awal (Kabinet, Divisi, Role, Schedule Tags, User Demo).
3. Implementasi `ScheduleConflictService` (validasi anti-bentrok tanggal, jam, Full Day, & Blackout Date) + halaman Master Kalender.
4. Pembuatan seluruh Filament Resources, Relation Managers, Dashboard Widgets, Custom Actions (Approval Proker, Auto-Stok Inventaris, Auto-Nomor Surat, Auto-Masuk Kas, Konversi Oprec, Export PDF, & Tombol Direct `wa.me`).

### Fase 2 — Poin B: Portal Publik / Mahasiswa (Frontend)
1. Pembangunan layout & halaman publik responsif (Tailwind CSS + Livewire): Beranda/Profil, Berita, Kalender Proker Publik.
2. Form & alur publik: Pendaftaran Event + E-Tiket QR, Katalog & Pengajuan Inventaris + Tracking Kode, Portal Oprec + Cek Kelulusan, Kotak Aspirasi (Anonim) + Tracking Tiket, dan Presensi Rapat.
3. Pembuatan Widget UI Floating Chatbot Asisten HIMADIRA.

### Fase 3 — Poin C: API Eksternal, Event-Driven (Message Broker), & AI
1. Konfigurasi Message Broker (RabbitMQ / Redis Queue) beserta seluruh Laravel Events, Listeners, dan Queued Jobs.
2. Integrasi **Google Calendar API** (sinkronisasi jadwal Proker & Rapat).
3. Integrasi **Midtrans Sandbox API** (Snap pembayaran tiket event & iuran kas + Webhook verification).
4. Integrasi **Brevo Email API** (template email E-Tiket, status pinjam, kuitansi, Oprec, & alert aspirasi).
5. Integrasi **Google Gemini API** (Chatbot Tool Calling real-time ke database, AI Meeting Summarizer, AI Aspiration Categorizer & Sentiment, dan AI Draft Generator).

### Fase 4 — Pengujian & Persiapan Demo PBW
1. Pengujian alur *end-to-end* (anti-bentrok jadwal, simulasi bayar Midtrans, queue worker, email Brevo masuk, sync Google Calendar, dan respon Chatbot).
2. Pembuatan *Seeder* data demo realistis HIMADIRA + dokumentasi cara menjalankan aplikasi (`README.md` & `.env.example`).
