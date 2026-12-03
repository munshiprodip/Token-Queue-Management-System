# KYAMCH Token & Queue Management System — AI development instructions

## Mission
Build a small, reliable, LAN-based queue application for Khwaja Yunus Ali Medical College & Hospital. Keep the product simple and finish the actual workflows, not just scaffolding or mockups.

## Read before changing code
- `docs/01-SRS.md` — scope, requirements, business rules and acceptance criteria.
- `docs/02-DFD.md` — context, data flows and lifecycle.
- `docs/03-DATABASE.md` — proposed ten-table model, constraints and concurrency.
- `docs/04-DEVELOPMENT-PLAN.md` — implementation order, testing and deployment.
- `docs/05-UAT.md` — test scenarios and release gates.
- `prompts/01-BUILD.md` and `prompts/02-AUDIT.md` — execution instructions.

The SRS is the source of truth for behavior; the database and DFD elaborate it. If a genuine conflict remains, use the simplest solution consistent with the SRS, document the decision, and do not silently broaden scope. The documents are a proposed baseline, not verified hospital policy.

## Stack and implementation constraints
- Laravel, Blade/Livewire, Tailwind CSS; SQLite for local development, MySQL/InnoDB for production, Nginx on Ubuntu. Choose mutually compatible supported versions (respect the existing project's dependency constraints). Commit dependency lockfiles.
- Single monolithic application. No microservices, Redis, WebSockets, SPA framework, extra API layer, or new features unless explicitly requested.
- Fixed roles: ADMIN, COUNTER_OPERATOR. Laravel authentication, password hashing, CSRF, server-side authorization on every mutation and protected read. Public registration disabled. Self-service kiosks (`/kiosk/{slug}`) are LAN-restricted and login-free for token issuing only, with CSRF, rate limiting, and idempotent single-tap issuance; all staff/admin/counter/report routes remain authenticated. Use policies/middleware and validate all inputs server-side; never trust Livewire properties for identity, service permissions or state.
- Use ten domain tables plus the single-row `organization_settings` and `token_print_settings` tables (plus `display_media` for queue display advertisements and `tq_service_token_resets` for service-wise reset audit history). Framework session/cache/migration tables are allowed where required. Use migration-managed foreign keys, constraints and indexes. Use service classes only where domain logic benefits (token issuance, queue actions, service token reset, organization settings, token print settings, voice settings, and display advertisement settings); avoid generic repositories and needless abstractions.
- Never allocate serials with unprotected MAX+1. Implement real transactions, locking, unique constraints, duplicate-request handling and bounded retries. MySQL is the production concurrency authority; SQLite tests do not prove MySQL locking correctness.
- Timezone: Asia/Dhaka for business dates, issuer cutoff/working-hour evaluation, and display; persist timestamps consistently (UTC recommended). Use server time, not browser time. Token `token_date` stores the calculated service date (at or after issuer `token_cutoff_time`, service date is local date + 1 day; otherwise local date) while `issued_at` preserves the actual issuing timestamp. Do not delete history or resequence existing tokens.
- UI: clean hospital dashboard, responsive, high contrast, keyboard/touch friendly. Use large buttons for issue/call and clear status indicators. Do not add animations or excessive charts. Retrieve organization name, logo, subtitle, address, website, and phone dynamically from `OrganizationSettingsService` (no hardcoded runtime branding).
- Print only committed tokens. Failed printing does not roll back a token; allow reprint without issuing a new token. Browser printing may show a dialog. Do not promise silent printing or reliable detection of physical print success.
- Display is LAN-restricted, read-only, scoped to configured counters. Poll at approximately 2–3 seconds, suppress repeated announcements, and offer an explicit Enable Sound control. Never show patient-identifying information.
- No demo credentials or mock data in production; no secrets in Git. Never run destructive migrations, reset databases, overwrite unrelated user work, or deploy without permission. Prefer local/test operations. Do not request blanket unrestricted shell or network access.

## Working method
Inspect the repository first. If empty, initialize a compatible Laravel application; otherwise preserve the existing working stack. Build in the order defined in the plan, using migrations, seeders for local demo only, and automated tests. Run lint/build/tests after meaningful changes. Check actual routes and UI, not merely code presence. Where real browser or MySQL is available, exercise it and report actual outcomes; never claim verification that did not happen.

Keep implementation notes concise in `docs/IMPLEMENTATION-NOTES.md` (create it during development): installed versions, decisions that affect behavior, commands executed, test results and unresolved limitations. Update docs if approved scope changes. Finish with a short summary and exact local run instructions, not a speculative audit report.

Whenever an existing feature is modified or a new feature is introduced, update its corresponding integrated User Manual chapter (`resources/views/manual/chapters/*.blade.php` and `app/Support/UserManual.php` version/last-updated) as part of the same development task, and remove outdated instructions when workflows change.
