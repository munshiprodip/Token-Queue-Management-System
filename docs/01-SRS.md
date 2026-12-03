# Software Requirements Specification
**Project:** KYAMCH Token & Queue Management System (TQMS)  
**Organization:** Khwaja Yunus Ali Medical College & Hospital  
**Version:** 1.0 — proposed development baseline

## 1. Purpose and scope
Issue paper tokens at configurable physical issuing points (IPD, OPD, Imaging, etc.), manage a shared service-wise FIFO queue across eligible counters, and inform waiting patients through a digital display. Operate on the hospital LAN, without patient/HIS integration. A service may be configured at more than one issuer or counter. An issuer is a physical issuing point, not a user or a service category.

### 1.1 Included
Five master screens (service category, service, token issuer, service counter, user); issuer/counter service assignments embedded in their respective forms; token issue, reprint and cancellation; counter open/close, next, recall, skip, requeue and complete; live display with basic voice/chime; daily dashboard and three simple reports with CSV export.

### 1.2 Excluded
HIS/EMR integration, patient demographics, appointments, payment, clinical triage, VIP/priority queue, SMS, mobile app, online booking, QR codes, feedback, multiple hospitals, granular permission builders, advanced analytics, service transfer and separate display management module. This queue is administrative, not an emergency triage system.

## 2. Actors and authorization
| Capability | ADMIN | COUNTER_OPERATOR |
|---|---|---|
| Master setup/users | Yes | No |
| Cancel waiting token | All | No |
| Open/close/call/recall/skip/complete | No (except recovery below) | Assigned counter and eligible services |
| Requeue skipped token | Recovery only | Assigned eligible counter |
| View queue | All | Assigned services |
| Dashboard/reports | All | Operational counts only |
| Resolve prior-day/stranded token | Yes | No |

Each operational Counter Operator account has one fixed counter assignment; multiple accounts can share a physical counter across shifts. Administrators have no counter assignment. Only one authenticated operator may own an open counter at a time. Enforce authorization server-side, not just menu visibility. The self-service kiosk (`/kiosk/{slug}`) and read-only TV display (`/display`) do not have staff roles; restrict access to the LAN and validate scope on the server.

## 3. Master data requirements
| ID | Screen | Required fields / behavior |
|---|---|---|
| FR-01 | Service Category | Name, display order, active status. Examples OPD, IPD, Imaging. |
| FR-02 | Service | Category, name, unique uppercase token prefix, display order, active status. Example REG, ADM, XR, CT. |
| FR-03 | Token Issuer | Name, unique URL slug (persistent across renames), location, active status, token cutoff time (default 06:00 AM), working start/end time, 24-hour flag, separate assigned service checklist, Copy URL and Open Kiosk actions. Example OPD kiosk (`/kiosk/opd`): registration and OPD billing; Imaging kiosk (`/kiosk/imaging`): X-Ray, CT and MRI. |
| FR-04 | Service Counter | Unique counter code, name, location, active status, assigned service checklist. A counter can serve several services. |
| FR-05 | User | Name, unique username, password, role (`Administrator` or `Counter Operator`), assigned active service counter (required for `Counter Operator`, none for `Administrator`), active status. Admin creates accounts/resets passwords; users may change own password. No public signup. |
| FR-05A | Organization Settings | Single-record admin settings (`organization_name` required, `logo_path` PNG/JPG/JPEG/WebP <= 2MB, optional `subtitle`, `address`, `website` HTTP/HTTPS, `phone`). Cached centrally and invalidated on update; applied dynamically across login, admin, counter, kiosk, display, reports, and thermal receipts. |
| FR-05B | Token Print Settings | Single-record admin 80 mm thermal print designer (`layout_version`, `layout_config` JSON for paper width/margins, global typography, and 18 ordered elements with visibility, font, spacing, border, and logo overrides, plus editable English/Bangla instructions). Includes interactive Live Preview, Reset Selected Element, Reset to Default Template, Test Print (sample only), and Service Date disabled warning. Token number is always printed. |
| FR-05C | Voice Announcement Settings | Admin settings stored on `organization_settings` (`voice_enabled`, `voice_name`, `voice_rate`, `voice_pitch`, `voice_volume`, `voice_repeat_count`), with dynamic browser voice selection, Test Voice, and Reset Defaults. Announces `[Prefix letter-by-letter] [Serial digit-by-digit], counter number [Whole Number].` |
| FR-05D | Display & Advertisement Settings | Admin configuration (`ad_enabled`, `ad_position`, `ad_area_percent`, `ad_default_duration`, `ad_media_fit`, `ad_transition`, `ad_video_audio_enabled`) on `organization_settings` plus `display_media` playlist (JPG/PNG/WebP images, MP4/WebM videos, optional counter scope and Asia/Dhaka start/end dates). Live display uses an independent persistent HTML5 player with voice announcement audio priority and automatic full-width fallback. |

