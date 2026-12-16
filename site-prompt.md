# KaajBondhu — continuation prompt

> Durable project context for the next chat. The repository is an existing early PHP/MySQL prototype, not a new website and not a production-ready product. Add the owner’s specific command when continuing.

## Identity and recorded decisions

- Project: KaajBondhu; current branch `arena/5f96c09a-kaajbondhu`.
- AppFlow planning reference: webplaybook v1.7, pinned commit `f3c2d1c3addbf07fc0632b7384a63f078a59e602`; reference only, not a vendored code snapshot.
- Stack evidence in existing README: PHP 8.1+, MySQL 8/MariaDB, Apache/LiteSpeed, vanilla JS/CSS. PHP syntax/runtime and DB are not verified in this environment.
- Owner answers dated 2026-12-16: English, Bengali, Hindi; no monetization; no analytics; continue existing project, not from scratch; optional location permission/radius search is a desired capability; current repository is only an early template/prototype (~1% of target); substantial UI/product work is expected.
- Owner requests proactive research and an implementation prompt, including restrained desktop/phone UI motion because low-powered phones may struggle.
- Geographic working assumption: urban and rural India with a bounded pilot; exact rollout geography remains open.

## Read before work

Read `site-rule.md`, `docs/DECISIONS.md`, `docs/RESEARCH.md`, `docs/PRODUCT_AUDIT.md`, `docs/SYSTEM_DESIGN.md`, `docs/UI_SPEC.md`, `docs/UI_MOTION_PERFORMANCE.md`, `docs/UI_IMPLEMENTATION_PROMPT.md`, `docs/DATA_MODEL.md`, `docs/AI_DESIGN.md`, `docs/ROADMAP.md`, `docs/WEBSITE.md`, and the current phase record. Then inspect actual code and branch state; these documents are proposals, not proof.

## Current state (2026-12-16)

- Added planning/audit documents and corrected the README’s unsupported “production-ready” wording. No application source code, schema, or feature behavior was changed.
- JavaScript syntax checks passed with Node.js 22.22.3. Python 3.11.2 and `http.server` are available (static files only; no PHP execution). PHP CLI, Firefox and Docker/Podman are absent. A temporary headless Chromium 158.0.8127 installed from npm rendered a minimal smoke page at 390×844, but KaajBondhu itself was not tested in Chromium. PHP lint/runtime, DB migrations, app browser UI, performance and security behavior remain unverified.
- Expanded `docs/TERMUX_HISTORY.md` with branch/source-sync details, tester setup checklist, and pre-code owner-approval gate. User-reported Termux setup and limited local PHP/PDO/search smoke test results are logged; broad browser/device/workflow QA remains incomplete.
- Added planned Phase 1.5 `docs/phases/01.5-sitewide-ui-remediation.md` at the owner’s request to address the poor visual quality across the whole current site. Planning only; no application implementation is authorized.
- Owner supplied six current-page PDFs and seven Android browser screenshots. All 13 files were uploaded to Google Drive folder [`KaajBondhu - Phase 1.5 UI References`](https://drive.google.com/drive/folders/1dwYs3GquLTGCAlMpgXplNPem3ct23Viw); Drive listing verified 13 items. `docs/UI_REFERENCE_INVENTORY.md` records filenames, page mapping, tentative observations, and limits.
- Branch/source-sync caveat: current branch is `arena/5f96c09a-kaajbondhu`, based on `a23298721ba1c2d9f4f7c93cb549ffda913436a0`; no matching published branch exists and docs edits are uncommitted. On 2026-12-16, remote `main` was verified at that exact base commit, and there are zero PHP/JS/CSS/SQL changes in the working tree. A clone pinned to `a23298721ba1c2d9f4f7c93cb549ffda913436a0` is therefore valid for app runtime testing, but not for seeing the current uncommitted docs or reproducing the Arena branch. `docs/TERMUX_HISTORY.md` contains the pinned clone commands.
- User-reported Termux setup on 2026-12-16: PHP `8.5.13-1`, MariaDB `2:13.1.2-2`; required PHP modules are present; MariaDB is alive; repository is pinned to `a23298721ba1c2d9f4f7c93cb549ffda913436a0`. Root schema import succeeded (12 tables); disposable `kb_local` account passed a PHP PDO connection test. PHP server started; user reports localhost, search, and six demo workers work. Server logs showed `/find-worker.php` plus CSS/JS/SVG assets returning HTTP 200. User judges the full site UI “very poor”; screenshots/PDFs are now in the Drive reference folder, but exact device/browser version and viewport details are still missing. This is only a basic search functional report, not end-to-end QA. See `docs/TERMUX_HISTORY.md`.
- Termux PHP/MySQL and a limited local search smoke check have user-reported passes; do not claim comprehensive browser, accessibility, security, performance, or end-to-end QA. Before any future application code, list missing setup, precise scope, test limits, and open decisions; record explicit owner authorization in the Markdown log first.
- Static audit: 252 inline style attributes; CSS ~14.6 KB raw; JS ~16.2 KB raw; current styles have a small number of transitions/spinners but no `prefers-reduced-motion` rule was found. These sizes are not a browser performance result.
- `config/database.php` and `config/ai-config.php` are tracked in Git. Placeholder markers were detected, but actual secret safety was not verified; inspect privately and rotate any real exposed credentials.
- Main location gap: worker latitude/longitude columns exist, but current search API has no user coordinates/radius. Manual locality/PIN search must remain.
- No production/branch-preview URL or test database is verified. A PHP-capable, owner-openable preview is a Phase 0 prerequisite.
- Current roadmap has Phase 0 baseline/preview, Phase 1 core UI foundation, requested Phase 1.5 site-wide UI remediation, and later product phases. Phase 1.5 was added as planned; no implementation phase has been approved or started.

## Next action

Owner reviews the new `docs/phases/01.5-sitewide-ui-remediation.md`, provides screenshot/device/browser evidence and visual preferences, and confirms sequencing/dependencies with Phases 0 and 1. The new phase request authorizes planning documentation only; it is **not permission to start coding**. Before implementation, report prerequisites, exact file scope, preview/test plan, unknowns, then wait for explicit approval. Do not infer authorization for app code, schema changes, location collection, analytics, dependencies or deployment.

## Invariants for future phases

- Work only on the assigned branch; no branch switching, push to `main`, force-push, or hard reset.
- One phase at a time. Read the phase record, verify code/runtime, inspect tests and run a reuse/licence scan before implementation.
- Preserve PHP + HTML/CSS/JS + MySQL unless measured evidence and owner approval justify changing stack. HTML-only cannot replace server-side accounts, database and private workflows.
- Prioritize mobile performance; use subtle motion only, respect reduced-motion, no animation library/parallax/scroll-reveal, and measure rather than assume CSS is the bottleneck.
- No customer GPS persistence by default; never expose worker exact coordinates. Manual search remains available when location permission is denied or fails.
- Keep user answers in `docs/DECISIONS.md`; no trackers/analytics or monetization.
- Update roadmap, phase record and this prompt with verified checks and a real preview URL; stop at approval gates. Never invent test results, feature readiness or deployment status.
