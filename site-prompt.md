# KaajBondhu — continuation prompt

> Durable project context for the next chat. The repository is an existing early PHP/MySQL prototype, not a new website and not a production-ready product. Add the owner’s specific command when continuing.

## Identity and recorded decisions

- Project: KaajBondhu; current branch `arena/df7d75c0-kaajbondhu`, branched from `01af8233f9f39f672e96359b488e6dbbacacbda6` (PR #1 merge on `main`). The owner asked (2026-12-16) to copy everything from `arena/42d1b0bf-kaajbondhu` onto this branch — all Phase 1/1.5/V2-redesign commits are present (`fbf0d52`).
- AppFlow planning reference: webplaybook v1.7, pinned commit `f3c2d1c3addbf07fc0632b7384a63f078a59e602`; reference only, not a vendored code snapshot.
- Stack evidence in existing README: PHP 8.1+, MySQL 8/MariaDB, Apache/LiteSpeed, vanilla JS/CSS. **Update (2026-12-16): a live UI-verification stack now runs in the sandbox** — PHP 8.5.13 CLI + built-in web server via npm `@php-wasm/cli` (extensions incl. `pdo_sqlite`, `pdo_mysql`, `gd`, `mbstring`, `curl`), seeded SQLite database, and headless Chromium `158.0.8127.0` (npm `@sparticuz/chromium` + `playwright-core@1.66` + `axe-core`) for screenshots/axe/console/overflow QA. Real MySQL is still unavailable (apt blocked) — a **dev-only opt-in SQLite driver** was added to `config/database.php` (`KB_DB_DRIVER=sqlite` + `KB_DB_SQLITE_PATH`; MySQL remains the default/production path, with `CURDATE`/`DATE_ADD`/`ON DUPLICATE KEY UPDATE` shims). QA tooling lives in `/tmp/kb-qa` (never committed); preview server supervises on `:8080`. Owner's earlier Termux run at `a2329872` is logged in `docs/TERMUX_HISTORY.md`.
- Owner answers dated 2026-12-16: English, Bengali, Hindi; no monetization; no analytics; continue existing project, not from scratch; optional location permission/radius search is a desired capability; current repository is only an early template/prototype (~1% of target); proceed with Phase 1 using an **available-tools-first** workflow (accept unavailable tools and document them rather than blocking).
- Owner requests proactive research and an implementation prompt, including restrained desktop/phone UI motion because low-powered phones may struggle.
- Geographic working assumption: urban and rural India with a bounded pilot; exact rollout geography remains open.

## Read before work

Read `site-rule.md`, `docs/DECISIONS.md`, `docs/RESEARCH.md`, `docs/PRODUCT_AUDIT.md`, `docs/SYSTEM_DESIGN.md`, `docs/UI_SPEC.md`, `docs/UI_MOTION_PERFORMANCE.md`, `docs/UI_IMPLEMENTATION_PROMPT.md`, `docs/DATA_MODEL.md`, `docs/AI_DESIGN.md`, `docs/ROADMAP.md`, `docs/WEBSITE.md`, and the current phase record. Then inspect actual code and branch state; these documents are proposals, not proof.

## Current state (2026-12-16)

- **Owner redesign brief received (2026-12-16):** "Complete Website UI/UX Redesign, Enhancement & Functional Improvement" (`/update_homepage`) with target homepage screenshot, full brand palette (`#145C43`/`#073D2C`/`#D99A36`/`#F8F7F2`/`#202B27`/`#68746E`/`#E5E8E3`/`#25845A`/`#D9534F`), typography (Inter/Manrope — system stack, no CDN), 14 page specs (Pages 01–14), UX/accessibility/image/dark-mode/performance requirements, functional testing matrix and final report format. Owner instruction: **UI phases only**; the brief is divided into five standalone phase records carrying all requirements:
  - `docs/phases/01.6-ui-redesign-global-home.md` — global design system, 20 shared components, header/nav/announcement/footer, homepage A–J (**🔨 in progress**)
  - `docs/phases/01.7-ui-redesign-discovery.md` — About, Find Workers, Worker Profile (**📋**)
  - `docs/phases/01.8-ui-redesign-auth-ai.md` — AI Assistant, worker registration, login, user registration (**📋**)
  - `docs/phases/01.9-ui-redesign-dashboards.md` — user/worker/admin dashboards (**📋**)
  - `docs/phases/01.10-ui-redesign-legal-polish.md` — privacy/terms/contact, sitewide polish, full regression, final report (**✅ 2026-12-16**)
  - `docs/phases/02-accounts-onboarding.md` — accounts/roles/onboarding with delivery record (**✅ 2026-12-16**)
  - `docs/phases/03-worker-supply.md` — multi-services, service areas, availability/staleness with delivery record (**✅ 2026-12-16**)
  - `docs/phases/04-discovery.md` — search sorts, consent-first radius, explainable reasons with delivery record (**✅ 2026-12-16**)
  - Roadmap rows 1.6–1.10 added; product phases 2–9 stay out of scope until separately approved.
- **Baseline QA captured (2026-12-16):** 29 routes × mobile 390×844 + desktop 1440×900 full-page screenshots in `/tmp/kb-qa/shots/before/` against the live preview — baseline is clean (0 horizontal overflow, 0 axe WCAG 2.1 AA violations, console clean except expected 404 on the not-found route). Role-route screenshots use a real-form login flow (`#login_id`/`#login_pw`) after an API-form login attempt failed to persist.
- **Phase 1 implemented (committed as `fbf0d52`) on this branch** across 12 files (`assets/css/style.css`, `assets/css/responsive.css`, `assets/js/main.js`, `assets/js/worker-search.js`, `assets/images/hero-illustration.svg`, `includes/header.php`, `includes/navbar.php`, `includes/footer.php`, `includes/worker-card.php`, `index.php`, `find-worker.php`, `worker-details.php`). All Phase 1 inline `style=` attributes extracted (`57 → 0`; repo-wide `252 → 195` remaining in Phase 1.5 pages). Zero schema/auth/AI/GPS/external-package/analytics/monetization changes. See `docs/phases/01-ui-foundation.md` for exact diff metrics and details.
- **Verification completed with available tools (QA-only stack in `/tmp/kb-qa`, outside repo):**
  - `node --check assets/js/*.js`: 5 / 5 OK.
  - Python static template hygiene (NOT `php -l`): balanced PHP tags and control blocks, zero missing `<img>` dimensions, zero duplicate IDs or broken `for`/`aria-describedby`/`aria-controls` refs.
  - Privacy/external-dep grep: clean (zero coordinates/geolocation/external fonts/CDNs/trackers).
  - WCAG 2.1 contrast math: 16 / 16 updated token/surface pairs pass normal (`≥4.5:1`) and UI (`≥3.0:1`).
  - Headless Chromium `158.0.8127.0` + Playwright Core `1.66.0` + Axe Core `4.14.1` on static HTML fixtures (3 pages × 7 viewports `320–1440 px`): `0` horizontal overflows (incl. `0 px` on 320 px Bengali/Hindi stress), `0` `<44 px` touch targets, `0` axe `wcag2a/aa/21aa` violations, `0` console errors, Escape closes mobile nav and returns focus to `#navToggle`, `prefers-reduced-motion: reduce` collapses scroll/transitions, `6 / 6` mocked AJAX search/pagination/error/alert-persistence tests pass, and `390×844` + `1366×768` AFTER screenshots visually verified.
  - Asset sizes (raw / gzip): Home `26,036 / 7,536 B` (`+2,324 B` gz), Find Worker `35,043 / 10,372 B` (`+3,907 B` gz), Worker Profile `24,136 / 6,832 B` (`+2,322 B` gz); request counts unchanged (`5 / 5 / 4`). Not a Core Web Vitals measurement.
- **Accepted unavailable tools / unverified runtime checks:** `php` (`php -l`), MySQL/MariaDB/SQLite CLI, Docker/Podman, system browsers, Drive JPEG pixel rendering, Linux Bengali/Hindi/emoji fonts, and hosted PHP/DB preview (`gh` environments: `0`) are unavailable in this sandbox. Static HTML fixtures do **not** execute PHP/MySQL; real phone/browser testing and Core Web Vitals (`LCP`/`INP`/`CLS`) remain pending.
- **Earlier planning & Drive references preserved:** Google Drive folder [`KaajBondhu - Phase 1.5 UI References`](https://drive.google.com/drive/folders/1dwYs3GquLTGCAlMpgXplNPem3ct23Viw) verified (`13` items, `0` comments; `6` PDFs read via `read_file_text`, `7` JPEGs metadata-only). Earlier Termux smoke run (`a2329872`, PHP `8.5.13`, MariaDB `13.1.2`, 6 demo workers) is preserved in `docs/TERMUX_HISTORY.md`.
- `config/database.php` and `config/ai-config.php` remain tracked in Git despite `.gitignore` (checked metadata-only; no secrets printed — inspect privately and rotate any real credentials).
- Main future location gap: worker latitude/longitude columns exist, but current search API has no user coordinates/radius (Phase 4). Manual locality/PIN search remains preserved.
- Roadmap status: Phases 0–1 and UI phases 01.6–01.10 `✅` complete; **Phases 02 (accounts), 03 (worker supply), 04 (search/nearby) `✅` (2026-12-16)**; Phases 05–9 `📋` (briefed, awaiting approval).

## Next action

1. **UI phases 01.6 → 01.10 complete; Phases 02 (accounts), 03 (worker supply), 04 (search/nearby) delivered — all verified 2026-12-16** — see `docs/REMAINING_WORK.md` for the per-phase remaining-work list (owner decisions, blocked items, product phases 05–09) and `docs/LOCAL_PREVIEW.md` for the port-8080 preview/QA runbook (kit in `tools/preview/`). Delivery records in each `docs/phases/` doc (phase 02: `roles.mjs` **81/81**; phase 03: `supply.mjs` **39/39** incl. migration up/down + privacy greps; phase 04: `discovery.mjs` **51/51** incl. geo 4-case + sort matrix + p95 14 ms); regression: 58-check harness green (0 overflow/axe/console), 25/25 functional tests PASS, 360–1440 sweep clean. The owner's 7-section final implementation report has been delivered in chat. Product phases 05–09 carry **detailed briefs** in `docs/phases/05…09` (incl. **Phase 07 = Google Gemini API** integration design, owner direction 2026-12-16 recorded in `docs/DECISIONS.md`). Next: **phase 05** (`docs/phases/05-workflow.md`) when the owner says continue; further product phases remain out of scope until separately approved.
2. Do not commit/push unless the owner asks (repo rule). Do not infer authorization for schema changes, GPS collection, analytics, dependencies, or product phases 2–9. When a UI phase completes, update its phase record, `docs/ROADMAP.md`, `docs/DECISIONS.md` (decisions only) and this prompt; deliver the owner's 7-item implementation report at the end of 01.10.

## Invariants for future phases

- Work only on the assigned branch; no branch switching, push to `main`, force-push, or hard reset.
- One phase at a time. Read the phase record, verify code/runtime, inspect tests and run a reuse/licence scan before implementation.
- **Available-tools-first:** use every available tool in the workspace; accept unavailable runtimes/services, record exact surrogate checks vs unverified limits, and never invent passes.
- Preserve PHP + HTML/CSS/JS + MySQL unless measured evidence and owner approval justify changing stack. HTML-only cannot replace server-side accounts, database and private workflows.
- Prioritize mobile performance; use subtle motion only, respect reduced-motion, no animation library/parallax/scroll-reveal, and measure rather than assume CSS is the bottleneck.
- No customer GPS persistence by default; never expose worker exact coordinates. Manual search remains available when location permission is denied or fails.
- Keep user answers in `docs/DECISIONS.md`; no trackers/analytics or monetization.
- Update roadmap, phase record and this prompt with verified checks and a real preview URL; stop at approval gates. Never invent test results, feature readiness or deployment status.