Masters used in transactions must not be hard-deleted. Mapping edits and deactivation must not strand unresolved tokens or disrupt a current counter claim. Use a clear validation error. Keep the prefix immutable once used (simpler than prefix versioning). An inactive category makes its services unavailable to new issuance and normal queue actions; block deactivation if unresolved tokens depend on it. All runtime eligibility checks must include active user, service, category, relevant mapping and issuer/counter as applicable.

## 4. Token issuing (Self-Service Kiosk)
**FR-06**: Login-free self-service kiosks (`/kiosk/{slug}`) are LAN-restricted and display only active services mapped to the active issuer in an adaptive touch-friendly grid, with optional configurable medical icons (generic fallback when unset) and clear bilingual instructions ("Select your desired service" / "আপনার প্রয়োজনীয় সেবা নির্বাচন করুন"). A single tap disables service buttons immediately, validates issuer/category/service/mapping/active-counter on the server, and submits with a unique request ID per attempt; a retried request returns the already-issued token rather than creating another.

**FR-07**: Allocate a sequence per service per calculated token service date (`token_date`); all issuers for that service share the same sequence for the same service date even when their cutoff times differ. Service date = current Asia/Dhaka date + 1 day if current local time >= issuer `token_cutoff_time`, else current Asia/Dhaka date. Validate working hours server-side (normal, overnight with opening inclusive / closing exclusive, or explicit 24-hour) before issuing; outside working hours reject without incrementing sequence (preserving idempotent retries for already-committed keys). Format `PREFIX-001`, `PREFIX-002`, … `PREFIX-1000` (minimum three digits, never truncate). Do not reuse cancelled numbers. Token and sequence update plus ISSUE event commit atomically. Reject issue if no active mapped counter exists; the counter need not be open.

**FR-08**: Save WAITING status before printing. Use isolated print-only 58/80mm receipt CSS (hospital name, prominent token number, service, local issue date/time, issuer/kiosk location, simple wait instruction; no counter number, personal data, or QR code). On the self-service kiosk, printing is invoked automatically once per committed token via Chrome Kiosk Mode (`--kiosk-printing`), then returns to service selection after ~3 seconds. A browser cannot confirm physical printing.

**FR-09**: Admin can cancel any WAITING token via Token Details & Recovery with confirmation and optional short reason, or execute a service-wise reset (`SERVICE_ID + TOKEN_DATE`) via Reports & Recovery → Reset Service Tokens (`Reset Waiting Queue` to cancel WAITING/SKIPPED tokens while preserving sequence and history, blocked if CALLED tokens exist; `Reset Token Sequence` only when zero tokens have been issued for that service date). Historical service dates cannot be reset. Reject cancellation if already called/terminal. Keep audit event and reset history.

## 5. Counter and queue operations
| ID | Action | Rules |
|---|---|---|
| FR-10 | Open counter | Claim ownership for authenticated assigned operator; one owner at a time. Restore own current session after page reload. |
| FR-11 | Call Next | Open owner only, with no current CALLED token. Select oldest WAITING token for today's business date among all active eligible services; order by QUEUED_AT then TOKEN_ID. Atomically assign counter, set CALLED, log CALL. Empty queue returns a friendly message. |
| FR-12 | Recall | Owner only, for current CALLED token; log a new RECALL event, do not change queue position/status or service timing. |
| FR-13 | Complete | Owner only; CALLED -> COMPLETED, store completion timestamp, release current claim. |
| FR-14 | Skip | Owner only; CALLED -> SKIPPED, release current claim. Keep original token number and last counter for history. |
| FR-15 | Requeue | Eligible open counter owner may requeue a SKIPPED token from today, including a token skipped at another eligible counter. Set WAITING, QUEUED_AT = current server time, clear current/last assignment from token row, keep events and first call time. Do not assign to a counter until Call Next. |
| FR-16 | Close counter | Owner only; no current CALLED token. Stop accepting calls. Logout may close an idle counter; if a token is active, block normal logout or retain ownership for recovery. Session expiry does not discard assignments. |
| FR-17 | Recovery | Admin may release an abandoned idle counter or explicitly take a stranded CALLED token to COMPLETED or SKIPPED with a reason, then release ownership. Never silently reassign a current token. Admin can cancel prior-day WAITING or SKIPPED tokens with reason; cannot requeue prior-day tokens into today's queue. All token recovery actions are logged; counter release is recorded in counter audit fields. |

