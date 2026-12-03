# Database design and ERD

Ten domain tables, logical names shown in lowercase for Laravel portability. Use bigint primary keys, foreign keys with restrictive deletion for historical references, conventional created_at/updated_at where appropriate, and UTC datetime timestamps with consistent precision. Use booleans for active flags. Migrations are authoritative; this document describes requirements, not prewritten SQL.

## 1. Data dictionary
| Table | Required columns (besides id and applicable timestamps) | Constraints / notes |
|---|---|---|
| tq_service_categories | name, display_order, is_active | unique name |
| tq_services | category_id, name, token_prefix, icon nullable, display_order, is_active | unique prefix, unique(category_id,name); uppercase ASCII letters/digits, 1–8 chars; prefix immutable after first issue; optional predefined medical icon key |
| tq_issuers | name, slug, location, is_active, token_cutoff_time, work_start_time nullable, work_end_time nullable, is_24_hours | unique name, unique slug (persistent kiosk URL); cutoff default 06:00:00; working hours required unless is_24_hours |
| tq_issuer_services | issuer_id, service_id | unique pair; no separate setup page |
| tq_counters | code, name, location, is_active, is_open, operator_user_id nullable, opened_at nullable, last_action_by nullable, last_action_at nullable, last_action_reason nullable | unique code; is_open and owner consistent; one open counter per operator; recovery uses reason |
| tq_counter_services | counter_id, service_id | unique pair |
| users | name, username, password, role, issuer_id nullable, counter_id nullable, is_active, remember_token nullable | unique username; role and assignment consistency; Laravel auth model |
| tq_token_sequences | service_id, token_date, last_serial | unique(service_id,token_date); unsigned serial |
| tq_tokens | token_date, token_no, serial_no, service_id, issuer_id, counter_id nullable, status, issued_by nullable, issued_at, queued_at, first_called_at nullable, called_at nullable, completed_at nullable, last_updated_by nullable, last_updated_at, issue_request_key | unique(service_id,token_date,serial_no), unique(token_date,token_no), unique(issue_request_key); null issued_by/last_updated_by for kiosk |
| tq_token_events | token_id, event_type, old_status nullable, new_status, counter_id nullable, action_by nullable, action_at, reason nullable, request_key nullable | unique request_key when non-null; append-only; stable unique id; ISSUE, CALL, RECALL, SKIP, REQUEUE, COMPLETE, CANCEL, REPRINT; null action_by for kiosk |
| organization_settings | organization_name, logo_path nullable, subtitle nullable, address nullable, website nullable, phone nullable, voice_*, ad_*, updated_by nullable | single-row organization branding, voice, and display advertisement settings; updated_by FK to users (nullOnDelete) |
| token_print_settings | layout_version, 15 boolean visibility flags, english_instruction nullable, bangla_instruction nullable, layout_config json nullable, updated_by nullable | single-row thermal print layout & instruction settings; updated_by FK to users (nullOnDelete) |
| display_media | title, media_type, file_path, duration_seconds nullable, display_order, counter_scope json nullable, start_date nullable, end_date nullable, is_active, created_by nullable | ordered queue display advertisement images & videos; optional counter scope and Asia/Dhaka date window; created_by FK to users (nullOnDelete) |
| tq_service_token_resets | service_id, token_date, reset_type, previous_sequence, new_sequence, affected_tokens_count, reason, reset_by, request_key unique, reset_at | audit history for service-wise waiting queue and unused sequence resets; restricts delete on service/user |

Use `users` rather than `tq_users` to follow Laravel conventions. Framework migrations, sessions, and cache tables are allowed and not part of the ten-domain-table count. Create circular foreign keys (users/counters) in a later migration or use SQLite-compatible migration order/DDL; test fresh install and rollback on both engines. Keep one source of truth for user role and assignment. No separate role, queue, display, or print-job table.

## 2. ERD
```mermaid
erDiagram
    tq_service_categories ||--o{ tq_services : contains
    tq_issuers ||--o{ tq_issuer_services : offers
    tq_services ||--o{ tq_issuer_services : mapped
    tq_counters ||--o{ tq_counter_services : handles
    tq_services ||--o{ tq_counter_services : mapped
    tq_counters o|--o{ users : assigned_to
    users o|--o| tq_counters : owns_open_counter
    tq_services ||--o{ tq_token_sequences : numbers
    tq_services ||--o{ tq_tokens : queued_for
    tq_issuers ||--o{ tq_tokens : issues
    tq_counters o|--o{ tq_tokens : serves
    users ||--o{ tq_tokens : issues
    tq_tokens ||--o{ tq_token_events : history
    users ||--o{ tq_token_events : acts
    tq_counters o|--o{ tq_token_events : associated
    tq_services ||--o{ tq_service_token_resets : resets
    users ||--o{ tq_service_token_resets : executes
```

