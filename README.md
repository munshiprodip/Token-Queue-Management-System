# KYAMCH TQMS — Gemini development starter pack

This package contains project specifications and reusable AI coding prompts, not application source code.

## Start development
1. Extract the ZIP into your Laravel project root (or an empty folder for a new project). Keep the relative file structure intact.
2. Open that folder in your Gemini coding environment (IDE agent or CLI with project access). `GEMINI.md` contains standing project instructions. If your environment does not automatically load it, explicitly ask Gemini to read it.
3. Paste `prompts/01-BUILD.md` into Gemini. Let it implement and test in phases; use the phase prompts if a session ends or you prefer checkpoints.
4. Run the acceptance tests and use `prompts/02-AUDIT.md` for final corrective verification. Use `prompts/03-PHASE-PROMPTS.md` for targeted continuation or testing.
5. Review the proposed business policies in the SRS before deploying to a real hospital. Use a test database and test printer first.

## Files
| File | Purpose |
|---|---|
| GEMINI.md | Standing rules for the AI coding agent |
| docs/01-SRS.md | Functional and nonfunctional requirements, scope and policy |
| docs/02-DFD.md | Mermaid context diagram, DFD levels 1 and 2, state diagram |
| docs/03-DATABASE.md | Data dictionary, ERD, constraints, concurrency |
| docs/04-DEVELOPMENT-PLAN.md | Build phases, routes, release and deployment checklist |
| docs/05-UAT.md | Acceptance and concurrency test scenarios |
| prompts/01-BUILD.md | Main implementation prompt |
| prompts/02-AUDIT.md | Audit-and-fix prompt |
| prompts/03-PHASE-PROMPTS.md | Resume, phase-specific and live browser verification prompts |

Diagrams use Mermaid source and are editable in Markdown. Use a Mermaid-capable viewer to render them. The package intentionally avoids patient integration, online booking, complex permissions, and other extras.
