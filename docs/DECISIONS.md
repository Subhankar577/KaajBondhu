# Decisions — KaajBondhu

> Owner answers are recorded once with their date. Unknowns remain open; an agent assumption is never presented as an owner decision. Planning only: no implementation, hosting, analytics, or production action is authorized by this file.

## Owner decisions and project context

- **2026-12-16 — Existing-project constraint:** Continue from the current KaajBondhu repository and its existing PHP/MySQL application; do not treat this as a from-scratch site or replace the primary project plan.
- **2026-12-16 — Geographic intent:** Owner clarified that the project is not only for “Kolkata urban + rural.” Exact rollout geography remains to be confirmed. Working interpretation: design for urban and rural users in India, with an evidence-backed local pilot before claiming broad coverage. Reversible on correction.
- **2026-12-16 — Languages/locales:** English, Bengali, and Hindi for v1.
- **2026-12-16 — Monetization:** None.
- **2026-12-16 — Analytics:** None. Do not add trackers or analytics without a new explicit owner decision and install authorization.
- **2026-12-16 — First feature direction:** Optional location permission and radius filtering to help people find nearby workers; manual locality search must remain available.
- **2026-12-16 — Discussion instruction:** No code; establish the documentation/plan before implementation.
- **2026-12-16 — Product maturity:** Owner states the current application is only a template/prototype (about “1%” of the real product) and that many substantial capabilities, including UI and end-to-end workflows, still need to be designed and implemented. Treat all current pages/features as unvalidated scaffolding until audited; do not describe the product as production-ready.
- **2026-12-16 — Architecture planning request:** Document every major product section, page-level UI/workflows, backend/data/database structure, and AI data flow before implementation.
- **2026-12-16 — Proactive research request:** Independently identify useful product gaps and next steps instead of only restating owner-suggested features; add evidence-backed recommendations and a ready-to-use UI implementation prompt in the repository.
- **2026-12-16 — UI/performance direction:** Desktop and phone UI should feel polished but restrained; avoid heavy CSS/animation because low-powered phones may struggle. Prioritize measured performance, small CSS/JS changes, subtle transitions and reduced-motion support.
- **2026-12-16 — Dedicated site-wide UI phase requested:** Owner reports that the full existing web UI is poor and requested a dedicated UI-fixes phase. Add planned Phase 1.5 after the core UI foundation to audit and remediate all existing page families. This is planning authorization only; application implementation is not approved by this phase request.
- **2026-12-16 — Phase 1 authorized & available-tools-first workflow:** Owner directed execution of the foundation phase (Phase 1: responsive UI foundation and core discovery screens) using all available tools, accepting unavailable tools/runtimes rather than blocking indefinitely, and updating docs to adopt this working style. Scope stays restricted to Phase 1 shared shell + Home/Find Worker/Worker Card/Worker Profile (no schema, auth, AI, GPS, external packages, analytics, monetization, Phase 1.5 pages, commit/push/merge/deploy).

## Law waivers

- None recorded. The AppFlow web-playbook two-week law is used as a planning guardrail for a focused deliverable, not as a promise that the whole existing product will be completed in two weeks. Any schedule waiver must be explicitly approved and dated here before it is relied on.

## Agent decisions (reversible on objection)

- **2026-12-16 — Treat this as an enhancement roadmap for the current application, not a new static website.** Evidence: existing PHP pages, APIs, auth, database, and marketplace flows in the repository.
- **2026-12-16 — Start with a small, consent-based proximity-search capability; defer maps, live tracking, payments, ratings, and broad rollout.** Rationale: proximity search directly answers the owner’s stated need while limiting privacy, provider, and operational scope.
- **2026-12-16 — No new third-party runtime dependency for the first location-search phase unless a measured requirement proves it necessary.** Native browser geolocation plus the existing PHP/MySQL stack are sufficient candidates to evaluate.
- **2026-12-16 — Keep the existing README as the current application’s setup document; add planning docs alongside it rather than overwrite it with the AppFlow new-site README template.**

## Licence and dependency record

- **2026-12-16 — Existing project licence:** Not verified / no root `LICENSE` file found in the current tree. This is an unresolved repository/legal gate; do not assume MIT or GPL.
- **2026-12-16 — AppFlow provenance:** Planning structure referenced from `pabi277/AppFlow` pinned commit `f3c2d1c3addbf07fc0632b7384a63f078a59e602` (webplaybook v1.7, 2026-12-08). This is reference provenance only; no AppFlow code or templates have been vendored.
- No new runtime dependency approved or shipped in KaajBondhu.
- **2026-12-16 — QA-only tooling outside repository (`/tmp/kb-qa`, never committed or shipped):** `@sparticuz/chromium` `158.0.1` (`Chromium 158.0.8127.0`), `playwright-core` `1.66.0`, and `axe-core` `4.14.1` installed strictly in `/tmp/kb-qa` for static-fixture visual, responsive, keyboard, reduced-motion, JS-interaction, and WCAG 2.1 AA audits.

## Open decisions and gates

- Confirm exact launch/pilot geography and whether India-wide expansion is the intended long-term scope.
- Confirm a project-owner-approved time budget for the first implementation increment.
- Select and test a safe branch-preview/staging route that supports PHP and the existing database. No preview URL or host was verified in this planning turn. Any paid service is a money gate; production deployment remains separately gated.
- Confirm who owns the worker coordinates, their precision/meaning, and whether current records are suitable for proximity matching.
- Confirm location retention policy and privacy wording before collecting or storing any customer location. Default plan: use only for the current search and do not persist it.
- Confirm the meaning and evidence behind “verified” before the platform makes stronger trust claims.
- Project/site domain: not provided; no purchase or DNS action authorized.
- Git author identity: not designated for any new repository. This is the existing repository/branch, not a new repo.
- Existing root `LICENSE`: not found; owner/legal decision required before licensing is claimed.
- Detailed UI design direction remains open: owner screenshot/device/browser evidence, brand/color/type preferences, route priorities, and visual approval are required before Phase 1.5 implementation. No code changes are authorized by adding the phase.

## Shipped dependency/asset licence inventory

- No new dependency or visual asset added by this plan-only documentation change. Existing application inventory must be audited before launch; see `RESEARCH.md` reuse map and the launch phase.
