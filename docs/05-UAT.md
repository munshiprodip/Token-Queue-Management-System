# User Acceptance Testing and release gates

Use an isolated test database. Use deterministic fixtures and freeze time where practical. Record actual pass/fail/not-run evidence in implementation notes; do not mark tests passed merely because code exists. For real parallel tests, use independent processes/connections and a barrier to start competing operations. SQLite alone is insufficient for production concurrency approval.

| ID | Scenario | Expected result |
|---|---|---|
| U01 | Fresh install, migrate, local seed, login as each role | App works; correct home and menu; no public signup |
| U02 | Create/edit masters and mappings | Valid data saved; duplicates and invalid assignments rejected |
| U03 | Try issuing/viewing a service assigned to another issuer, including direct request | Denied server-side |
| U04 | Inactive user/category/service/issuer, missing active mapped counter | New issue rejected; closed but active mapped counter allows issuance with notice |
| U05 | Issue REG from two issuers sequentially | REG-001 and REG-002 in same service queue |
| U06 | Issue XR on same day | XR-001 independent sequence |
| U07 | Issue serial 1000 | Prefix-1000, no truncation |
| U08 | Retry issue request with same key; try key for different service/actor | Same token returned only for same authorized request; no extra number; mismatch rejected |
| U09 | Simulated failure after serial allocation before commit | No token or sequence increment survives; retry succeeds |
| U10 | Print preview, cancel browser dialog, then reprint | Original token remains; no new sequence; event recorded |
| U11 | Issuer cancel own WAITING token; try other user's or CALLED token | Only allowed transition succeeds; cancelled number never reused |
| U12 | Open counter with two different operators assigned to it | Single owner; unauthorized second operator cannot mutate queue |
| U13 | Call Next at multi-service counter | Oldest eligible queued_at/id wins; unrelated service never claimed |
| U14 | Call when queue empty or current token exists | Friendly empty or conflict result; no extra claim |
| U15 | Recall current token twice deliberately | Two distinct recall events; no timing/status change; duplicate request retry adds no event |
| U16 | Complete current token | Completed timestamp and event stored; counter can call next |
| U17 | Skip and requeue | Same number, WAITING at end, no assignment until next call |
| U18 | Complete/skip/requeue/cancel invalid or stale token | Rejected without state change |
| U19 | Close idle counter; attempt close with current CALLED token | Idle close succeeds; active close blocked |
| U20 | Reload, logout, session expiry and restart during active token | Persisted owner/current token; no silent loss; admin recovery with reason available |
| U21 | Try deactivating last eligible counter, service/category with pending tokens, open owner or active mapping | Reject unsafe change; safe unrelated edit succeeds |
| U22 | Issue just before and just after Dhaka midnight | New date restarts sequence; history remains; correct UTC/local display |
| U23 | Prior-day CALLED, WAITING and SKIPPED tokens at midnight | CALLED can finish; old waiting/skipped not auto-called; admin resolves explicitly |
| U24 | Display for C05,C06; another counter calls | Only scoped counter data and announcements; invalid/missing scope safe |
| U25 | Poll repeated events, reload, overlapping commits, recall and multiple calls | No repeat per event in normal session; new valid events not lost by lower late-commit ID; audio queued |
| U26 | Network/DB interruption during issue, call and display | No fabricated success, safe retry; offline warning; restored state accurate |
| U27 | Known seeded token statuses and timing fixtures | Dashboard totals reconcile, report filters/timing correct; CSV matches |
| U28 | Unauthorized direct routes/Livewire actions/print/exports; inactive account with old session | Denied; no IDOR, no role bypass |
| U29 | CSV names starting with formula-like characters | Export neutralizes spreadsheet formulas |
| U30 | Backup and restore on isolated environment | Restored tokens, events, sequences and owners match source |
| U31 | Open `/kiosk/{slug}` without login; tap service once; verify inactive/invalid slug blocked | Active assigned services shown; single tap issues one token, triggers isolated print once, and returns to selection after ~3s; inactive/invalid slugs rejected |
| U32 | Advance token cutoff & dynamic working hours (normal, overnight, 24h, closed state, future queue isolation) | Service date rolls to +1 day at cutoff; closed outside working hours with no sequence increment; future tokens excluded from today's Call Next until service date |
| U33 | Admin updates Organization Settings and logo; check login, kiosk, display, reports, and thermal receipt | Cached settings invalidate immediately; logo/name/subtitle sync on kiosk & display without manual refresh; empty optional fields hidden on receipts |
| U34 | Admin customizes 80mm paper/margins, element visibility, ordering, fonts/borders, uses Test Print & Reset | Live preview & kiosk/reprint match saved layout; dangling separators suppressed; Test Print creates no tokens; token number always printed |
| U35 | Admin configures Voice Announcement settings & tests voice; display announces `[Prefix] [Digits], counter number [N].` | Dynamic prefix/digit/counter formatting accurate; natural English female voice prioritized with fallback; sequential queue & event-ID deduplication preserved |
| U36 | Kiosk hidden logo double-tap exit (single tap, double tap, blocked during issue/print, MV3 extension) | Single tap does nothing; double tap within 400 ms dispatches `tqms-kiosk-exit` (blocked while `submitting`/`printing`); MV3 extension closes only the requesting kiosk window |
| U37 | Kiosk UI/UX redesign & configurable service icons (Admin icon picker, null fallback, 1..7+ adaptive grids, closed/issued states) | Admin selects/clears searchable service icons; invalid icon key rejected; kiosk displays adaptive centered grids for 1..N services, fallback icon when null, bilingual date banner, and working-hours closed screen |
| U38 | Queue display advertisements (upload, schedule, counter scope, split-screen, audio priority, fallback, non-interrupted playback) | Admin configures Left/Right/Bottom layout and media playlist; display filters by counter scope and Asia/Dhaka dates; queue updates never restart active ads; announcements mute video audio and restore after completion; disabled/empty/failed media restores full-width queue |
| U39 | Service-wise token reset (Reset Waiting Queue, Reset Token Sequence, concurrency lock, stale confirmation, audit history) | WAITING/SKIPPED cancelled with audit events while COMPLETED/sequence/other services/future dates remain untouched; CALLED tokens block queue reset; sequence reset allowed only with 0 issued tokens; historical dates blocked; stale confirmation & duplicate key handled safely |

