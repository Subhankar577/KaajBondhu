# KaajBondhu project plan

This folder is the working plan and decision record for improving the existing KaajBondhu application. It is not a new-site bootstrap and does not authorize implementation, deployment, or hosting-account actions. The root README was also corrected to identify the project as an unvalidated prototype.

## Read in this order

1. [`DECISIONS.md`](DECISIONS.md) — owner answers and unresolved gates.
2. [`RESEARCH.md`](RESEARCH.md) — evidence, current-state audit, comparisons, reuse and scope.
3. [`PRODUCT_AUDIT.md`](PRODUCT_AUDIT.md) — evidence-based gaps, blockers and priority order.
4. [`DEPLOYMENT_ZERO_COST.md`](DEPLOYMENT_ZERO_COST.md) — current free-host comparison and demo deployment steps.
5. [`TERMUX_HISTORY.md`](TERMUX_HISTORY.md) — Android Termux setup, partial user-reported local smoke-test results, and handoff history; full QA remains pending.
6. [`SYSTEM_DESIGN.md`](SYSTEM_DESIGN.md) — PHP/HTML decision and target architecture.
7. [`UI_SPEC.md`](UI_SPEC.md) — page-by-page journeys, sections and states.
8. [`UI_MOTION_PERFORMANCE.md`](UI_MOTION_PERFORMANCE.md) — desktop/phone motion and performance rules.
9. [`UI_IMPLEMENTATION_PROMPT.md`](UI_IMPLEMENTATION_PROMPT.md) — prepared prompt for the future UI phase; not coding authorization.
10. [`DATA_MODEL.md`](DATA_MODEL.md) — proposed relational schema and privacy boundaries.
11. [`AI_DESIGN.md`](AI_DESIGN.md) — AI input/output contract, safety and data handling.
12. [`WEBSITE.md`](WEBSITE.md) — product journeys and information architecture.
13. [`ROADMAP.md`](ROADMAP.md) — proposed implementation phases and acceptance criteria.
14. [`phases/01.5-sitewide-ui-remediation.md`](phases/01.5-sitewide-ui-remediation.md) — requested site-wide UI audit/remediation phase; planning only, no code authorization.
15. [`UI_REFERENCE_INVENTORY.md`](UI_REFERENCE_INVENTORY.md) — owner-supplied Drive pack (six page PDFs, seven phone screenshots) and preliminary visual-evidence notes.
16. [`phases/`](phases/) — all phase briefs, evidence and future completion records.
17. Root [`site-rule.md`](../site-rule.md) and [`site-prompt.md`](../site-prompt.md) — project-specific working rules and continuation state.
18. [`REMAINING_WORK.md`](REMAINING_WORK.md) — **per-phase remaining work after the UI redesign (01.6–01.10 done): owner decisions, blocked items, product phases 02–09 scope, release gates.**
19. [`LOCAL_PREVIEW.md`](LOCAL_PREVIEW.md) — **how to run the local preview on port 8080 and reproduce every QA check (harness, axe, overflow, functional tests), with `tools/preview/` scripts.**

Status: **UI phases 01.6–01.10 implemented and verified (2026-12-16)**; product phases 02–09 remain planned/awaiting approval — see [`REMAINING_WORK.md`](REMAINING_WORK.md). Earlier planning notes below predate the UI work. The public AppFlow web playbook is cited as planning provenance, not vendored into this existing application. The application’s existing `README.md` remains the technical setup and deployment reference; it has not been replaced with a new-site template.
