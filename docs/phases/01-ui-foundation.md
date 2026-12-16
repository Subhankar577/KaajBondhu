# Phase 1 — Responsive UI foundation and core discovery screens

- Status: 🟡 **Implemented & static/fixture-verified** (`2026-12-16`, uncommitted on `arena/42d1b0bf-kaajbondhu`); live PHP/MySQL execution & owner-openable PHP preview URL remain **unverified** (accepted available-tools-first limits).
- Authorization: Owner directed on `2026-12-16` to execute the foundation phase using all available tools, accept unavailable runtimes rather than blocking, and update docs accordingly.
- Scope implemented (12 files):
  - **Shared shell & assets:** `assets/css/style.css`, `assets/css/responsive.css`, `assets/js/main.js`, `assets/images/hero-illustration.svg`, `includes/header.php`, `includes/navbar.php`, `includes/footer.php`
  - **Core discovery screens:** `index.php`, `find-worker.php`, `includes/worker-card.php`, `assets/js/worker-search.js`, `worker-details.php` (including existing `#contact` and `#report` forms)
- Preserved contracts: all existing PHP/MySQL logic, URLs, query parameters, privacy modes (`request_only`/`public`/`hidden`), CSRF fields, sessions, `is_demo` notices, and backward-compatible shared classes (`alert-*`, `avail-*`, `demo-label`, `empty-state`, `form-grid`, etc.) used by Phase 1.5 pages. Zero schema, auth, AI, GPS, external package/font/CDN, analytics, or monetization changes.

## Key UI & interaction improvements

1. **Design tokens & accessibility:** Added `--focus-ring` (`#104C3E`, `9.88:1` on white), `--focus-ring-on-dark` (`#FDE68A`, `5.16:1` on `#176B55`), `--success-text` (`#166534`, `7.13:1` on white / `6.81:1` on `#F0FDF4`), muted slate `--muted` (`#475569`, `6.77–7.58:1` across surfaces), skip link (`Skip to main content`), `main[tabindex="-1"]`, `aria-current="page"` via `kb_nav_current()`, and `prefers-reduced-motion: reduce` (disables smooth scroll, transitions, and spinner animation).
2. **Navbar & footer fixes:** Fixed desktop `.main-nav a.btn-primary` specificity bug (Register button now white on `#176B55`, `6.42:1`, was dark `#172B26`), added `type="button"` on `#navToggle`, updated `aria-label` (`Open menu` / `Close menu`), added Escape / outside-click / desktop-resize close + focus return to `#navToggle`, and wired footer pilot region labels to `kb_setting('pilot_*')` while preserving existing text.
3. **Zero-overflow responsive grids & card hierarchy:** Added `minmax(0, 1fr)` / `min-width: 0` across grids and flex cards; switched Home categories to `.cat-grid` (`5×2` desktop, `3`-col tablet, `2×5` phone — no 2-card orphan row); wrapped `.worker-card-top` into `.worker-title-row` beside a `56×56` photo with full-width `.worker-loc` underneath; switched 14-day schedule to `7×2` desktop / `4`-col tablet / `2×7` phone; shortened hero search placeholder; widened `hero-illustration.svg` pills so `"Safe Step-by-Step Guide"` and `"Available Today • Connect"` fit cleanly.
4. **Search & form UX:** Collapsed 8 secondary filters on `find-worker.php` inside `<details class="more-filters">` (with CSS `▸`/`▾` disclosure triangle, auto-opening when any secondary filter is active), preserved `Clear Filters` + `Apply Filters` + `≥44×44 px` touch targets, extracted all `57` inline `style=` attributes from Phase 1 files into reusable CSS classes, added explicit `width`/`height` on `<img>`, `for`/`id` consent checkbox and `aria-describedby` hints on `worker-details.php`, fixed `public + is_demo` privacy copy on `worker-details.php`, and added `data-submit-once` double-submit guard.
5. **Resilient JS states:** Updated `main.js` so `.alert-error`/`.alert-info` persist (only opted-in `[data-auto-dismiss="true"]` success flashes dismiss after ~6 s). Upgraded `worker-search.js` with `AbortController` stale-response cancellation, `aria-busy`, AJAX pagination (supporting both `data-page` and SSR `?page=` links), `popstate` history restore, `for <date>` count banner parity, `1 yr`/`2 yrs` parity, dynamic reset link from form `action`, and persistent HTTP-error `role="alert"` with **Retry Search** + direct reload link.

## Verification results (`2026-12-16`)

### 1. Asset payload & inline styles (exact `git show HEAD` vs working tree)

| Metric | Before | After | Delta (gzip) |
|---|---:|---:|---:|
| `assets/css/style.css` | `12,232 B` / `3,367 B` gz | `19,293 B` / `4,893 B` gz | `+1,526 B` |
| `assets/css/responsive.css` | `1,278 B` / `554 B` gz | `2,286 B` / `803 B` gz | `+249 B` |
| `assets/js/main.js` | `619 B` / `367 B` gz | `2,267 B` / `914 B` gz | `+547 B` |
| `assets/js/worker-search.js` | `5,215 B` / `1,955 B` gz | `10,907 B` / `3,540 B` gz | `+1,585 B` |
| `assets/images/hero-illustration.svg` | `1,875 B` / `702 B` gz | `1,900 B` / `704 B` gz | `+2 B` |
| **Home assets (5 reqs, excl. HTML)** | `16,294 B` / `5,212 B` gz | `26,036 B` / `7,536 B` gz | **`+2,324 B`** |
| **Find Worker assets (5 reqs, excl. HTML)** | `19,634 B` / `6,465 B` gz | `35,043 B` / `10,372 B` gz | **`+3,907 B`** |
| **Worker Profile assets (4 reqs, excl. HTML)** | `14,419 B` / `4,510 B` gz | `24,136 B` / `6,832 B` gz | **`+2,322 B`** |
| Inline `style=` in Phase 1 files | `57` (`worker-details` 29, `index` 16, `find-worker` 11, `header` 1) | **`0`** | `-57` |
| Inline `style=` repo-wide | `252` | **`195`** (remaining in Phase 1.5 files) | `-57` |