Counter page shows current token, eligible waiting queue, counts, skipped list and action buttons. It is not necessary to select a service before calling: the oldest eligible token wins. Keep state in the database, not a browser session. A CALLED token is considered under service until completed or skipped; no separate in-service status.

### 5.1 Midnight policy
New issues and automatic selection use today's Asia/Dhaka date. Existing CALLED tokens can be completed/skipped after midnight by their counter owner. Previous-day waiting/skipped tokens remain in history and an admin pending list, excluded from new-day automatic calls. If service is still required, the patient receives a new token after the previous one is resolved. No automatic deletion or cancellation. This is a proposed policy that needs hospital approval, especially for 24-hour services.

### 5.2 State rules
WAITING -> CALLED or CANCELLED; CALLED -> COMPLETED or SKIPPED; SKIPPED -> WAITING (same day) or CANCELLED (admin prior-day resolution only); COMPLETED and CANCELLED are terminal. RECALL and REPRINT do not change status. An ISSUE creates WAITING. Each meaningful mutation records the authenticated actor, time and related counter where applicable. A stale action is rejected with refreshed state. All operations use idempotency/request keys where needed for duplicate submissions, especially ISSUE, CALL and RECALL.

## 6. Display
**FR-18**: Read-only full screen displays latest valid call, prominent token/counter, current CALLED token per scoped counter, optional service name and simple bilingual wait instruction. A URL with an explicit allowlisted set of active counter codes supplies scope (e.g. `/display?counters=C05,C06`); missing/invalid scope returns a safe empty/error view, not all hospital data. Admin can copy a display URL from counter setup without another master table. Display only those counters, no patient/employee information. Include last successful refresh and visible offline/reconnecting status. Use LAN access restriction at the web server/firewall.

**FR-19**: Poll approximately every 2–3 seconds. Use committed CALL/RECALL events, overlapping recent-event retrieval and stable event-ID deduplication to announce each new call once per display browser during normal operation; do not repeat on every poll, initial load or ordinary refresh. Ignore calls whose token is no longer CALLED at that counter or which are older than a configurable-in-code freshness window (default 60 seconds). Serialize announcements when simultaneous calls occur; provide Enable Sound button and chime/text fallback if audio unavailable. Test target browser/voice availability. A display should still be usable visually if sound fails. No external TTS service required.

## 7. Dashboard and reports
**FR-20**: Admin dashboard: today issued, waiting, called, completed, skipped, cancelled counts by current status; service-wise totals and prior-day unresolved count. Sum of five status buckets = total issued for the chosen date. Provide a simple list; charts are optional, not required.

**FR-21**: Three reports, filter by business date range and applicable service/category, issuer, counter, status. Daily Token Summary grouped by date/service; Token Details with issue, first call, latest call, complete time, current status and most recent counter (from events if requeued); Counter Performance grouped by completion date and completing counter, completed count, average first-call wait (first_called_at - issued_at), average final service duration (completed_at - latest CALLED_AT). Null timings excluded from averages; label units/definitions. Recalled announcements never restart service timing. Counter report uses the completing counter, not the issuer or every counter that called the token.

**FR-22**: CSV export uses the same filters and calculations as reports; escape formula-like values and authorize exports. Paginate details and cap/stream large exports to avoid memory spikes.

## 8. Nonfunctional requirements
- Browser-based LAN application, desktop/tablet/touch friendly; clear action labels and confirmation for cancel/recovery. Target Chrome/Edge. No heavy frontend framework.
- Aim for <=1 second server response for routine queue actions on normal LAN and <=3 second display polling interval; measure under representative concurrent load, not a guaranteed SLA.
- MySQL InnoDB production database; SQLite local only. Transactions and locks prevent duplicate serials, claims and concurrent owner conflicts. Test real MySQL independently.
- Laravel password hashing, CSRF, rate-limited login, session regeneration, active-account checks, secure cookies and HTTPS for LAN where feasible; protect endpoints and avoid exposing stack traces. Display routes read-only and LAN restricted.
- Daily backup, access-controlled backup storage and tested restore. No hard deletion of history. Retention policy to be confirmed by hospital.
- Browser/server restart must preserve issued tokens, counter claims and statuses. On network failure, do not fabricate a token or claim success; show a retry/reconnect option using the same request ID if result unknown.

## 9. Proposed policy decisions to confirm before live deployment
Service-wise daily sequence, fixed roles, one issuer/counter assignment per user, FIFO across eligible services, no priority or clinical triage, prior-day handling, active-but-closed counter issuance allowed, one operator owner, LAN-scoped display URLs, English/Bangla announcement preference, printer size and data retention. The defaults above are deliberate implementation assumptions, not confirmed hospital rules. No extra screens or features should be added to resolve these unless requested.