## 3. Integrity and indexes
- Enforce operational role values `ADMIN` and `COUNTER_OPERATOR` (plus five token statuses) in the domain layer; legacy `ISSUER` accounts from prior deployments are deactivated by migration `2026_01_01_000010_deactivate_obsolete_issuer_users` and blocked from authentication while preserving historical records until explicitly reassigned by an Admin. `ADMIN` has no counter assignment; `COUNTER_OPERATOR` has an active counter assignment; `users.issuer_id` remains nullable/cleared for backward compatibility. An open counter has one owner; a closed counter has no owner. Unique nullable operator_user_id can enforce ownership uniqueness.
- Token has immutable business date, serial, issue identity and service. `counter_id` is required for CALLED; clear it on requeue. COMPLETED and SKIPPED retain last counter. First-called timestamp is set once, latest called timestamp updates only on CALL, not RECALL. On requeue keep historical timing until next claim; queued_at controls FIFO. Store reasons on recovery and cancellation events.
- Enforce at most one CALLED token per counter at DB level in addition to transactional counter locks: MySQL nullable generated column returning counter_id only for CALLED, unique index; SQLite partial unique index on counter_id WHERE status='CALLED'. Use engine-appropriate migration SQL and tests. Do not add a redundant live-claim table.
- Index tokens `(token_date,status,service_id,queued_at,id)`, `(counter_id,status)`, `(issuer_id,token_date)`, `(completed_at,counter_id)` and events `(token_id,id)`, `(counter_id,event_type,id)`, `(action_at)`. Verify query plans at representative data size; avoid excessive indexes.
- Keep historical master names available by never hard-deleting used records; master renames affect historical report labels, an intentional simplification. Token number itself never changes.

## 4. Issuance transaction
1. Authenticate, validate actor and request UUID. If key exists, authorize its original token and verify request parameters match; return existing token (not a new number). Reject a key reused for a different operation, actor or target.
2. Start transaction. Lock service row and revalidate active category, issuer mapping and at least one active mapped counter. Configuration writers must use the same service guard locks before changing eligibility; acquire multiple service IDs in ascending order. Protect related master changes with compatible locking and recheck after lock acquisition.
3. Find or safely create today's sequence row (unique service/date); lock it and increment. Construct prefix plus serial with minimum width 3. Use server-local business date derived once per request.
4. Insert WAITING token and ISSUE event with unique request key; commit. Return printable receipt only after commit. Unique-key conflict caused by a retried request resolves to existing authorized token. Other failures roll back sequence and token together.

## 5. Queue transaction and concurrency
- All normal counter actions first lock the counter row, revalidate owner and assigned active user, then serialize eligibility changes using relevant service guard locks in ascending service ID order, recheck active mappings, and lock target token rows. Any master operation needing counter and service locks must use that same counter-before-service order (multiple counters ascending). Do not lock arbitrary rows in inconsistent order. Use bounded deadlock retries and surface a retryable failure if exhausted.
- Call Next checks no CALLED token exists for counter, queries oldest eligible WAITING token today ordered by queued_at,id, locks it, rechecks status, assigns counter and status, updates timestamps, inserts CALL event in one transaction. With competing counters, service guards and row locks serialize claims, preserving FIFO selection. Do not skip a locked earlier eligible token just to gain throughput. Return empty result if none eligible. A simultaneous call on the same counter returns current-token conflict or prior successful request result, not a second token.
- Skip/complete require token CALLED and owned by current counter; requeue requires SKIPPED, eligible service, today. Requeue releases assignment, appends event and resets queue entry time. Admin cancellation/recovery revalidates role and state. For admin takeover, lock counter and relevant services before token. Do not change counter assignment or release ownership silently.
- Every request key must be scoped to actor and intended action/target; on repeated key return prior result or current state with acknowledgement, never repeat mutation or announcement. Generate a new key only for intentional new action. A stale UI request must include expected token identity where applicable; never complete the wrong current token after a retry.
- For SQLite, use a correctly implemented immediate write transaction or equivalent serialized write strategy with busy timeout/bounded retries, not SELECT FOR UPDATE (unsupported). Verify rollback and lock behavior; do not assume Laravel nested transactions correctly track manual BEGIN. Prefer MySQL test integration for real concurrency. Use unique constraints as final defenses in both engines.

## 6. Display event retrieval
Return current CALLED tokens and scoped recent CALL/RECALL events. Filter invalid or stale claims. A naïve cursor of MAX(id) may miss a late commit with a lower auto-increment ID. For the short freshness window, query recent committed events with overlap, and deduplicate by event ID in the browser (bounded seen IDs, scoped per display). Initialize baseline on first successful poll without announcing historic events; retain seen state across ordinary reload in the same browser session, discard expired calls and announce new valid calls in order. Do not falsely promise exactly-once audio across device crashes. Polling must never mutate token status.

## 7. Master consistency and recovery
Block deactivation/removal that would leave any unresolved WAITING/SKIPPED/CALLED token without an eligible path, including prior-day unresolved tokens; block deactivation of an open counter or its owner, and mapping removal affecting current claims. Also block disabling an active service/category with unresolved tokens. Use the same transaction locking discipline as issuance/queue operations. For a waiting service, an active mapped counter suffices even when closed. Avoid physical deletion of referenced master records. Store only token operational data, no patient information.
