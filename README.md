# SIMDIRA — Sistem Informasi Manajemen HIMADIRA

Platform manajemen operasional Himpunan Mahasiswa (**HIMADIRA**) dengan **Arsitektur Dual-Port Terpisah**:
* **Frontend Web Portal + Panel Pengurus Filament (Root — Port `8000`)** — Seluruh data & aksi **wajib mengonsumsi Backend REST API (`http://127.0.0.1:8001/api`) tanpa fallback lokal**. Jika server Port `8001` dimatikan, seluruh halaman Frontend maupun `/admin` langsung menampilkan **`HTTP 502 Bad Gateway`** dan tidak ada data yang muncul.
* **Backend Pure JSON REST API Service (`backend/` — Port `8001`)** — Memegang seluruh 35 endpoint `/api/*`, basis data utama, validasi anti-bentrok jadwal, Event-Driven Queue Workers, API Eksternal (*Google Calendar*, *Midtrans Sandbox*, *Brevo Email API*), dan *Google Gemini AI*.

---

## Struktur Folder
```text
SIMDIRA/
├── app/                   # Frontend Web Portal + Panel Pengurus Filament (Port 8000)
│   ├── Services/BackendApiClient.php        # Strict HTTP client ke Port 8001 (NO fallback)
│   ├── Http/Middleware/EnsureBackendApiOnline.php  # Penjaga Panel Filament (/admin)
│   └── Filament/          # Resources, Widgets, Pages (Shield, Guava Calendar, ActivityLog)
├── backend/               # Backend Pure JSON REST API Service (Port 8001)
│   ├── routes/api.php     # 35 Endpoint REST API SIMDIRA
│   ├── app/Http/Controllers/Api/
│   ├── app/Services/      # ScheduleConflictService, GoogleCalendar, Midtrans, Brevo, GeminiAI
│   ├── app/Events/ & app/Listeners/  # Event-Driven Queue Jobs (ShouldQueue)
│   └── database/          # Migrations, Seeders, & Database Utama
├── docker-compose.yml     # Opsional: Redis, RabbitMQ, MySQL
├── PRD.md                 # Dokumen PRD Lengkap SIMDIRA
└── README.md
```

---

## Cara Menjalankan (Wajib 2 Terminal: Port 8001 & Port 8000)

### 1. Terminal 1 — Jalankan Backend REST API (`Port 8001`)
```bash
cd /home/ali/project/SIMDIRA/backend
php artisan serve --host=127.0.0.1 --port=8001
```
Cek health API: **`http://127.0.0.1:8001/api/health`**

### 2. Terminal 2 — Jalankan Frontend & Panel Filament (`Port 8000`)
```bash
cd /home/ali/project/SIMDIRA
php artisan serve --host=127.0.0.1 --port=8000
```
* **Portal Publik:** `http://127.0.0.1:8000`
* **Panel Pengurus Filament:** `http://127.0.0.1:8000/admin`

### 3. Terminal 3 (Opsional) — Jalankan Event-Driven Queue Worker
```bash
cd /home/ali/project/SIMDIRA/backend
php artisan queue:work
```

> **Bukti Konsumsi API Penuh:** Coba matikan Terminal 1 (`Ctrl+C` pada Port `8001`), lalu refresh `http://127.0.0.1:8000` atau `http://127.0.0.1:8000/admin` — seluruh data langsung hilang dan muncul layar **`HTTP 502 Bad Gateway — Backend REST API (Port 8001) Tidak Aktif`**.

---

## Akun Demo Panel Pengurus (`/admin`)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Ketua / Super Admin** | `admin@simdira.test` | `password` |
| **Bendahara Umum** | `bendahara@simdira.test` | `password` |
| **Sekretaris Umum** | `sekretaris@simdira.test` | `password` |
| **Kepala Divisi PSDM** | `kadiv@simdira.test` | `password` |
| **Staf Kominfo (Pengurus)** | `pengurus@simdira.test` | `password` |

### Kode Demo Portal Publik
* **E-Tiket Event:** `EVT-2026-SEM001`, `EVT-2026-WRK001`
* **Lacak Inventaris:** `INV-2026-DEMO1`, `INV-2026-DEMO2`
* **Cek Status Oprec:** `OPR-2026-DEMO1`
* **Lacak Aspirasi:** `ASP-2026-DEMO1`, `ASP-2026-DEMO2`
* **Presensi Rapat:** NIM `230101001` + Kode `RPT-PLENO1`

---

## Menjalankan Pengujian Otomatis
```bash
# Test Backend REST API (Port 8001)
cd /home/ali/project/SIMDIRA/backend && php artisan test

# Test Frontend (termasuk simulasi Backend 8001 OFF -> 502 Bad Gateway!)
cd /home/ali/project/SIMDIRA && php artisan test
```
