# Repository audit — product gaps and next work

**Audited:** 2026-12-16 (UTC), static repository inspection only.

**Arena-workspace runtime limits:** PHP CLI, Firefox, Docker and Podman are not installed in this workspace. Python 3.11.2 and its standard-library `http.server` are available; this can serve static files but does not execute PHP. Node.js 22.22.3 is available; all `assets/js/*.js` passed `node --check`. For this capability check only, a temporary Chromium 158.0.8127 headless package was installed under `/tmp` from npm and successfully rendered a minimal smoke-test page at 390×844; it was not run against KaajBondhu. No production deployment or Arena-hosted PHP preview/database was verified.

**User-reported Termux runtime evidence (2026-12-16):** PHP 8.5.13 and MariaDB 13.1.2 ran on Android; the app schema imported, the PHP PDO connection succeeded, `/find-worker.php` and CSS/JS/SVG assets returned HTTP 200, and six demo workers/search were confirmed. The owner reports the site's UI is poor. This is limited local smoke evidence only: device/browser version and viewport, broad workflow/accessibility/security/performance checks, and a reusable hosted preview are still missing. Owner screenshots and page PDFs are now stored in the Drive folder linked from `docs/UI_REFERENCE_INVENTORY.md`; they are visual references, not a complete QA matrix. Details are logged in `docs/TERMUX_HISTORY.md`.

## Executive assessment

The owner’s description is accurate for product planning: this should be treated as an early prototype/template, not a production product. There are many files and several promising starting points, but source files alone do not prove a complete, tested customer-to-worker service. The biggest missing work is **end-to-end product definition and evidence**, not adding more decoration.

### High-priority blockers before calling this a real service

1. **Product truth and current README:** the original README claimed “production-ready”, said PHP 8.4 was tested, and described journeys as if fully working. Those claims conflict with the owner’s prototype assessment and the unavailable PHP runtime here. The opening has been corrected; remaining setup/runtime statements still need careful owner verification.
2. **Tracked configuration:** `config/database.php` and `config/ai-config.php` are tracked in Git (the ignore rules do not untrack files already committed). Placeholder markers were found, but actual credential safety was not verified and no values were displayed. Owner/maintainer should inspect privately; if any real credential was ever committed, rotate it and assess repository-history exposure. Do not put secrets in chat or this report.
3. **No PHP runtime check:** PHP syntax, database migrations, login, uploads, AI requests, session security and end-to-end flows remain unverified here. Install/use a controlled PHP+MySQL test environment or CI before claiming readiness.
4. **No validated users or supply:** no evidence was found for real, consenting workers, accurate coverage, response rates, customer task completion or pilot results. Demo data is not proof of real supply.
5. **Localization gap:** `includes/header.php:12` hardcodes `lang="en"`; no language switcher or translation system is visible in the shared shell. The owner-selected English/Bengali/Hindi requirement is not shown as complete.
6. **Missing transaction lifecycle:** the current `contact_requests` states (`new`, `seen`, `replied`, `closed`) do not by themselves represent a complete job lifecycle with worker accept/decline, scheduled work, cancellation, completion evidence and dispute handling.
7. **Trust needs a definition:** a `verification_status` field and report table exist; what was checked, by whom, when, how it expires, and what the badge promises are not established by their presence.
8. **Current location support is text-first:** worker coordinates exist, but current search has no user GPS/radius input. `api/search-workers.php:17-33` accepts text fields; `find-worker.php` presents locality/PIN/date/wage filters. Nearby results require both privacy policy and tested matching logic.
9. **AI needs evaluation and data-lifecycle review:** `api/ai-chat.php` contains a server-side AI path, keyword safety handling, rate limiting and conversation/message writes. This is a useful start, not proof of safe outputs. The exact model contract, retention/deletion, language quality, false negatives and prompt-injection behavior need a test rubric. Uploaded problem images need storage/access/retention review.
10. **No verified hosting/preview:** README contains Hostinger guidance, but no current production or branch-preview URL was verified. A PHP/database branch preview is a prerequisite for meaningful browser QA.

## UI, accessibility and CSS findings

