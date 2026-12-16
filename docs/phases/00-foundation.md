# Phase 0 — Existing-project baseline, docs and safe preview

- Status: 📋 Planned; not started.
- Parts: (1) owner reviews/finalizes plan and scope; (2) inspect current search, schema, auth, security and test baseline; (3) establish and verify a PHP-capable branch preview with safe test data.
- Evidence at planning time: `README.md`; `database/schema.sql:46-79,82-97`; `find-worker.php:10-45,48-122`; `api/search-workers.php:17-33,48-80`; `includes/functions.php` search helper around line 159. These must be re-read before implementation.
- Reuse: current PHP/MySQL app **DEPEND**; AppFlow docs discipline **STUDY/adapt**; GitHub Pages **REJECT** as a host for this PHP/database app; actual branch preview host **OPEN**.
- Tests/checks: establish actual baseline; PHP syntax and existing security/test checks as applicable; confirm test data is non-personal; verify preview is non-production.
- Done means: plan and baseline risk record approved; safe test preview opens and shows the existing app; baseline checks green; actual preview URL recorded; deployment is not production. Until the URL and test evidence exist, this phase remains planned.
- Preview URL: not yet available/verified.
- Completion evidence: pending.
