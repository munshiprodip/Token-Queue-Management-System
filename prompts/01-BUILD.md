# MASTER PROMPT — Gemini full application development

Act as a senior Laravel developer, application architect, database engineer and QA engineer. Build the KYAMCH Token & Queue Management System in the current project directory. You have access to the project specification files. This is a small internal hospital application; keep it simple, reliable and maintainable.

Before writing code, read GEMINI.md, README.md and every file in docs/ (SRS, DFD, database design/ERD, development plan and UAT). Inspect the current repository, working tree, available runtimes, package manager and database configuration. Preserve existing user changes and compatible dependencies. If the project is empty, initialize the Laravel application. Do not merely produce a plan: implement it.

Required stack: Laravel, Livewire, Tailwind CSS, SQLite for local development, MySQL/InnoDB for live deployment. Use a single monolith. Select supported compatible versions and lock dependencies. No separate API frontend, Redis, WebSocket server, microservices or extra modules. Use only the five master screens, three roles, five token statuses, ten domain tables and three reports specified in the documents. Framework infrastructure tables are allowed.

Implement the phases in docs/04-DEVELOPMENT-PLAN.md in order:
1. Foundation and secure authentication, migrations, role-based access, layouts.
2. Master setup (category, service, token issuer with its own service list, counter with eligible services, user assignments).
3. Token issue, atomic daily service-wise sequence, receipt, recent history, reprint and cancellation.
4. Counter ownership and FIFO queue: open/close, call next, recall, complete, skip, requeue, minimal admin recovery.
5. Scoped live display, polling, audio deduplication, visible offline state and fallback.
6. Dashboard, three simple reports, CSV export.
7. Testing, corrective audit, cleanup and deployment instructions.

Non-negotiable integrity: validate all permissions and state transitions server-side; protect sequence allocation and queue claims with DB transactions, appropriate locks, unique constraints and idempotency. Never issue duplicate tokens, assign one token to two counters, or assign two active tokens to one counter. Handle configuration changes, previous-day tokens, failed prints, repeated clicks, restarts and stale requests as specified. SQLite is local only; use a separate opt-in MySQL test suite to prove actual production concurrency. Do not fake successful checks.

UI: professional but minimal hospital interface. Large actionable controls, readable status labels, fast service selection, clear errors, print-friendly receipt, full-screen display. Use real database data, not hardcoded runtime mockups. Use examples only in local/test seeders. Use a logo only when an actual organization asset is present.

Execution rules:
- Work directly on files and execute the relevant local commands. Make small coherent changes; run tests/build after each phase and fix failures before continuing.
- Continue through safe local phases without repeatedly requesting routine confirmations. Ask only when a required permission, secret, destructive operation, real deployment or genuinely blocking decision cannot be avoided. Respect the environment's approval boundaries; do not request unrestricted permissions or bypass safeguards.
- Never run destructive migrations or reset any database unless it is a verified disposable test database. Do not deploy or push to a remote without explicit approval. Never expose or commit secrets.
- Add automated regression tests for all critical workflows. If available, use real browser interaction with separate authenticated sessions and actual clicks; verify end-to-end state, not just route responses. If browser, MySQL, physical printer or audio unavailable, implement what is possible and mark the unavailable check explicitly.
- Avoid unrelated refactors, extra architecture layers and features outside SRS. Remove only verified unused generated code and files, not framework-required files or user assets.
- Maintain concise docs/IMPLEMENTATION-NOTES.md with actual versions, relevant decisions, commands, test outcomes and blockers. If context is interrupted, resume from verified current repository state, not from assumptions.

Final deliverables: complete runnable application, migrations, local seeders, automated tests, production deployment instructions, and a concise completion summary with actual commands to start the app, tests executed and any outstanding verification. Do not stop after generating scaffolding or a report. Start by reading the specification and inspecting the repository, then proceed with implementation.