- Static count at audit time: 252 `style=` attributes across PHP templates; shared header/footer/navigation and many dashboard/form pages mix layout directly into markup. This can create inconsistent UI and make responsive states, contrast and maintenance harder. Refactor incrementally into page/component classes; do not respond by adding a giant universal stylesheet.
- Existing CSS is about **14,581 raw bytes** across `assets/css/*.css`; existing JS about **16,214 raw bytes** across `assets/js/*.js`. These are modest source sizes, but gzip/network timing and actual device performance were not measured. A phone “hanging” cannot be diagnosed from CSS file size alone.
- `assets/css/responsive.css` has tablet and mobile breakpoints at 1023px and 767px. It sets `table{min-width:480px}` on mobile; verify each table is in a safe horizontal-scroll wrapper and does not force the whole viewport wider than the device.
- The styles contain short button/card transitions and spinner/typing animations, but no `prefers-reduced-motion` rule was found. Add explicit reduced-motion handling before expanding animation use.
- `includes/header.php:16-17` uses one generic title/description pattern, not per-page search/social metadata. This is an SEO/discoverability issue, not a reason to add trackers.
- `includes/header.php:19-21` loads global CSS on pages and adds optional page CSS. Confirm each `pageCss` is required; keep shared CSS lean and avoid loading unused page-specific styles.
- `assets/js/worker-search.js:60-92` re-renders result cards but does not render pagination in its success path (`:83-88`); it does not cancel stale requests, and its fetch fallback can submit after a request failure. Also verify browser back/forward behavior because it uses `replaceState`. This is a functional search UX gap to address when the search phase is approved.
- `assets/js/main.js:11-14` auto-dismisses all `.alert` elements after six seconds. Important errors may disappear before users finish reading; do not auto-dismiss critical/error messages without an accessible persistent alternative.
- The mobile nav has a basic open class and `aria-expanded`, but its focus behavior, Escape handling, focus return, and reduced-motion behavior need keyboard review.
- No CSS animation library is needed for the proposed motion. Current code can deliver light feedback with a small number of explicit transitions.

## Search, data and scalability findings

- `includes/functions.php:159-295` is the current rule-based search. It includes locality and availability filters and parameterized conditions. Query terms use leading-wildcard `LIKE` across user/category/skills/descriptions/locations (`:205-210`), which may become costly as the dataset grows; benchmark before choosing full-text search or a search service.
- Search orders by availability, verification status and updated timestamp (`:267-270`); the matching explanation is not shown to users. Define fairness and show why ordering occurs before adding more ranking signals.
- `workers` currently has a single `category_id` (`database/schema.sql:46-79`), limiting a worker who legitimately provides multiple trades. A many-to-many services model is a product/data-design candidate, not an automatic migration.
- The search returns a full worker row internally (`includes/functions.php:272-285`), while the JSON API constructs an explicit safe response (`api/search-workers.php:48-80`). Preserve the safe response boundary and audit the server-rendered card path before any private fields are added.
- Search history is persisted for signed-in users (`api/search-workers.php:43-46`; `find-worker.php` also records it). Review retention and privacy before passing GPS coordinates or request content through that path.
- Worker coordinate columns are nullable decimals (`database/schema.sql:60-61`). Meaning, consent, accuracy, freshness and whether they represent home or service base are unknown. Do not calculate distance until this is resolved.

## Evidence table: what is present vs what is still unknown

| Area | Observed in repository | Not proven / missing |
|---|---|---|
| Search | PHP and JS search; filters and DB query | Real usefulness, pagination in live filtering, query scale, GPS radius, multi-language relevance |
| Availability | Dated worker availability schema/UI | Workers reliably update it; stale-state design; completed booking coordination |
| Worker/admin pages | Multiple role-specific PHP pages | Security-tested role matrix and usable end-to-end tasks |
| AI | API/client/config, safety keywords, stored conversations | Safe and accurate in languages; deletion/retention; production model behavior; evaluation |
| Security helpers | CSRF, escaping, PDO prepares, rate-limit helper present | Whole-app penetration/security review, session lifecycle, rate-limit robustness, secret history |
| Responsive UI | Shared CSS and two responsive breakpoints | Real-device/viewport results; horizontal overflow; accessibility conformance |
| Performance | Small raw CSS/JS; SVG placeholders | LCP/INP/CLS, PHP TTFB, database query time, low-end phone behavior |
| Deployment | README setup guide and router | Reproducible build/deploy, host actually selected, preview/rollback/backup proof |

## Priority order recommended

- **P0 — establish truth and safe testability:** protect configuration, reconcile README claims, set up PHP+MySQL CI/preview, inventory real page flows and role/privacy risks.
- **P1 — design the product and shared UI:** define roles and task flows; build a small consistent responsive UI system; establish accessible loading/empty/error states and reduced-motion behavior.
- **P2 — reliable worker supply:** worker multi-skill profile, service area, truthful availability and operational verification.
- **P3 — discovery:** search improvements, optional proximity and locality fallback, query tests/performance.
- **P4 — work lifecycle and trust:** structured request, response/accept/decline/close; report/moderation; evidence-based status.
- **P5 — bounded AI and localization:** only after core safety and data policy; test English/Bengali/Hindi with people, not just machine output.
- **P6 — pilot measurement and launch gate:** user tests, no tracker by default, security/privacy/backup checklist.

The order can change with owner feedback, but implementation should remain phase-sized and evidence-led.

## Audit sources

- Repository files/line numbers above, inspected 2026-12-16.
- [Web Vitals — web.dev](https://web.dev/articles/vitals): LCP, INP and CLS recommended thresholds, checked 2026-12-16.
- [CSS transitions — web.dev](https://web.dev/learn/css/transitions): transitions, accessibility and performance considerations, checked 2026-12-16.
- [prefers-reduced-motion — MDN](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/%40media/prefers-reduced-motion): respect user motion preferences, checked 2026-12-16.
- No source claims that KaajBondhu currently meets these external metrics.
