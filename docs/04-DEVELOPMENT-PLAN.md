# Development roadmap

## 1. Stack and project layout
Laravel + Livewire + Tailwind, SQLite local, MySQL/InnoDB production, Ubuntu/Nginx. Select compatible supported versions according to installed PHP and existing dependencies; no speculative version pins. Use Vite build pipeline where the chosen Laravel starter requires it. Keep framework-native folders; add small domain action/service classes for issuance and queue transitions, and tests covering these.

## 2. Build phases
| Phase | Deliverable | Completion gate |
|---|---|---|
| 1 Foundation | Inspect/init repo, compatible dependencies, env example, auth, fixed roles, app layout, migration setup | Fresh local DB, login/logout and deny unauthorized routes |
| 2 Master data | Category, service, issuer, counter, user CRUD with embedded mappings, deactivation validations | Seeded example data; mapping/role tests pass |
| 3 Issuance | Service tiles, counts, daily numbering, receipt, history/reprint/cancel | Issue and retry tests, unique serials, print preview |
| 4 Counter queue | Ownership, FIFO, call/recall/skip/requeue/complete, admin recovery | State transition and real MySQL concurrency tests |
| 5 Display | Scoped full-screen display, poll, announcement handling, offline fallback | Two counters and display synchronize; audio manually verified if possible |
| 6 Reports | Admin dashboard, daily summary, token details, counter performance, CSV | Seeded known counts/timing match; access tests |
| 7 QA/deploy | UAT, bug fixes, cleanup, build, release notes and deployment procedure | All executable checks pass, manual blockers identified |

Complete each phase and test before moving to the next. Continue automatically on safe local work, stop only for a genuinely blocking dependency or permission; never claim a successful test without evidence.

## 3. Suggested pages/routes (names may follow existing conventions)
| Page | Role |
|---|---|
| /login, /profile/password | Staff |
| /admin/dashboard | Admin |
| /admin/categories, /admin/services | Admin |
| /admin/issuers, /admin/counters, /admin/users | Admin |
| /issuer/tokens | Issuer (service tiles, recent history, reprint/cancel) |
| /issuer/tokens/{token}/print | Authorized issuer, read-only receipt |
| /counter/queue | Counter operator (open/close and queue actions) |
| /admin/reports/daily, /admin/reports/tokens, /admin/reports/counters | Admin (token details includes pending/recovery actions) |
| /admin/settings/organization | Admin (single-record Organization Settings & logo upload) |
| /admin/settings/token-print | Admin (single-record Token Print Settings, preview & test print) |
| /admin/settings/voice | Admin (Voice Announcement settings & test voice) |
| /kiosk/{slug} | Public LAN-only self-service kiosk (token issuing only) |
| /display?counters=C05,C06 | LAN-only read-only display |

No extra management pages for mappings, roles, display profiles or events. Counter setup and token details report provide minimal admin recovery controls. Mutation endpoints may be Livewire actions; print and display reads can be normal routes. Authorize every action even when UI hides buttons.

## 4. UI baseline
- Admin: sidebar with dashboard, five master screens and reports; searchable paginated lists, small create/edit forms, service checklists.
- Issuer: header with assigned point, large service tiles, selected service and Issue & Print, recent history; visible failure/retry feedback. No guessed next number before commit.
- Counter: assigned counter header and open status, large current token, Call Next, Recall, Complete, Skip, waiting and skipped lists. Disable invalid actions; server also checks them.
- Display: hospital heading, latest valid called token, counter code, other current calls, high contrast and large text, simple English/Bangla wait text, Enable Sound and connection indicator. No stale token advertised as live after a connection failure.
- Receipt: 58/80mm print style, no navigation or action controls on print.

## 5. Example development data
Use local/testing seed only. Categories OPD, IPD, Imaging; services REG (Registration), OPD (OPD Billing), ADM (Admission), IPB (IPD Billing), XR (X-Ray), CT (CT Scan), MRI, USG. Issuer OPD offers REG/OPD; IPD offers ADM/IPB; Imaging offers XR/CT/MRI/USG. Counters C01 REG, C02 REG/OPD, C03 ADM, C04 IPB, C05 XR, C06 CT/MRI, C07 USG. Create local-only users for each role, using a development credential supplied via environment or generated securely. Never seed example users/services into live DB by default.

## 6. Local setup and CI
Document exact commands matching the generated project (typically composer install, env setup, key generation, SQLite file creation, migrate, local seed, npm ci, npm run build, php artisan serve, php artisan test). Never assume dependencies are installed. Add automated unit/feature tests and an opt-in isolated MySQL integration suite; parallel tests need separate test databases. Do not use migrate:fresh outside a disposable test DB. Record actual commands and results in implementation notes.

## 7. Production deployment checklist
- Verify host PHP/extensions, web server, database versions and compatible application dependencies. Install locked production dependencies, build assets, set APP_ENV=production and APP_DEBUG=false, APP_URL and timezone behavior, dedicated least-privilege MySQL account, unique app key and secret env permissions.
- Set Nginx root to Laravel public directory, deny sensitive files, configure PHP-FPM and HTTPS/internal DNS as available; restrict display and application to hospital LAN. Check CSRF/session settings and writable storage/cache only. Never expose database publicly.
- Back up DB before migration; apply non-destructive migrations with authorization; provision admin via secure documented command or controlled workflow (no hardcoded default). Configure initial category/service/issuer/counter/users through UI.
- Configure operating-system printer drivers, receipt paper width and browser print settings. TV browser opens scoped display URL, user enables sound and tests voice availability; avoid multiple loud displays in same physical area.
- Verify daily backup and test restore on isolated DB; verify browser refresh, network interruption, server restart and midnight behavior. Record actual outstanding manual checks.
- Run UAT on real MySQL and hospital-like LAN. Do not deploy until policy defaults, printer behavior and display sound are approved. Rollback must preserve committed token data; plan DB restoration only with authorized recovery and data-loss assessment.
