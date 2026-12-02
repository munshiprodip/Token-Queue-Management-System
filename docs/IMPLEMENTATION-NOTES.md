# Implementation Notes — KYAMCH TQMS

## 1. Installed Versions
- **PHP:** 8.2.33
- **Laravel:** 12.12.2 (`laravel/framework` v12.74.0)
- **Livewire:** v4.4.10
- **Tailwind CSS:** v4.0.0 (`@tailwindcss/vite` v4.0.0, `vite` v7.3.8)
- **Node / npm:** v26.7.0 / 11.19.0
- **Local DB:** SQLite (`database/database.sqlite` with `WAL` journal mode and `5000ms` busy timeout)

## 2. Key Architectural & Policy Decisions
- **Ten Domain Tables:** `tq_service_categories`, `tq_services`, `tq_issuers`, `tq_issuer_services`, `tq_counters`, `tq_counter_services`, `users`, `tq_token_sequences`, `tq_tokens`, `tq_token_events` (plus Laravel's `sessions`, `cache`, `jobs`, `migrations`).
- **Circular FK Ordering:** `users.counter_id` FK is added after `tq_counters` creation in `2026_01_01_000001_create_tqms_master_tables.php` and dropped first in `down()` so fresh migrate and rollback work cleanly on both SQLite and MySQL.
- **At Most One CALLED Token per Counter (DB-level):**
  - SQLite: partial unique index `tq_tokens_one_called_per_counter` on `(counter_id) WHERE status = 'CALLED' AND counter_id IS NOT NULL`.
  - MySQL/MariaDB: stored generated column `active_called_counter_id` with unique index `tq_tokens_one_called_per_counter`.
- **Transaction & Locking Strategy (`App\Support\DbTransaction`):**
  - On MySQL/MariaDB: `DB::transaction(..., 5)` with `lockForUpdate()` in consistent lock order: `Counter` -> `Service` (ascending ID) -> `Token` / `TokenSequence`.
  - On SQLite: `BEGIN IMMEDIATE` with bounded retries when outside a test transaction, falling back to savepoints inside `RefreshDatabase` tests.
- **Timezones:** All database datetimes are stored in UTC (`APP_TIMEZONE=UTC`). Business dates (`token_date`) and UI/CSV timestamps are computed and displayed in `Asia/Dhaka` via `App\Support\TqmsTime`.
- **Security:** Public registration is disabled; `EnsureUserIsActive` terminates sessions of deactivated users immediately; `EnsureUserHasRole` and per-component/controller checks enforce role and ownership server-side; CSV exports neutralize formula-like prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`).

## 3. Commands Executed & Test Results
- `php artisan migrate:fresh`, `php artisan migrate:rollback`, `php artisan migrate` — passed on SQLite.
- `php artisan db:seed --class=LocalDemoSeeder` — seeded local demo categories, services, issuers, counters, and role accounts.
- `npm run build` — Vite production build succeeded (`public/build/manifest.json`, `69.43 kB` CSS, `59.22 kB` JS).
- `php artisan test` — **57 passed (527 assertions)** on SQLite (including `ProductionSeedTest`, `ServiceManager` icon validation, kiosk adaptive grid tests, and Change Request 09 two-role/migration tests); **1 skipped** (`MySqlConcurrencyTest` when `MYSQL_TEST_DATABASE` is not configured).
- **Change Request 11 (Queue Display Advertisement & Media Management) Applied:**
  - Added `ad_*` display advertisement settings to `organization_settings` and created `display_media` table (`2026_01_01_000011_add_display_advertisement_settings.php`), `App\Models\DisplayMedia`, and `App\Services\DisplayAdvertisementService` (forever-cached settings, MIME/size validation, `display-media` local public storage, unreferenced file cleanup, counter-scope & `Asia/Dhaka` schedule filtering, and `configSignature` hashing).
  - Added Admin `Settings -> Display & Advertisement` (`DisplaySettingsManager`) with Display Configuration, live split-screen Layout Preview, and Media Playlist management (upload, edit, reorder, activate/deactivate, delete).
  - Updated `config/livewire.php` temporary upload max size to `100 MB` (`102400` KB) + `webm` preview mime and linked `public/storage` for direct Nginx static/range-request delivery.
  - Extended `DisplayController` and `resources/views/display/show.blade.php` with an independent, persistent HTML5 image/video playlist controller (`syncAdvertisementConfig` keyed by `signature` so queue polling never restarts active media), responsive Left/Right/Bottom split-screen layout, voice-priority audio ducking (`syncVideoAudio`), and automatic full-width fallback when disabled or unplayable.
- **Change Request 10 (Complete Admin Panel UI/UX Redesign) Applied:**
  - Centralized design tokens (`#101929`, `#00796B`, `#00534C`, `#EFF3F8`, `#FFFFFF`, `#0F172A`, `#64748B`, `#DCE5EC`, `#16A34A`, `#D97706`, `#DC2626`) in `resources/css/app.css` and built reusable Blade components under `resources/views/components/ui/` (`nav-icon`, `button`, `page-header`, `stat-card`, `badge`, `card`, `drawer`, `modal`, `empty-state`, `toast`, `switch`).
  - Redesigned `resources/views/layouts/app.blade.php` with a collapsible desktop sidebar (`260px` expanded / `72px` collapsed with `localStorage` persistence, hover/focus tooltips, independently collapsible menu groups, auto-expanded active group, mobile off-canvas drawer) and a compact top bar with dynamic organization branding, business date, and account dropdown (`Change Password`, `Sign Out`).
  - Redesigned all 5 Master Setup pages (`CategoryManager`, `ServiceManager`, `IssuerManager`, `CounterManager`, `UserManager`) into full-width table workspaces with search/status/category/role filters, record counts, pagination, and right-side Add/Edit drawers (`<x-ui.drawer>`).
  - Redesigned `Dashboard`, `DailySummaryReport`, `TokenDetailsReport` (added token number search), `CounterPerformanceReport`, `OrganizationSettingsManager` (added live branding preview), `TokenPrintSettingsManager`, and `VoiceSettingsManager`.
  - Kept `layouts/kiosk.blade.php`, `self-service-kiosk.blade.php`, `display/show.blade.php`, and `partials/token-receipt.blade.php` isolated.
- **Change Request 09 (Remove Obsolete Token Issuer User Role) Applied:**
  - Removed `UserRole::ISSUER` from `App\Enums\UserRole` (leaving `ADMIN` and `COUNTER_OPERATOR`), added `App\Casts\SafeUserRoleCast` and `User::roleLabel()` so historical deactivated `'ISSUER'` user rows never raise `ValueError` on hydration.
  - Updated `UserManager`, `MasterDataService::saveUser()`, `AuthController`, and `EnsureUserIsActive` to remove `Assigned Token Issuer`, require an active `Assigned Service Counter` only for `COUNTER_OPERATOR`, clear irrelevant assignments on role change, reject `'ISSUER'` submissions, and block/terminate sessions for obsolete `'ISSUER'` accounts.
  - Removed obsolete `/issuer/*` routes, `TokenIssuance` desk Livewire component, `TokenPrintController`, `issuer/print.blade.php`, and `TokenIssuanceService::issueToken()` / `recordReprint()` while preserving all `tq_issuers` master, `/kiosk/{slug}`, silent printing, and reporting features.
  - Added backward-compatible migration `2026_01_01_000010_deactivate_obsolete_issuer_users.php` to deactivate existing `'ISSUER'` users, clear `issuer_id`, and delete their sessions without deleting user rows or historical tokens/events; removed `issuer.opd` / `issuer.imaging` from `LocalDemoSeeder`.
- **Kiosk UI/UX Redesign Applied:**
  - Added nullable `icon` column to `tq_services` (`2026_01_01_000009_add_icon_to_tq_services_table.php`), `App\Support\ServiceIcons` (16 offline inline SVG medical/general icons + search/validation), and `<x-service-icon>` Blade component with generic medical cross fallback.
  - Updated `MasterDataService::saveService()` and `ServiceManager` with a searchable icon picker grid and server-side icon key validation; updated `LocalDemoSeeder` to assign demo service icons.
  - Redesigned `resources/views/layouts/kiosk.blade.php` and `resources/views/livewire/kiosk/self-service-kiosk.blade.php` using the hospital teal palette (`#EDF3F7`, `#006B5C`, `#00534C`, `#E2F5F1`, `#DCE5EC`), 3-section Organization Header (preserving `#kiosk-org-logo` double-tap exit), `#00534C` bilingual Token Service Date banner, adaptive centered service grids (1..6 and >6 services), processing indicator, success card, closed state, and footer while keeping all issuance/printing logic intact.
- **Change Request 07 (Touch-Screen Kiosk Exit on Logo Double Tap) Applied:**
  - Added hidden `pointerup` double-tap (`40–400 ms`) handler on `#kiosk-org-logo` in `self-service-kiosk.blade.php` with `touch-action: manipulation` (no zoom, no visible exit button/tooltip/dialog), blocked while `submitting`, `printing`, or `$wire.issuedReceipt` is active.
  - Added offline Manifest V3 Chrome extension (`kiosk-extension/manifest.json`, `content.js`, `background.js`) with `permissions: []` that validates `/kiosk/{slug}` origin/path and closes only the requesting window via `chrome.windows.remove(sender.tab.windowId)`.
  - Documented one-time extension installation in `KIOSK-SETUP.md`.
- **Change Request 06 (Customizable 80 mm Thermal Token Print Designer) Applied:**
  - Added `layout_version` and `layout_config` JSON to `token_print_settings` (backfilling existing boolean toggles safely) and `App\Support\TokenPrintLayout` with allowlisted fonts/styles/alignments, paper+margin validation, and `mergeWithDefaults()`.
  - Locally hosted open-source WOFF2 web fonts (`Roboto`, `Inter`, `Noto Sans Bengali`, `Hind Siliguri`) under `public/fonts/` with `public/fonts/fonts.css` and `LICENSES.txt` (zero CDN dependency); kiosk and print views await `document.fonts.ready` and logo load before printing.
  - Redesigned `TokenPrintSettingsManager` into a two-panel visual designer (Paper & Global Layout, Ordered Elements with Move Up/Down, Selected Element Properties with Inherit Global, Reset Selected Element, Reset to Default Template, interactive Live Preview, and isolated Test Print).
- **Change Request 05 (Humanized Voice Announcement) Applied:**
  - Added `voice_enabled`, `voice_name`, `voice_rate` (`0.90`), `voice_pitch` (`1.00`), `voice_volume` (`100`), and `voice_repeat_count` (`1`) to `organization_settings`, managed via `App\Services\VoiceSettingsService` (forever-cached with immediate invalidation).
  - Added `App\Support\VoiceAnnouncementFormatter` producing `[Prefix letter-by-letter] [Serial digit-by-digit], counter number [Whole Number].` (e.g. `"R E G zero zero five, counter number three."`).
  - Added Admin `Settings -> Voice Announcement` (`VoiceSettingsManager`) with dynamic `speechSynthesis.getVoices()` + `voiceschanged` loading, Test Voice, Save Settings, and Reset Defaults.
  - Updated `DisplayController::poll` and `resources/views/display/show.blade.php` to sync `voice_settings` and `announcement_text`, prioritize natural/neural English female voices with fallback, and play queued announcements sequentially with repetition and chime.
- **Change Request 04 (Dynamic Token Print Settings) Applied:**
  - Added single-row `token_print_settings` table (15 boolean visibility toggles + `english_instruction` and `bangla_instruction`) and `App\Services\TokenPrintSettingsService` (forever-cached with immediate invalidation).
  - Created shared thermal receipt partial `resources/views/partials/token-receipt.blade.php` used identically by Live Preview, Test Print (`SAMPLE / TEST TOKEN`), kiosk silent printing, and staff reprinting.
  - Added Admin `Settings -> Token Print Settings` (`TokenPrintSettingsManager`) with grouped switches, Service Date disabled warning, Live Preview, Save Settings, Reset Defaults, and Test Print.
- **Change Request 03 (Dynamic Organization Settings) Applied:**
  - Added single-record `organization_settings` table (`organization_name`, `logo_path`, `subtitle`, `address`, `website`, `phone`, `updated_by`) seeded with initial hospital name.
  - Added `App\Services\OrganizationSettingsService` (forever-cached with immediate invalidation on update/logo removal, in-memory request deduplication, safe `public/organization-logos` storage & cleanup) and `/organization/logo` serving endpoint (`OrganizationLogoController`) with version query cache-busting.
  - Added Admin `Settings -> Organization Settings` (`OrganizationSettingsManager`) and replaced hardcoded branding across login, layouts, dashboard, reports, thermal receipts, kiosk (`wire:poll.5s`), and TV display (`/display/poll`).
- **Change Request 02 (Advance Token Issuing & Dynamic Working Hours) Applied:**
  - Added `token_cutoff_time` (default `06:00:00`), `work_start_time`, `work_end_time`, and `is_24_hours` to `tq_issuers`.
  - Added `App\Support\IssuerSchedule` for centralized `Asia/Dhaka` service-date calculation (`>= cutoff` -> `+1 day`) and working-hours validation (normal, overnight, and 24-hour; opening inclusive, closing exclusive).
  - Updated `TokenIssuanceService` to enforce working hours server-side before sequence allocation (preserving idempotent retries after closing), calculate service date per issuer cutoff, and share `TOKEN_DATE + SERVICE_ID` sequences across issuers.
  - Updated `SelfServiceKiosk` (`wire:poll.5s`) to display the bilingual Token Service Date, show `"Token Issuing Closed"` outside working hours, and print distinct `SERVICE DATE` and `Issued Date` / `Issued Time` on the thermal receipt.
  - Updated `Dashboard` and `TokenDetailsReport` / CSV export to differentiate tokens scheduled for a service date, tokens actually issued on a date, and advance-issued future tokens.
- **Change Request 01 (Self-Service Kiosk) Applied:**
  - Added `tq_issuers.slug` (backfilled safely for existing issuers, persistent across renames) and made `tq_tokens.issued_by`, `tq_tokens.last_updated_by`, and `tq_token_events.action_by` nullable for kiosk transactions (recreating SQLite's `tq_tokens_one_called_per_counter` partial unique index after table rebuild).
  - Added `/kiosk/{slug}` (`App\Livewire\Kiosk\SelfServiceKiosk`) with full-screen bilingual UI, single-tap issuance, client/server duplicate prevention, isolated `@media print` 58/80mm receipt, and ~3-second auto-reset.
  - Updated Issuer Master (`IssuerManager`) with slug, Copy URL, and Open Kiosk controls; updated Token Details report & CSV to show `Self-Service Kiosk` when `issued_by` is null; created `KIOSK-SETUP.md`.
- **Corrective Audit Fixes Applied:**
  - `QueueService::scopedKey` and `TokenIssuanceService` event `request_key`s now use `hash('sha256', ...)` (exact 64-char digest) to prevent truncation/overflow on 64-char keys in MySQL strict mode.
  - `MasterDataService::saveService` now blocks moving a service with unresolved tokens (`WAITING`, `CALLED`, `SKIPPED`) to an inactive category.
  - Removed unused Laravel scaffolding (`resources/views/welcome.blade.php`, `tests/Unit/ExampleTest.php`, `database/factories/UserFactory.php`).
  - Added regression tests for simulated failure rollback before commit (`U09`) and moving unresolved services to inactive categories.

## 4. Unresolved Limitations / Manual Gates
- **Real MySQL Concurrency Gate (C01–C09):** MySQL server is not installed/running in this local Windows environment. Run `tests/Feature/MySqlConcurrencyTest.php` against a dedicated MySQL/InnoDB test database before production go-live.
- **Live Browser / Physical Printer / Audio:** Chrome DevTools remote debugging was unavailable in this environment (`DevToolsActivePort` not found), so live browser interaction, physical 58/80mm receipt printing, and TV browser TTS/chime audio remain manual verification gates before production release.
- **Production Provisioning:** Never run `LocalDemoSeeder` in production (`app()->isProduction()` throws an exception). Use `php artisan tqms:create-admin` to provision the initial administrator account.