*(No external requests, fonts, CDNs, or dependencies added. These byte counts are asset sizes, not a Core Web Vitals / LCP / INP / CLS measurement.)*

### 2. Static & automated checks (available tools)

- **`node --check assets/js/*.js`:** 5 / 5 passed (`ai-assistant.js`, `availability.js`, `dashboard.js`, `main.js`, `worker-search.js`).
- **Python static template hygiene (NOT `php -l`):** balanced `<?php`/`<?=` and `?>` tags across all 7 edited PHP files; matching `if`/`endif`, `foreach`/`endforeach`, `for`/`endfor`; `0` missing `width`/`height` on `<img>`; `0` duplicate IDs; `0` missing `for`/`aria-describedby`/`aria-controls` ID refs.
- **Privacy & dependency grep:** zero matches for `latitude`/`longitude`/`navigator.geolocation`/external fonts/CDNs/analytics/frameworks across `.php`/`.css`/`.js`.
- **WCAG 2.1 contrast math:** 16 / 16 updated token/surface pairs PASS both normal text (`≥4.5:1`) and UI (`≥3.0:1`).

### 3. Headless Chromium 158 + Playwright Core 1.66.0 + Axe Core 4.14.1 (static HTML fixtures from `/tmp/kb-qa`)

- **Horizontal overflow (3 pages × 7 viewports: `320×700`, `360×800`, `390×844`, `768×1024`, `1024×768`, `1366×768`, `1440×900`):** `0` failures (was 5 failures: `index@320` +45 px, `@360` +5 px; `find-worker@320` +45 px, `@360` +5 px, `@1024` +22 px).
- **320 px Bengali/Hindi long-string stress test:** `scrollW 320 / clientW 320` (`0 px` overflow; was `+61 px`).
- **Touch targets `<44×44 px`:** `0` failures (was `#navToggle` `40×40` and `.btn-sm` `34–41 px`).
- **Axe Core (`wcag2a`, `wcag2aa`, `wcag21aa`):** `0` violations across `index.html`, `find-worker.html`, `worker-details.html` (was serious `color-contrast` on `.avail-ok`).
- **Keyboard & reduced-motion:** `#navToggle` sets `aria-expanded="true"` / `aria-label="Close menu"`; `Escape` closes nav and returns focus to `#navToggle`. Under `prefers-reduced-motion: reduce`, `scrollBehavior` is `"auto"` and transitions collapse to `1e-05s`.
- **Interactive JS suite (`test-js.mjs`, mocked `/api/search-workers.php` in Chromium 158):** 6 / 6 PASS — pagination + `1 yr`/`5 yrs` + `target_date` banner + `popstate`; stale-response abort/ignore; HTTP 500 persistent `role="alert"` + Retry Search recovery; empty-state dynamic reset URL; alert persistence (error/info kept, opted-in success dismissed); SSR `?page=` link interception.
- **Visual screenshot inspection (`shots-after/` at `390×844` and `1366×768`):** verified white-on-green `Register` button, readable hero placeholder, SVG pill text fit, `5×2` / `2×5` category grid, wrapped `.worker-title-row` + full-width location, `▸ More filters` disclosure toggle, `7×2` / `2×7` availability grid, and aligned `#contact`/`#report` cards. Console errors: `0`.

## Unverified runtime limits (accepted per available-tools-first workflow)

- **No `php -l` or live PHP/MySQL execution** in this sandbox — fixtures are static HTML approximations, not executed PHP templates against MariaDB.
- **No owner-openable PHP preview URL verified yet** (`gh` environments: `0`). Run a Termux/local PHP 8.1+ smoke pass against the updated branch files before moving to Phase 1.5 or merging.
- **No real phone/Samsung Browser test, throttled CPU/network Core Web Vitals (`LCP`/`INP`/`CLS`), or screen-reader pass** recorded yet.
- **Linux headless Chromium lacks Bengali/Hindi and color-emoji fonts** — category emojis render as tofu boxes in container screenshots; Android/macOS/Windows render them natively (no font/icon packages added).
- **Sticky header stitch in Chromium `fullPage: true` screenshot** on `index-390x844.png` is a screenshot-capture artifact of `position: sticky`, not layout duplication.

## Preview URL & next step

- Preview URL: **not yet available/verified** (local static-fixture QA ran inside `/tmp/kb-qa`; no hosted PHP/DB preview configured).
- Non-goals preserved: no Phase 1.5 pages touched, no schema/auth/AI/GPS/translation/external-library changes, no commit/push/merge/deploy.
- Recommended next action: owner tests the 12 Phase 1 files under Termux PHP + MariaDB (recording device/viewport, `#contact`/`#report` POST, and AJAX/SSR pagination), then decides whether to authorize commit/PR and/or Phase 1.5 (`docs/phases/01.5-sitewide-ui-remediation.md`).
