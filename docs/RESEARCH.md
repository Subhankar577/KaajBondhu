# Research and direction — KaajBondhu

**Research checked:** 2026-12-16 (UTC)

**Status:** Draft for owner discussion; no feature build approved.

**Playbook reference:** AppFlow webplaybook v1.7, pinned at [`f3c2d1c3addbf07fc0632b7384a63f078a59e602`](https://github.com/pabi277/AppFlow/tree/f3c2d1c3addbf07fc0632b7384a63f078a59e602/webplaybook). The pinned web plan is for new sites; its plan-first, dated-decision, reuse, phase and quality disciplines are adapted here. The existing PHP application is not being re-created as a static site.

## Direction under discussion

**KaajBondhu should help people discover and contact suitable local workers across urban and rural communities, with optional distance-based search and a manual locality fallback.** Begin with a bounded pilot where real worker coverage can be checked. Do not claim availability outside the pilot or infer that a GPS fix means a worker can travel there.

This is an interpretation of the owner’s correction (“not only Kolkata urban + rural”), not a confirmed national rollout decision. The initial pilot geography is unresolved. Primary audiences are residents seeking help with a local repair/service and independent workers seeking relevant work; both sides need clear, low-friction communication and truthful availability.

**Core job to solve:** “I need a worker for this type of job near my area; help me find someone who appears suitable, understand how current their availability and trust information is, and contact them safely.”

## Existing repository evidence (read 2026-12-16)

- Owner describes the current application as a template/prototype—about “1%” of the intended product—and expects significant UI, workflows, backend/data design and product work. This is the product-maturity source of truth for planning. Files and endpoints in the repo are not evidence that these flows are complete, tested with users, or production-ready.
- `README.md` describes KaajBondhu as a PHP/MySQL platform for local workers and currently calls out a Debra / Paschim Medinipur pilot. It documents PHP 8.1+, MySQL/MariaDB, Apache/LiteSpeed, and a Hostinger deployment path; those instructions do not prove a production site is deployed or that Hostinger has been selected.
- `database/schema.sql:46-79` stores worker locality fields and nullable `latitude`/`longitude`, plus a verification state and contact-visibility setting. `database/schema.sql:82-97` models dated availability.
- `find-worker.php:10-45, 48-122` supports keyword/category, locality, PIN, date/time, wage and experience filters, plus server-rendered results. It has no “use my location” control or radius field.
- `api/search-workers.php:17-33` accepts locality and other filters, but no latitude/longitude/radius. `api/search-workers.php:48-80` serializes worker cards without the worker coordinate fields, a useful privacy baseline to preserve.
- `includes/functions.php` contains `kb_search_workers()` (around line 159 at research time); its current SQL behavior must be inspected in the implementation phase before choosing the precise query design.
- The repository contains code and schema paths for contact requests, saved workers, reports, admin pages, availability, and an AI helper. Treat these as prototype surfaces to audit and potentially replace/refactor—not as complete product capabilities. Their end-to-end quality has not been independently validated here. English/Bengali/Hindi is an owner-selected product requirement; current localization coverage is unverified.
- `assets/css/style.css` defines existing seed tokens: primary green `#176B55`, dark green `#104C3E`, light green `#E9F5EF`, warm accent `#F5A623`, surface `#F8FAFC`, text `#172B26`; preserve and test contrast before changing them.
- No deployment URL, production status, completed user research, traffic numbers, or worker coverage dataset was verified. Do not infer them from demo data or README instructions.

## Search phrase hypotheses (India; checked 2026-12-16)

These are **candidate phrases to validate**, not keyword-volume, ranking, or demand claims. Search results and pages can vary by city, language, device, and personalization. No search-volume tool was used.

| Language | Exact phrase candidate | Searcher intent |
| --- | --- | --- |
| English | “plumber near me” | Find nearby urgent/ordinary repair help |
| English | “electrician near me” | Find a local electrician |
| English | “plumber in [village/town]” | Search without granting GPS |
| English | “electrician in [block/district]” | Broader-area search in a low-density location |
| Bengali | “কাছাকাছি প্লাম্বার” | Nearby plumber discovery; exact wording needs native-user validation |
| Bengali | “আমার এলাকায় ইলেকট্রিশিয়ান” | Electrician in my area; exact wording needs native-user validation |
| Hindi | “मेरे पास प्लंबर” | Nearby plumber discovery; validate natural phrasing with Hindi-speaking users |
| Hindi | “मेरे इलाके में इलेक्ट्रीशियन” | Electrician in my area; validate natural phrasing with Hindi-speaking users |

Justdial’s current result page itself surfaces “plumbers near me” / “plumbers nearby” and local place-based search behavior, but that is evidence of platform phrasing, not search volume or an independent keyword ranking. [3]

## Comparable services — clean-room notes only

Reviewed 2026-12-16. Notes describe public product behavior/positioning only. No code, copy, logos, images, or distinctive layouts are to be reused. Public pages are not independent usability tests; service availability and features can differ by location.

| Comparable | What it does well / observed | Gaps or fit limits for KaajBondhu | Evidence limits |
| --- | --- | --- | --- |
| [Urban Company — Vijayawada](https://www.urbancompany.com/vijayawada) | City-specific service entry point; presents categories, trained/vetted professionals, transparent or fixed-price positioning, and support promises. Useful benchmark for clear service choices and trust information. | It is a managed services model, not a simple open directory of independent village workers. Copying its standardized scope/pricing assumptions could exclude informal, varied-scope, low-density work. | Company marketing statements; page is city/category dependent. It does not prove rural coverage or that each promise applies to every service. |
| [Sulekha — About](https://www.sulekha.com/collateral/aboutus) | Frames discovery around understanding a customized need and matching it to local service professionals; highlights broad service categories. Useful benchmark for capturing the job context rather than only asking for a trade name. | Its broad marketplace and lead-matching approach may create more form friction and provider competition than KaajBondhu’s first pilot needs. Public about page does not establish the quality of each match. | Company self-description; any user/provider counts are not treated as independently verified. |
| [Justdial — local plumbers example](https://www.justdial.com/Mangalore/Plumbers-in-Kalavar/nct-10378025/page-3) | Shows local search, distance, addresses/areas, ratings and review signals; explicitly distinguishes its listing verification from endorsement and advises user due diligence. Useful benchmark for locality fallback and honest verification language. | Directory breadth can leave the user to compare many entries and verify scope, price, availability, and safety themselves. A distance label alone does not confirm travel willingness or a booking. | One category/area example, dynamically changing listing data; not a representative quality or coverage audit. |

**What not to imitate:** city-wide coverage claims without supply; ratings without completed-job evidence; “verified” language that implies a guarantee; a map that reveals exact homes; mandatory GPS; or a large lead form before proving it improves matching.

## Feature priorities and scope

### First capability to validate: consent-based nearby search

- Offer a user-initiated “Use my location” action with a plain explanation before requesting browser permission.
- Keep manual village/town/block/district/PIN search fully usable if permission is denied, timed out, unsupported, or inaccurate.
- Let the person select a modest radius (proposed options 5/10/25/50 km; values remain a reversible design decision until pilot evidence). Distance means approximate straight-line distance, not route time or guaranteed travel range.
- Combine proximity with existing category, date/time availability and other current filters. Preserve an understandable fallback for workers without usable coordinates.
- Display only an approximate distance/area; never return or render a worker’s exact coordinates. Do not store a customer’s GPS point by default. Avoid location in query strings, search history and application logs unless an explicit, reviewed need changes this policy.
- Validate worker-coordinate provenance and quality before relying on it. A missing or stale coordinate must not silently exclude a worker from manual search.

### Later candidates (not approved for first increment)

1. **Job-request clarity and response lifecycle:** improve existing contact request into structured task details, worker response, and close-out—only after current flow is audited.
2. **Multilingual completeness:** English/Bengali/Hindi across search, profile, registration, error, privacy and worker dashboards; native review before public claims.
3. **Trust signals with evidence:** explain verification scope; freshness on availability; consider completed-job reviews only if the system can prove the work was completed.
4. **Low-bandwidth and accessible interaction:** reduce unnecessary payload, ensure keyboard/screen-reader handling, readable controls and graceful network errors.
5. **Pilot evaluation:** supervised task-based tests, no trackers. Record only consented, minimized research notes; do not add analytics under the current decision.

### Explicitly out of first scope

Live worker tracking, exact-address map pins, turn-by-turn routing, third-party geocoding, payments/escrow, chat/push/SMS integrations, AI matching, dynamic prices, background location, new monetization, analytics, nationwide worker claims, ratings without completed-job evidence, and wholesale visual redesign.

## Reuse map (whole-project scan; checked 2026-12-16)

AppFlow’s reuse verdicts: **DEPEND / ADAPT / STUDY / BUILD / REJECT**. Activity/licence is recorded where an external open-source candidate is relevant. Existing application code is reused as project baseline, not treated as a newly licensed package.

| Capability | Candidate / evidence | Licence and activity checked | Verdict | Reason |
| --- | --- | --- | --- | --- |
| Application stack | Existing project: PHP 8.1+ + MySQL/MariaDB + HTML/CSS/vanilla JS; see `README.md`, `config/`, `api/`, `database/` | Current repo baseline; no new third-party package. PHP upstream identifies PHP source as BSD-3-Clause; project’s own licence is not found/confirmed. | **DEPEND (existing)** | Preserve the functioning architecture. Do not rewrite as a static site or introduce a framework absent measured need. |
| Browser geolocation | W3C Geolocation API via MDN documentation | Web platform API, not a shipped third-party library; HTTPS/secure context and user permission are required. Checked 2026-12-16: [MDN](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API). | **DEPEND (platform)** | Use only on explicit user action and with deny/manual fallback. |
| Distance computation | Small, bounded server-side distance calculation over existing worker latitude/longitude | No external dependency proposed; correctness must be tested against known fixtures and range/coordinate validation. | **BUILD (small)** | The task is narrow; no need for a mapping SDK just to sort/filter results. |
| Map rendering | [Leaflet](https://github.com/Leaflet/Leaflet) | Project states ~40 KB gzipped JS and describes interactive maps; repository has CI and contribution docs, but current exact release/activity and tile provider terms were not independently audited for a planned version. | **REJECT for first increment; revisit only if map need is proven** | A map is not needed to filter by radius and adds tiles, privacy and network costs. Not a claim that Leaflet itself is unsuitable. |
| UI/component system | Existing `assets/css/style.css`, `responsive.css`, HTML patterns | Existing project files; no new external UI kit. Existing styles already provide buttons, forms, cards, responsive patterns. | **ADAPT** | Extend existing interaction patterns, after accessibility and contrast checks; do not copy competitor layout. |
| Fonts/icons | System font stack in `assets/css/style.css`; existing emoji/text symbols in current UI | No external font/icon dependency to license or download. | **DEPEND (existing)** | Keep data-light; use text labels, not color or icon alone. |
| Forms and request handling | Existing PHP endpoints, `includes/csrf.php`, `includes/functions.php`, prepared DB flow to be verified in phase | First-party code; not independently audited in this planning pass. | **ADAPT** | Reuse established validation, CSRF, and response conventions after evidence review; do not add a hosted form service. |
| Accessibility testing | [axe-core](https://github.com/dequelabs/axe-core) | GitHub project describes automated accessibility engine; licence is linked from its repo but exact version/license details must be checked when pinned; current activity/release not verified to version-pin standard. | **STUDY now; DEPEND only after version/licence/activity audit** | Candidate for checks, not an unconditional dependency; automated results do not replace keyboard and screen-reader review. |
| Hosting/deployment | Current README documents Hostinger shared hosting; no live service or branch preview verified | Host plan, terms, branch-preview support and PHP/database behavior must be checked before use. | **STUDY / undecided** | GitHub Pages is not suitable for this PHP/database product. No new host or paid tier is selected. |
| Analytics/monetization | None | Owner’s recorded choice: none, 2026-12-16. | **REJECT** | Do not install trackers, ads, or payment features. |

## Proposed design direction (extension, not redesign)

- Keep the existing KaajBondhu visual identity and CSS tokens as a starting point; confirm actual contrast and focus visibility in tests.
- Add a compact location control inside the existing worker-search journey: manual location first remains visible; “Use my location” is an optional action; radius is shown only after a location is selected.
- Present results as the current worker cards, with a short approximate-distance label and explicit availability freshness. Do not use a full-screen map in the first increment.
- Use plain language, explicit labels, visible permission-denied/timeout states, and consistent controls across English, Bengali, and Hindi. Translation quality requires human review.
- No color-only signals; no preselected location permission; no background location collection.

## Proposed pre-written kill test

Before calling proximity search ready for a limited pilot, run a documented, consented usability test with at least **10 target users**, including both urban and rural contexts if the pilot can recruit both. Keep this as a usability sample, not a claim of population representativeness.

Ship-next only if all are true:

1. At least **8/10** participants can find an appropriate seeded worker without facilitator help in **2 minutes** using either GPS or manual search.
2. **100%** of permission-denied/unavailable test paths retain working manual locality search.
3. **100%** of coordinate fixtures match the expected inside/outside-radius result; invalid, absent and out-of-range coordinates never crash or disclose data.
4. **Zero** customer GPS coordinates are persisted in DB/search history/logs in the tested flow, and no worker exact coordinate is present in public HTML/API responses.
5. No unresolved critical/serious accessibility violation on the changed flow; keyboard-only location selection and clear result status work.

If any condition fails: hold launch, fix or remove the proximity shortcut, and retain existing manual search. Do not rewrite this test after seeing results without an owner decision recorded in `DECISIONS.md`.

## Sources and evidence limits

- AppFlow webplaybook v1.7, pinned commit above: `webplaybook/PLAN.md`, `START.md`, `RULES.md`, `PURPOSE.md`; `knowledge/stack-choice.md`, `reuse-web.md`, `hosting-deploy.md`, `quality-gates.md`, `discoverability.md`, `security-privacy.md`, `content-structure.md`; `templates/site-rule.md`, `site-prompt.md`, `templates/docs-system/` — checked 2026-12-16. Used as process guidance; its new-site/static-first assumptions do not override this existing application.
- [Urban Company — Vijayawada](https://www.urbancompany.com/vijayawada) — service categories, city-specific service discovery and company trust/pricing positioning; checked 2026-12-16; self-published.
- [Sulekha — About](https://www.sulekha.com/collateral/aboutus) — company’s stated local-service matching model; checked 2026-12-16; self-published.
- [Justdial — local plumbers in Kalavar/Mangalore](https://www.justdial.com/Mangalore/Plumbers-in-Kalavar/nct-10378025/page-3) — observed locality/distance/listing pattern and verification disclaimer; checked 2026-12-16; one live category/area page.
- [MDN — Geolocation API](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API) and [getCurrentPosition](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation/getCurrentPosition) — secure-context and explicit permission requirements; checked 2026-12-16.
- [Leaflet GitHub](https://github.com/Leaflet/Leaflet) — candidate map-library project description; checked 2026-12-16; not selected and no exact release pinned.
- [axe-core GitHub](https://github.com/dequelabs/axe-core) — accessibility testing candidate; checked 2026-12-16; no version/license pin selected.
- Exact search phrases above are hypotheses. No keyword volumes, current rankings, or market-size claims are asserted.