## Real MySQL concurrency gate
| ID | Parallel operation | Required invariant |
|---|---|---|
| C01 | At least 20 simultaneous distinct issue requests for one service/date across issuers | One committed token per request, unique contiguous serials for successful requests, matching sequence and ISSUE events |
| C02 | Parallel same request-key issuance | Exactly one token and one ISSUE event; authorized retry gets existing token |
| C03 | Two counters Call Next for same service, multiple waiting tokens | Distinct tokens; FIFO claim order, one CALLED per counter |
| C04 | Two Call Next requests for same counter, including same-key retry | At most one active claim; no duplicate CALL event for same key |
| C05 | Competing call/cancel of same token | Exactly one legal transition wins; losing operation refreshes/errors; event and state consistent |
| C06 | Simultaneous open requests from different users | Single owner |
| C07 | Concurrent issue and disabling last mapped counter/service; mapping removal and call | No unresolved token stranded, no invalid claim; safe operation or validation rejection |
| C08 | Competing requeue/complete or repeated stale action | No illegal state change; original number unchanged |
| C09 | Direct database attempts to violate token uniqueness or active-claim uniqueness | Constraints reject writes on MySQL and SQLite |

## Manual verification before release
- Print actual receipts on selected 58/80mm printer; check legibility, browser dialog, repeat print and failure handling. Browser preview is not physical verification.
- Open issuer, two operator browser sessions and a scoped TV display at once. Issue -> call -> recall -> skip -> requeue -> call -> complete; see changes within target poll interval.
- Confirm audio behavior in target Chrome/Edge browser, including autoplay permission, installed voice and selected language; verify silent visual fallback.
- Confirm approved policies: midnight/24-hour operations, service prefixes, roles, counter opening, display scope, retention, no patient-identifying data.
- Measure response and display polling under representative load; verify backup, restore, HTTPS/LAN access, production setup, and no development credentials.

## Release gates
1. All automated feature tests and asset build pass. 2. MySQL concurrency gate passes on production-equivalent engine. 3. Manual printer/display/LAN checks complete. 4. Business policies approved. 5. No known critical authorization, integrity or data-loss defects. If any gate is unavailable or fails, mark it explicitly and do not claim production readiness.
