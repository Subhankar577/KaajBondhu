# KaajBondhu — continuation prompt

> Durable project context for the next chat. The repository is an existing early PHP/MySQL prototype, not a new website and not a production-ready product. Add the owner’s specific command when continuing.

## Identity and recorded decisions

- Project: KaajBondhu; current branch `arena/42d1b0bf-kaajbondhu`, branched from `01af8233f9f39f672e96359b488e6dbbacacbda6` (PR #1 merge on `main`).
- AppFlow planning reference: webplaybook v1.7, pinned commit `f3c2d1c3addbf07fc0632b7384a63f078a59e602`; reference only, not a vendored code snapshot.
- Stack evidence in existing README: PHP 8.1+, MySQL 8/MariaDB, Apache/LiteSpeed, vanilla JS/CSS. PHP syntax/runtime and DB are not available in this sandbox (accepted per owner direction); owner's earlier Termux run at `a2329872` is logged in `docs/TERMUX_HISTORY.md`.
- Owner answers dated 2026-12-16: English, Bengali, Hindi; no monetization; no analytics; continue existing project, not from scratch; optional location permission/radius search is a desired capability; current repository is only an early template/prototype (~1% of target); proceed with Phase 1 using an **available-tools-first** workflow (accept unavailable tools and document them rather than blocking).
- Owner requests proactive research and an implementation prompt, including restrained desktop/phone UI motion because low-powered phones may struggle.
- Geographic working assumption: urban and rural India with a bounded pilot; exact rollout geography remains open.

## Read before work

Read `site-rule.md`, `docs/DECISIONS.md`, `docs/RESEARCH.md`, `docs/PRODUCT_AUDIT.md`, `docs/SYSTEM_DESIGN.md`, `docs/UI_SPEC.md`, `docs/UI_MOTION_PERFORMANCE.md`, `docs/UI_IMPLEMENTATION_PROMPT.md`, `docs/DATA_MODEL.md`, `docs/AI_DESIGN.md`, `docs/ROADMAP.md`, `docs/WEBSITE.md`, and the current phase record. Then inspect actual code and branch state; these documents are proposals, not proof.

## Current state (2026-12-16)

- **Phase 1 implemented (uncommitted) on `arena/42d1b0bf-kaajbondhu`** across 12 files (`assets/css/style.css`, `assets/css/responsive.css`, `assets/js/main.js`, `assets/js/worker-search.js`, `assets/images/hero-illustration.svg`, `includes/header.php`, `includes/navbar.php`, `includes/footer.php`, `includes/worker-card.php`, `index.php`, `find-worker.php`, `worker-details.php`). All Phase 1 inline `style=` attributes extracted (`57 → 0`; repo-wide `252 → 195` remaining in Phase 1.5 pages). Zero schema/auth/AI/GPS/external-package/analytics/monetization changes. See `docs/phases/01-ui-foundation.md` for exact diff metrics and details.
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
- Roadmap status: Phase 0 `🟡` (preview pending), Phase 1 `🟡` (implemented & fixture-verified; PHP/preview pending), Phases 1.5–9 `📋` (planned, awaiting approval).

## Next action

1. Smoke-test the 12 uncommitted Phase 1 files under Termux PHP 8.1+ / MariaDB (`php -l`, Home/Find Worker/Profile SSR, `#contact`/`#report` POST redirects, live `/api/search-workers.php` pagination & error retry, and Samsung Browser dark-mode/viewport check).
2. Decide whether to authorize committing/opening a PR for Phase 1 on `arena/42d1b0bf-kaajbondhu`, and whether to approve **Phase 1.5** (`docs/phases/01.5-sitewide-ui-remediation.md`) to normalize the remaining `195` inline styles and account/resident/worker/admin/AI/about/contact pages. Do not infer authorization for commit/push/merge/deploy, schema changes, GPS collection, analytics, or dependencies.

## Invariants for future phases

- Work only on the assigned branch; no branch switching, push to `main`, force-push, or hard reset.
- One phase at a time. Read the phase record, verify code/runtime, inspect tests and run a reuse/licence scan before implementation.
- **Available-tools-first:** use every available tool in the workspace; accept unavailable runtimes/services, record exact surrogate checks vs unverified limits, and never invent passes.
- Preserve PHP + HTML/CSS/JS + MySQL unless measured evidence and owner approval justify changing stack. HTML-only cannot replace server-side accounts, database and private workflows.
- Prioritize mobile performance; use subtle motion only, respect reduced-motion, no animation library/parallax/scroll-reveal, and measure rather than assume CSS is the bottleneck.
- No customer GPS persistence by default; never expose worker exact coordinates. Manual search remains available when location permission is denied or fails.
- Keep user answers in `docs/DECISIONS.md`; no trackers/analytics or monetization.
- Update roadmap, phase record and this prompt with verified checks and a real preview URL; stop at approval gates. Never invent test results, feature readiness or deployment status.
