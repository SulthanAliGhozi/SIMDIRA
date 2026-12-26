<div align="center">
  <img src="./docs/banner.svg" alt="SIMDIRA — Sistem Informasi Manajemen HIMADIRA" width="100%" />
  <br /><br />
  <p>
    <strong>One unified workspace to run every operation inside HIMADIRA.</strong><br />
    Events, finances, inventory loans, recruitment, aspirations, merch orders, and PEMIRA e-voting — built with clean service separation and automated background workflows.
  </p>
  <p>
    <a href="#features">Features</a> &nbsp;&middot;&nbsp;
    <a href="#architecture">Architecture</a> &nbsp;&middot;&nbsp;
    <a href="#tech-stack">Tech Stack</a> &nbsp;&middot;&nbsp;
    <a href="#quick-start">Quick Start</a> &nbsp;&middot;&nbsp;
    <a href="./PRD.md">PRD</a>
  </p>
</div>

---

## Why SIMDIRA?

Student associations usually juggle spreadsheets, scattered Google Forms, chat threads, and manual attendance lists. **SIMDIRA** brings the entire workflow into one structured web platform with two tailored experiences:

- **Public Member Portal** — open to students for discovering cabinets, events, news, galleries, submitting aspirations, borrowing equipment, registering for recruitment, ordering merchandise, and voting in PEMIRA.
- **Management Panel (Filament v5)** — a role-protected workspace for executives and divisions to manage calendars, approvals, finances, letters, KPI tracking, QR check-ins, and audit trails.

---

## Features

| Module | What it handles |
| :--- | :--- |
| **Events & Ticketing** | Public event pages, registration, QR e-tickets, check-in scanner, and certificate verification |
| **Master Calendar** | Unified cabinet schedule with automatic conflict detection & Google Calendar sync |
| **Finance & Cash Dues** | Member dues proof verification, cash flow charts, transactions, and Midtrans Sandbox payments |
| **Inventory Loans** | Equipment catalog, request/approval flow, handover & return logs, overdue alerts, and tracking codes |
| **Open Recruitment** | Oprec batches, online applications, status tracking, and one-click promotion to active member |
| **Aspirations & AI** | Student feedback board with Gemini AI sentiment/summary analysis and drafting helper |
| **Meetings & Attendance** | Active meeting check-in via NIM & meeting code plus AI-powered minutes summarization |
| **Merchandise Store** | Product catalog, order tracking, payment proof upload, and admin approval |
| **PEMIRA E-Voting** | Election configuration, candidate dashboard, and digital ballot casting |
| **Governance & RBAC** | Filament Shield permissions, letters/archives, Pengurus KPI dashboard, and Spatie ActivityLog |

---

## Architecture

SIMDIRA separates its **presentation layer** from its **core API service**. Every page in the web portal and admin panel pulls live JSON directly from the backend API rather than touching the database locally, keeping business logic, access control, and third-party integrations in one place.

```mermaid
flowchart LR
  U["Students & Admins"] --> FE["Web Portal &<br/>Filament Panel"]
  FE -->|"Strict JSON API<br/>(fail-closed)"| BE["SIMDIRA REST API<br/>(56 endpoints)"]
  BE --> DB["Database<br/>SQLite / MySQL"]
  BE --> Q["Event-Driven Queue<br/>Redis / RabbitMQ"]
  Q --> EXT["Google Calendar · Midtrans<br/>Brevo Email · Gemini AI"]
```

- **Fail-closed by design:** when the API service is unreachable, the frontend intentionally surfaces a clear `502` service-unavailable screen instead of showing stale local data.
- **Event-driven side effects:** key domain events (`EventApproved`, `EventRegistrationPaid`, `CashDuePaid`, `InventoryLoanStatusChanged`, `OprecStatusUpdated`, `AspirationSubmitted`) dispatch queued listeners for email notifications, calendar sync, and AI analysis.

---

## Tech Stack

<p align="center">
  <img src="https://skillicons.dev/icons?i=laravel,php,tailwind,vite,sqlite,mysql,redis,docker&theme=dark&perline=8" alt="SIMDIRA Tech Stack" />
</p>

- **Application:** Laravel 13, PHP 8.3+, Filament v5, Filament Shield, Guava Calendar, Tailwind CSS v4, Vite 8
- **Data & Async:** SQLite (default local), MySQL 8, Redis 7, RabbitMQ 3, Predis, Spatie ActivityLog & Permission
- **Documents & QR:** `barryvdh/laravel-dompdf`, `chillerlan/php-qrcode`
- **External Integrations:** Google Calendar API, Midtrans Sandbox, Brevo Email API, Google Gemini AI

---

## Quick Start

### 1. Clone & install

```bash
git clone https://github.com/SulthanAliGhozi/SIMDIRA.git
cd SIMDIRA

# Web Portal & Filament Admin
composer install
cp .env.example .env
php artisan key:generate
npm install && npm run build

# REST API Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
cd ..
```

### 2. Run the app

Open two terminals:

```bash
# Terminal 1 — API service
cd backend
php artisan serve --host=127.0.0.1 --port=8001
```

```bash
# Terminal 2 — Web portal & admin panel
php artisan serve --host=127.0.0.1 --port=8000
```

Visit **`http://127.0.0.1:8000`** for the public portal, **`http://127.0.0.1:8000/admin`** for the management panel, and **`http://127.0.0.1:8001/api/health`** to check API status.

<details>
  <summary><strong>Optional: Queue worker & Docker services (Redis, RabbitMQ, MySQL)</strong></summary>

  ```bash
  # Background worker for emails, calendar sync & AI jobs
  cd backend
  php artisan queue:work

  # Optional local infrastructure
  cd ..
  docker compose up -d
  ```
</details>

<details>
  <summary><strong>Demo accounts & public lookup codes</strong></summary>

  **Admin Panel (`/admin`)**

  | Role | Email | Password |
  | :--- | :--- | :--- |
  | Super Admin (Ketua) | `admin@simdira.test` | `password` |
  | Bendahara Umum | `bendahara@simdira.test` | `password` |
  | Sekretaris Umum | `sekretaris@simdira.test` | `password` |
  | Kepala Divisi PSDM | `kadiv@simdira.test` | `password` |
  | Staf Kominfo | `pengurus@simdira.test` | `password` |

  **Public Portal Codes**
  - **Event E-Tickets:** `EVT-2026-SEM001`, `EVT-2026-WRK001`
  - **Inventory Tracking:** `INV-2026-DEMO1`, `INV-2026-DEMO2`
  - **Oprec Status:** `OPR-2026-DEMO1`
  - **Aspiration Tracking:** `ASP-2026-DEMO1`, `ASP-2026-DEMO2`
  - **Meeting Attendance:** NIM `230101001` · Code `RPT-PLENO1`
</details>

<details>
  <summary><strong>Run automated tests</strong></summary>

  ```bash
  cd backend && php artisan test
  cd .. && php artisan test
  ```
</details>

---

## Project Layout

```text
SIMDIRA/
├── app/            # Web portal, Filament panel, middleware & API client
├── backend/        # REST API service, domain events, listeners, integrations & migrations
├── docs/           # Visual assets for documentation
├── resources/      # Blade views & frontend assets
├── routes/         # Public portal routes
├── docker-compose.yml
└── PRD.md          # Full Product Requirements Document
```

---

<p align="center">
  <sub>Built by <a href="https://github.com/SulthanAliGhozi">Sulthan Ali Ghozi</a> &middot; MIT License</sub>
</p>
