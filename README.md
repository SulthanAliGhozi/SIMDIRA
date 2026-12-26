<div align="center">

# SIMDIRA

**Sistem Informasi Manajemen HIMADIRA**

Dual-port student organization management platform separating the **Web Portal & Filament Admin Panel** (`:8000`) from a **Pure JSON REST API Backend** (`:8001`) with strict fail-closed API dependency.

![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Filament v5](https://img.shields.io/badge/Filament-v5-FDAE4B?style=flat-square&logo=laravel&logoColor=white)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Redis%20%7C%20RabbitMQ%20%7C%20MySQL-2496ED?style=flat-square&logo=docker&logoColor=white)

</div>

---

## Overview

**SIMDIRA** manages end-to-end operations for **HIMADIRA** (student association) — from public portals, event ticketing with QR check-in, inventory loans, cash dues, meeting attendance, open recruitment, aspirations, merchandise store, and PEMIRA e-voting, to AI-assisted drafting, meeting summarization, and aspiration analysis.

The repository uses a **strict Dual-Port architecture**:

- **Frontend Web Portal & Filament Admin Panel (root — Port `8000`)** consumes every piece of data from `http://127.0.0.1:8001/api` via `BackendApiClient` with **no local database fallback**.
- **Backend Pure JSON REST API (`backend/` — Port `8001`)** owns all **56 REST route definitions**, the primary database, RBAC policies, schedule conflict validation, event-driven queued listeners, and third-party API integrations.
- Stopping Port `8001` causes the public portal and `/admin` to immediately return **`HTTP 502 Bad Gateway`**, proving true service separation via `EnsureBackendApiOnline`.

```mermaid
flowchart LR
  User["Members & Public"] --> FE["Frontend & Filament Panel<br/>Port 8000"]
  FE -->|"Strict REST JSON<br/>(HTTP 502 if offline)"| BE["Backend API Service<br/>Port 8001"]
  BE --> DB["Database<br/>(SQLite / MySQL)"]
  BE --> Q["Queue Workers<br/>(Database / Redis / RabbitMQ)"]
  Q --> Ext["External Services<br/>Google Calendar · Midtrans · Brevo · Gemini AI"]
```

---

## Key Features

### Public Web Portal (`:8000`)
- Organization landing page, cabinet directory, news/articles, galleries, and master calendar
- Event catalog, online registration, QR e-ticket lookup, and certificate verification
- Inventory catalog, loan requests, and live loan tracking by code
- Open recruitment (Oprec) registration & application status checker
- Cash dues proof upload, aspiration submission, merchandise store orders, and PEMIRA voting
- Self-service member authentication (`login`, `register`, `forgot/reset password`, `profile`)

### Admin Panel — Filament v5 (`:8000/admin`)
- **22 Filament Resources:** Cabinets, Divisions, Users, Hero Slides, Posts, Galleries, Events, Meetings, Schedule Tags, Archives, Letters, Inventories, Inventory Loans, Cash Dues, Transactions, Oprec Batches, Oprec Applications, Aspirations, Elections, Merchandise Products, Merchandise Orders, and Activity Logs
- **5 Custom Pages:** Master Calendar (Guava Calendar), Organization Settings, PEMIRA Dashboard, Pengurus KPI, and QR Check-In Scanner
- **6 Dashboard Widgets:** Stats Overview, Quick Actions, Cash Flow Chart, Upcoming Agenda, Overdue Loans, and Cabinet Calendar
- Role-based access control powered by **Filament Shield** and audit trails via **Spatie ActivityLog**

### Backend API & Event-Driven Services (`:8001`)
- **56 REST route definitions** covering portal data, auth, events, certificates, meetings, inventory loans, finance, oprec, aspirations, merchandise store, PEMIRA, webhooks, and AI utilities
- **Domain & Integration Services:** `ScheduleConflictService`, `GoogleCalendarService`, `MidtransService`, `BrevoEmailService`, `GeminiAiService`, `QrCodeService`, `WhatsAppLinkService`, and `AdminNotificationService`
- **6 Events & 7 Queued Listeners:**
  - `EventApproved` → `NotifyEventApprovedByEmail`, `SyncEventToGoogleCalendar`
  - `EventRegistrationPaid` → `HandleEventRegistrationPaid`
  - `CashDuePaid` → `HandleCashDuePaid`
  - `InventoryLoanStatusChanged` → `HandleInventoryLoanStatusChanged`
  - `OprecStatusUpdated` → `HandleOprecStatusUpdated`
  - `AspirationSubmitted` → `AnalyzeAspirationWithAi`

---

## Project Structure

```text
SIMDIRA/
├── app/
│   ├── Filament/                # 22 Resources, 5 Custom Pages, 6 Widgets
│   ├── Http/Middleware/         # EnsureBackendApiOnline (HTTP 502 guard)
│   └── Services/                # BackendApiClient (strict HTTP consumer)
├── backend/
│   ├── app/Events/              # 6 domain events
│   ├── app/Listeners/           # 7 queued/event listeners
│   ├── app/Http/Controllers/Api/
│   ├── app/Services/            # Conflict check, Midtrans, Brevo, GCal, Gemini AI, QR
│   ├── database/                # Migrations & seeders
│   └── routes/api.php           # 56 REST API route definitions
├── docker-compose.yml           # Optional Redis, RabbitMQ, and MySQL services
├── PRD.md                       # Full Product Requirements Document
├── resources/ & routes/         # Public portal views & web routes
└── tests/ & backend/tests/      # Feature & API test suites
```

---

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Backend & API** | PHP 8.3+, Laravel 13, Spatie Permission, Spatie ActivityLog, Predis |
| **Frontend & Admin** | Filament v5, Filament Shield, Guava Calendar, Tailwind CSS v4, Vite 8 |
| **Utilities & Docs** | `barryvdh/laravel-dompdf`, `chillerlan/php-qrcode` |
| **Infrastructure** | SQLite (default local), MySQL 8, Redis 7, RabbitMQ 3 (via Docker Compose) |
| **Integrations** | Google Calendar API, Midtrans Sandbox, Brevo Email API, Google Gemini AI |
| **Testing** | PHPUnit 12, Laravel Collision |

---

## Getting Started

### Prerequisites
- PHP >= 8.3 & Composer
- Node.js & npm
- Optional: Docker & Docker Compose (for Redis, RabbitMQ, and MySQL)

### Installation

```bash
git clone https://github.com/SulthanAliGhozi/SIMDIRA.git
cd SIMDIRA

# Install root (Frontend + Filament) dependencies
composer install
cp .env.example .env
php artisan key:generate
npm install && npm run build

# Install backend (REST API) dependencies
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
cd ..
```

*(Optional)* Start supporting infrastructure services:

```bash
docker compose up -d
```

### Running Locally (2 Required Terminals)

**Terminal 1 — Backend Pure JSON REST API (`Port 8001`):**
```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8001
```
Health check: `http://127.0.0.1:8001/api/health`

**Terminal 2 — Frontend Portal & Filament Admin (`Port 8000`):**
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
- Public Portal: `http://127.0.0.1:8000`
- Admin Panel: `http://127.0.0.1:8000/admin`

**Terminal 3 *(Optional)* — Queue Worker:**
```bash
cd backend
php artisan queue:work
```

> **Fail-Closed Verification:** Stop Terminal 1 (`Ctrl+C` on Port `8001`) and refresh `http://127.0.0.1:8000` or `/admin`. Both return **`HTTP 502 Bad Gateway`** immediately with zero stale local fallback.

---

## Demo Accounts & Lookup Codes

### Admin Panel (`/admin`)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Ketua / Super Admin** | `admin@simdira.test` | `password` |
| **Bendahara Umum** | `bendahara@simdira.test` | `password` |
| **Sekretaris Umum** | `sekretaris@simdira.test` | `password` |
| **Kepala Divisi PSDM** | `kadiv@simdira.test` | `password` |
| **Staf Kominfo** | `pengurus@simdira.test` | `password` |

### Public Portal Demo Codes
- **Event E-Tickets:** `EVT-2026-SEM001`, `EVT-2026-WRK001`
- **Inventory Loan Tracking:** `INV-2026-DEMO1`, `INV-2026-DEMO2`
- **Open Recruitment Status:** `OPR-2026-DEMO1`
- **Aspiration Tracking:** `ASP-2026-DEMO1`, `ASP-2026-DEMO2`
- **Meeting Attendance:** NIM `230101001` · Code `RPT-PLENO1`

---

## Running Tests

```bash
# Backend REST API tests
cd backend && php artisan test

# Frontend & 502 failover tests
cd .. && php artisan test
```

---

## Documentation

Full requirements and domain specifications are available in [PRD.md](./PRD.md).

## License

MIT License. Built by [Sulthan Ali Ghozi](https://github.com/SulthanAliGhozi).
