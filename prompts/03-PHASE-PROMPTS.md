# Optional Gemini prompts — resume and targeted development

Use these individually after the master prompt if you want smaller checkpoints or need to continue a new Gemini session. Every prompt assumes the files remain in the project root.

## Resume interrupted work
Read GEMINI.md, all docs and existing implementation notes. Inspect git status and actual files, migrations, routes and tests. Identify the first incomplete phase in the development plan based on evidence. Preserve user changes, complete that phase and test it, then continue remaining phases. Do not regenerate working modules or trust unsupported prior completion claims. Record actual blockers and results.

## Phase 1–2: foundation and masters
Read project docs and implement or complete the Laravel/Livewire/Tailwind foundation, authentication, migrations, fixed roles, category, service, issuer, counter and user setup. Embed service mappings in issuer/counter forms. Enforce all active-status, assignment, uniqueness and safe deactivation rules. Seed local examples only. Run migrations and role/master tests on isolated DBs. Do not proceed until the foundation works.

## Phase 3: token issuing
Implement assigned service selection, Issue & Print, atomic service/date sequence, idempotency, waiting token history, thermal receipt, reprint and cancel. Read database design carefully. Test same-service issuance across issuers, simultaneous and retried requests, rollback, midnight, invalid scope and failed print. Verify no guessed token numbers before commit. Fix defects before marking complete.

## Phase 4: counter queue
Implement open/close ownership, FIFO Call Next across eligible services, recall, skip, complete, same-day requeue and minimal admin recovery. Use transaction locks and database uniqueness to prevent duplicate claims and ownership conflicts. Test stale actions, competing operators/counters, role restrictions and restart recovery. Run actual MySQL concurrency tests when available; explicitly identify unavailable gates.

## Phase 5–6: display and reports
Implement LAN-restricted scoped read-only display with 2–3 second polling, current call information, overlapping event retrieval and deduplicated audio with fallback. Implement dashboard and three reports with correct filters, timing definitions and safe CSV. Keep UI minimal. Test scoped visibility, recall, reconnect, late commits, status reconciliation and report accuracy. Do not introduce another display management module.

## Real browser workflow verification
Use available real browser automation/computer-control capability (not HTTP requests presented as clicks). Start the local application using a disposable test database; open separate authenticated browser sessions for admin, issuer and two counter operators, plus a scoped display. If the environment supports headed browsing, make interactions visible; otherwise explicitly say they are not visible. Through actual UI clicks: create category and service; create two issuing points and two counters mapped to the same service; create users; issue several tokens; print preview and reprint; open counters; call from both; recall; skip; requeue; call again; complete; cancel a waiting token; close counters; verify report and display. Test invalid access, refresh, retry, and recovery. Fix any bugs discovered and rerun affected flows. Never claim physical printing, audible speech or simultaneous DB concurrency based only on browser screenshots. Do not touch a live database.

## Phase 7: release
Execute prompts/02-AUDIT.md and every feasible UAT scenario. Verify actual MySQL concurrency, build, migration safety, authorization, production config and backup/restore procedure. Keep a short verified completion note, exact run commands and manual release blockers. Do not deploy without authorization.
