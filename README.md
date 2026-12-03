<div align="center">

<img src="docs/screenshots/org-logo.png" alt="KYAMCH Organization Logo" width="96" />

# KYAMCH Token & Queue Management System

### Khwaja Yunus Ali Medical College & Hospital
*LAN-Based Self-Service Token Issuing, Queue Management & Digital Display Platform*

A centralized, lightweight Laravel & Livewire hospital queue system for touch-screen self-service kiosks, automatic 80 mm thermal printing, FIFO counter operations, and voice-announced TV displays.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4.4-FB70A9?style=flat-square)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.0-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Database](https://img.shields.io/badge/DB-MySQL_%7C_SQLite-4479A1?style=flat-square)
![Manual](https://img.shields.io/badge/User_Manual-v1.3-00796B?style=flat-square)

</div>

---

## Table of Contents

- [Project Overview](#project-overview)
- [Feature Overview](#feature-overview)
- [Application Screenshots](#application-screenshots)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Application Workflow](#application-workflow)
- [User Roles](#user-roles)
- [Local Development Installation](#local-development-installation)
- [Production Deployment](#production-deployment)
- [Kiosk and Thermal Printer Configuration](#kiosk-and-thermal-printer-configuration)
- [URL Structure](#url-structure)
- [Project Structure](#project-structure)
- [Security and Data Integrity](#security-and-data-integrity)
- [Testing](#testing)
- [Documentation Links](#documentation-links)
- [Maintenance and Contribution](#maintenance-and-contribution)

---

## Project Overview

The **KYAMCH Token & Queue Management System (TQMS)** is a monolithic, hospital-LAN web application built to streamline outpatient, inpatient, and diagnostic patient flow without external cloud dependencies, Redis, WebSockets, or HIS/EMR coupling.

Key capabilities include:

- **Touch-Screen Self-Service Kiosks** with login-free, issuer-scoped URLs and bilingual English/Bangla prompts.
- **Automatic 80 mm Thermal Token Printing** via Chrome Kiosk Mode (`--kiosk-printing`) and a visual print designer.
- **Centralized Service-Wise FIFO Queues** shared across multiple issuing kiosks and served by multiple counters.
- **Advance Token Issuance** driven by configurable `Asia/Dhaka` cutoff times and issuer working hours.
- **Counter-Based Service Management** with atomic claiming, recall, skip, requeue, and concurrency guards.
- **Live Patient Queue Displays** with humanized English voice announcements and split-screen media advertisements.
- **Centralized Administration & Dynamic Branding** with an integrated, role-aware **User Manual & Help Center**.

---

## Feature Overview

### Administration
- Modern operational **Dashboard** with service-date filtering, status summary cards, service-wise completion bars, and open-counter monitoring.
- Collapsible dark-navy & teal sidebar (`260px` expanded / `72px` icon-only with `localStorage` persistence and mobile drawer).
- Role-based authentication and server-side authorization for **Administrator** and **Counter Operator** accounts.
- User management with counter assignment validation and self-service password updates.

### Master Configuration
- **Service Categories:** Department grouping (`OPD`, `IPD`, `Imaging`, etc.), display ordering, and safe deactivation guards.
- **Services:** Globally unique immutable token prefixes (`REG`, `OPD`, `XR`, `CT`, `MRI`, `USG`, etc.), searchable offline medical icons, and display order.
- **Token Issuers:** Physical kiosk stations with persistent URL slugs, service mappings, Copy/Open Kiosk controls, cutoff times, and operating schedules.
- **Service Counters:** Multi-service counter mapping, live operator status, idle-counter force release, and a TV Display URL builder.

### Self-Service Token Kiosks
- Login-free, LAN-restricted kiosk routes (`/kiosk/{slug}`) with adaptive centered grids for 1 to 7+ services.
- Bilingual **Token Service Date** banner and service instructions (English & Bangla).
- Single-tap token issuance with immediate button lock and UUID idempotency keys to prevent duplicate tokens.
- Automatic silent thermal printing, 3-second confirmation screen, and automatic return to service selection.
- Hidden touch-screen exit control on the organization logo (double-tap within 400 ms via the bundled offline MV3 extension).

### Token Scheduling
- `Asia/Dhaka` timezone evaluation using server time.
- Issuer-wise **Normal**, **Overnight** (spanning midnight), and **24-Hour** operating schedules.
- Configurable **Token Service Date Cutoff** (default `06:00 AM`): tokens issued at or after cutoff receive tomorrow's service date.
- Strict service-date queue isolation so advance-issued tokens cannot be called until their eligible service date.

### Queue Management
- Centralized `SERVICE_ID + TOKEN_DATE` sequences shared across all kiosks serving that service.
- Strict FIFO **Call Next** across all active services mapped to the operator's counter.
- **Recall**, **Complete**, **Complete & Call Next**, **Skip**, and **Requeue** (for today's skipped tokens).
- Database-level single-active-call protection (`CALLED` token uniqueness per counter) and counter ownership lock.

### Live Patient Queue Display
- Read-only, LAN-restricted TV display (`/display?counters=C01,C02`) polling every ~2.5 seconds.
- Dynamic organization header, `Live` / `Offline` status badge, last refresh timestamp, and explicit **Enable Sound** control.
- Humanized Web Speech API announcements formatted as `[Prefix letter-by-letter] [Serial digit-by-digit], counter number [Whole Number].` (e.g., `"R E G zero zero five, counter number three."`).
- Event-ID deduplication across reloads and sequential audio queue playback.

### Advertisement and Media Management
- Upload and manage **Images** (`JPG`, `JPEG`, `PNG`, `WebP` up to 10 MB) and **Videos** (`MP4`, `WebM` up to 100 MB) locally.
- Configurable split-screen **Left**, **Right**, or **Bottom** placement (`25%`–`65%` area), `Contain`/`Cover` fit, `Fade`/`None` transition, and image duration.
- Optional `Asia/Dhaka` start/end scheduling and counter-scope filtering.
- Persistent HTML5 media player independent of queue polling—new token calls never restart active videos.
- Automatic audio ducking: video audio (muted by default) automatically mutes before voice announcements and restores afterward.
- Automatic full-width queue fallback if ads are disabled or no playable media exists.

### Dynamic Organization Settings
- Single-row dynamic **Organization Name**, **Logo** (PNG/JPG/JPEG/WebP up to 2 MB), **Subtitle/Slogan**, **Address**, **Phone/Hotline**, and **Website**.
- Forever-cached with instant invalidation across login, admin, kiosks, TV displays, reports, and thermal receipts.

### Thermal Token Print Designer
- Customizable **80 mm** (and 58 mm) thermal receipt designer with configurable paper width, printable content width, and margins.
- 18 reorderable elements with individual visibility toggles, typography overrides (including locally hosted `Noto Sans Bengali` and `Hind Siliguri`), borders, logo sizing, and smart separator suppression.
- Editable English and Bangla footer instructions, interactive **Live Preview**, **Test Print** (creates no tokens), and **Reset to Default Template**.

### Reports and Recovery
- **Daily Token Summary** (grouped by service date, category, and service) with CSV export.
- **Token Details & Recovery** (with token search, service-date vs. issued-date filters, prior-day unresolved filter, individual waiting-token cancellation, and stranded `CALLED` resolution) with CSV export.
- **Counter Performance** (completed counts, average first-call wait, average service duration) with CSV export.
- **Reset Service Tokens:** Concurrency-locked service-wise **Reset Waiting Queue** (cancels `WAITING` & `SKIPPED` while preserving sequence and history; blocked if `CALLED` exists) and **Reset Token Sequence** (allowed only when zero tokens have been issued for that service date), with confirmation modal and audit history.

### Integrated User Manual
- Built-in, role-aware **Help Center** (`/manual` and `/manual/{chapter}`) with 21 chapters (`Home` + Chapters `01`–`20`), local search, Previous/Next navigation, and context-sensitive **User Guide** links on Admin and Counter screens.

---

## Application Screenshots

Representative screenshot storage is organized under [`docs/screenshots/`](docs/screenshots/). Currently stored asset:

| Asset | Purpose |
|---|---|
| [`docs/screenshots/org-logo.png`](docs/screenshots/org-logo.png) | Dynamic organization logo used in headers and documentation |

> Note: Full-page browser screenshots of individual screens are not bundled yet because headless Chrome remote debugging was unavailable in the build environment. See the [Integrated User Manual](app/Support/UserManual.php) for live operational diagrams.

---

## Technology Stack

### Application Dependencies (Verified from `composer.json` & `package.json`)

| Layer | Technology / Package | Version / Constraint |
|---|---|---|
| Language | PHP | `^8.2` (tested on `8.2.33`) |
| Backend Framework | `laravel/framework` | `^12.0` (`v12.74.0` installed) |
| Reactive UI | `livewire/livewire` | `^4.4` (`v4.4.10` installed) |
| CSS Framework | `tailwindcss` / `@tailwindcss/vite` | `^4.0.0` |
| Build Tool | `vite` / `laravel-vite-plugin` | `^7.0.7` (`v7.3.8` installed) / `^2.0.0` |
| Testing | `phpunit/phpunit` | `^11.5.50` |
| Local Database | SQLite | File-based (`WAL` mode + `5000ms` busy timeout) |

### Production Environment Requirements
- **OS:** Ubuntu Server 24.04 LTS (recommended)
- **Web Server:** Nginx (serving `public/` and static/range-requested `public/storage/display-media/`)
- **PHP Runtime:** PHP-FPM 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`
- **Database:** MySQL 8.0+ / MariaDB (InnoDB)
- **Kiosk & Display Clients:** Google Chrome (`--kiosk --kiosk-printing`), 80 mm POS thermal printer, Web Speech API voices

---

## System Architecture

```mermaid
flowchart TB
    Admin[Administrator Browser] -->|HTTPS / LAN| App[Laravel 12 + Livewire 4 Monolith]
    Operator[Counter Operator Browser] -->|HTTPS / LAN| App
    Kiosk[Touch-Screen Kiosk<br/>Chrome --kiosk-printing] -->|LAN /kiosk/slug| App
    Display[TV Queue Display<br/>Polling + Web Speech + HTML5 Media] -->|LAN /display & /display/poll| App

    App <-->|InnoDB Transactions & Row Locks| DB[(MySQL / SQLite Database)]
    App <-->|Local Media & Logos| Storage[(storage/app/public)]
    Storage -->|Nginx Static / Byte-Range| Display
    Kiosk -->|window.print| Printer[80 mm POS Thermal Printer<br/>Attached to Kiosk PC]
```

> **Important:** Thermal receipt printing executes in the **kiosk PC's browser** (`window.print()` sent to the Windows default printer via Chrome `--kiosk-printing`), not on the central application server.

---

## Application Workflow

```mermaid
flowchart LR
    C[Service Category] --> S[Service & Prefix]
    S --> M[Token Issuer & Service Mapping]
    M --> K[Kiosk Token Generation]
    K --> P[80 mm Thermal Printing]
    K --> Q[Central Service Queue]
    Q --> Ctr[Service Counter Call Next]
    Ctr --> D[TV Display & Voice Announcement]
    Ctr --> Done[Service Completion]
    Done --> R[Reports & Analytics]
```

### Token Status Lifecycle

```mermaid
stateDiagram-v2
    [*] --> WAITING: Issue at Kiosk
    WAITING --> CALLED: Counter Call Next
    WAITING --> CANCELLED: Admin Cancel / Queue Reset
    CALLED --> COMPLETED: Counter Complete / Recovery
    CALLED --> SKIPPED: Counter Skip / Recovery
    SKIPPED --> WAITING: Counter Requeue
    SKIPPED --> CANCELLED: Prior-Day Cancel / Queue Reset
```

---

## User Roles

| Capability | Administrator (`ADMIN`) | Counter Operator (`COUNTER_OPERATOR`) | Self-Service Kiosk (No Login) |
|---|---|---|---|
| Master Setup & User Accounts | Yes | No | No |
| Organization, Print, Voice & Ad Settings | Yes | No | No |
| Token Issuance (`/kiosk/{slug}`) | No | No | Yes (assigned active services) |
| Open/Close Counter & Queue Actions | Recovery only | Assigned counter & services | No |
| Reports, Recovery & Service Token Reset | Yes | No | No |
| Integrated User Manual (`/manual`) | All chapters (`00`–`20`) | Operational chapters only | No |

> Self-service kiosks do **not** use staff accounts. The legacy `ISSUER` user role has been retired and is blocked from authentication.

---

## Local Development Installation

1. **Clone the repository:**
   ```bash
   git clone <repository-url> tqms
   cd tqms
   ```
2. **Install PHP dependencies & configure environment:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. **Prepare SQLite database & run migrations:**
   ```bash
   touch database/database.sqlite
   php artisan migrate
   php artisan db:seed
   ```
4. **Create the initial Administrator account** (never relies on factories):
   ```bash
   php artisan tqms:create-admin
   ```
   *(Optional local demo fixtures, never for production: `php artisan db:seed --class=LocalDemoSeeder`)*
5. **Link public storage & build frontend assets:**
   ```bash
   php artisan storage:link
   npm install
   npm run build
   ```
6. **Start the local development server:**
   ```bash
   php artisan serve
   ```

---

## Production Deployment

Recommended production target: **Ubuntu Server 24.04 LTS**, **Nginx**, **PHP-FPM 8.2+**, **MySQL 8.0+**, **Node.js LTS**, with `APP_TIMEZONE=UTC`, `TQMS_BUSINESS_TIMEZONE=Asia/Dhaka`, and LAN IP restrictions on `/kiosk` and `/display`.

Summary deployment steps (run `php artisan migrate --force` **before** clearing/warming database-backed caches so the `cache` and `sessions` tables exist):

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan tqms:create-admin
php artisan storage:link
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

For complete Nginx, PHP-FPM upload limits (`100M` for video ads), permissions, HTTPS, and backup instructions, see [`DEPLOYMENT.md`](DEPLOYMENT.md).

---

## Kiosk and Thermal Printer Configuration

1. Install the 80 mm POS thermal printer driver on the Windows kiosk PC, set it as the **Windows Default Printer**, disable *"Let Windows manage my default printer"*, and configure **80mm x Receipt** paper size.
2. Copy the kiosk URL from **Admin → Master Setup → Token Issuers** (e.g., `http://<SERVER_URL>/kiosk/opd`).
3. Create a dedicated Chrome kiosk shortcut using an isolated profile:
   ```text
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --kiosk-printing --user-data-dir="C:\KYAMCH-Kiosk\chrome-profile" --no-first-run --disable-pinch --overscroll-history-navigation=0 "http://<SERVER_URL>/kiosk/<SLUG>"
   ```
4. Optionally place the shortcut in Windows `shell:startup` for unattended boot.

> Note: Browser print invocation (`window.print()`) sends the receipt to the OS print spooler after the token is committed, but a browser cannot confirm physical paper output or printer readiness. Failed printing never rolls back a committed token.

For full Chrome Enterprise policy and extension setup, see [`KIOSK-SETUP.md`](KIOSK-SETUP.md).

---

## URL Structure

| Purpose | Route | Access |
|---|---|---|
| Staff Sign In | `/login` | Guest |
| Admin Dashboard | `/admin/dashboard` | Authenticated `ADMIN` |
| Master Setup | `/admin/categories`, `/admin/services`, `/admin/issuers`, `/admin/counters`, `/admin/users` | Authenticated `ADMIN` |
| Reports & Reset | `/admin/reports/daily`, `/admin/reports/tokens`, `/admin/reports/counters`, `/admin/reports/reset-service-tokens` | Authenticated `ADMIN` |
| Settings | `/admin/settings/organization`, `/admin/settings/token-print`, `/admin/settings/voice`, `/admin/settings/display` | Authenticated `ADMIN` |
| Counter Queue Console | `/counter/queue` | Authenticated `COUNTER_OPERATOR` |
| Self-Service Kiosk | `/kiosk/{slug}` | Login-free (LAN-restricted) |
| Live Queue Display | `/display?counters=C01,C02` | Login-free (LAN-restricted) |
| Integrated User Manual | `/manual`, `/manual/{chapter}` | Authenticated (`ADMIN` / `COUNTER_OPERATOR`) |

---

## Project Structure

```text
app/
├── Casts/                # Safe legacy role hydration cast
├── Console/Commands/     # tqms:create-admin CLI command
├── Enums/                # UserRole, TokenStatus, TokenEventType
├── Http/                 # Controllers (Auth, Display, Export, Logo) & Middleware
├── Livewire/             # Admin, Counter, Kiosk & Manual Livewire components
├── Models/               # Eloquent models for masters, tokens, settings & media
├── Services/             # Domain services (Issuance, Queue, Reset, Settings, Reports)
└── Support/              # Timezone, Schedule, PrintLayout, VoiceFormatter, UserManual
config/                   # App, Livewire (100 MB upload rules) & tqms.php settings
database/
├── migrations/           # Schema & concurrency constraints (SQLite & MySQL)
└── seeders/              # DatabaseSeeder (production-safe) & LocalDemoSeeder
docs/                     # SRS, DFD, Database/ERD, Plan, UAT, Notes & screenshots/
kiosk-extension/          # Offline Manifest V3 extension for touch-screen kiosk exit
public/fonts/             # Locally hosted Inter, Roboto, Hind Siliguri & Noto Sans Bengali
resources/views/          # Blade layouts, UI components, Livewire views & 21 manual chapters
routes/web.php            # Web routes & middleware groups
tests/Feature/            # Automated PHPUnit feature & concurrency tests
```

---

## Security and Data Integrity

- **Role-Based Authorization:** Server-side middleware (`role:ADMIN`, `role:COUNTER_OPERATOR`, `active.user`) and Livewire `mount()` / action checks on every mutation and protected read.
- **Authentication & Input Safety:** Bcrypt/hashed passwords, CSRF protection, login rate limiting, server-side validation, and formula-neutralized CSV exports.
- **Transactional Concurrency Control:** `DbTransaction` (`BEGIN IMMEDIATE` on SQLite; `lockForUpdate()` in consistent `Counter -> Service -> Token / TokenSequence` order on MySQL) plus unique constraints on `(service_id, token_date, serial_no)`, `(token_date, token_no)`, `issue_request_key`, and single `CALLED` token per counter.
- **Working Hours & Service Date Enforcement:** Server-evaluated `Asia/Dhaka` working hours and cutoff dates; historical transactions are never deleted or renumbered.
- **Secure Media Uploads:** Strict extension, MIME-type, and file-size validation with UUID filenames stored outside PHP execution paths.

---

## Testing

The test suite uses **PHPUnit 11** (`tests/Feature/`):

```bash
php artisan test
```

Test coverage includes:
- Authentication, obsolete role blocking, and role isolation (`AuthAndAccessTest`)
- Master setup, icon selection, and 2-role user validation (`MasterDataTest`)
- Token issuance, idempotency, rollback, and `Asia/Dhaka` cutoff boundaries (`TokenIssuanceTest`, `AdvanceScheduleTest`)
- FIFO counter queue lifecycle and MySQL generated-column concurrency (`CounterQueueTest`, `MySqlConcurrencyTest`)
- Kiosk UI, adaptive grids, and double-tap exit (`KioskTest`)
- Display polling, voice announcements, and advertisement scheduling (`DisplayTest`, `VoiceAnnouncementTest`, `DisplayAdvertisementTest`)
- Organization & 80 mm print layout designer (`OrganizationSettingsTest`, `TokenPrintSettingsTest`)
- Reports, CSV sanitization, service-wise resets, production seeding, and User Manual (`ReportsAndCsvTest`, `ServiceTokenResetTest`, `ProductionSeedTest`, `UserManualTest`)

Latest verified local SQLite test run: **71 passed (692 assertions)**, **1 skipped** (`MySqlConcurrencyTest` skips automatically unless `MYSQL_TEST_DATABASE` is configured).

---

## Documentation Links

- [Standing AI & Engineering Rules (`GEMINI.md`)](GEMINI.md)
- [Software Requirements Specification (`docs/01-SRS.md`)](docs/01-SRS.md)
- [Data Flow Diagrams (`docs/02-DFD.md`)](docs/02-DFD.md)
- [Database Design & ERD (`docs/03-DATABASE.md`)](docs/03-DATABASE.md)
- [Development Plan (`docs/04-DEVELOPMENT-PLAN.md`)](docs/04-DEVELOPMENT-PLAN.md)
- [UAT & Release Gates (`docs/05-UAT.md`)](docs/05-UAT.md)
- [Implementation Notes (`docs/IMPLEMENTATION-NOTES.md`)](docs/IMPLEMENTATION-NOTES.md)
- [Production Deployment Guide (`DEPLOYMENT.md`)](DEPLOYMENT.md)
- [Windows Kiosk Setup Guide (`KIOSK-SETUP.md`)](KIOSK-SETUP.md)
- Integrated Help Center: `/manual` (available in-app for authenticated staff)

---

## Maintenance and Contribution

1. Read [`GEMINI.md`](GEMINI.md) before modifying any code.
2. Preserve the monolithic Laravel/Livewire architecture, `Service -> TokenSequence -> Token` locking order, and isolated kiosk/display/print views.
3. Update the corresponding integrated User Manual chapter (`resources/views/manual/chapters/*.blade.php` and `app/Support/UserManual.php`) whenever a feature or workflow changes.
4. Run `npm run build` and `php artisan test` after changes, and keep [`docs/IMPLEMENTATION-NOTES.md`](docs/IMPLEMENTATION-NOTES.md) up to date.

> **License:** No standalone repository `LICENSE` file is defined; `composer.json` carries the default Laravel skeleton `"license": "MIT"` metadata.
