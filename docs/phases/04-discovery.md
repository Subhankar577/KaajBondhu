# Phase 4 — Search and nearby matching

- **Status:** ✅ **Delivered 2026-12-16** (branch `arena/c2b1af1b-kaajbondhu`). Delivery record at the bottom of this document.
- **Predecessor:** Phase 3 (services/service areas/availability data).
- **Predecessor:** Phase 3 (services/service areas/availability data).
- **Successors:** Phase 5 (requests from results), Phase 7 (AI category handoff feeds search).
- **Owner brief reference:** product phase; requires separate approval before code.

## Goal

Make discovery **fast, explainable and private**: manual locality/category search stays the guaranteed path; optional consent-first proximity improves matching; result ordering is transparent; queries stay performant on mobile networks; nothing about the customer or worker is leaked.

## Inherited constraints (binding)

- Global requirements from `01.6` § "Inherited global requirements" + `site-rule.md` + `DECISIONS.md` (GPS posture: **customer location never persisted by default; worker exact coordinates never exposed; manual search always works when permission denied/timeout/unavailable**).
- `api/search-workers.php` is a core functional page — backend behaviour preserved unless this phase explicitly extends it (owner-approved).
- Sorting note: UI phase 01.7 deliberately did **not** add sorting because no backend `sort` exists (`REMAINING_WORK.md` 1.7.r1). This phase is where the backend `sort` lands.

## Current state (verified 2026-12-16)

- Filters with backend support: `q`, category, location label, PIN, available date, time, min/max wage, min experience, village, town, district → GET form + JSON endpoint; pagination exists; **no `sort` parameter**; ordering is whatever the SQL builds today (undocumented).
- UI: filter rail + mobile bottom sheet + active chips (tested 2026-12-16); result cards show supported fields incl. demo labels.
- `search_history` table stores user searches (signed-in) — reuse, do not duplicate.

## Detailed requirements

### 4.1 Manual search refinement (guaranteed path)
- Document + normalise the current SQL ordering; add explicit tie-breakers (verification_status, recency) so results are stable across pages.
- Add `sort` param with allowlist: `relevance` (default), `wage_asc`, `wage_desc`, `experience_desc`, `availability_soon`. Reject unknown values (fall back to relevance) — no SQL injection surface.
- Result meta: honest counts ("N workers match") using the same query (no separate approximate counters), active-filter summary, working "Clear all" (exists), pagination preserved; optional `load_more` only if it keeps URL/shareability (decision in delivery record).
- Zero-result state suggests removing one filter at a time (client-side hints only).

### 4.2 Optional consent-first geolocation/radius
- Opt-in control: "Search near me" → browser Geolocation API → one-shot coordinate used **in-memory for that request only** (never written to DB/logs; documented in privacy copy).
- Permission denied / timeout / insecure context → silent fallback to manual locality search with an honest inline note (existing rule).
- Worker side: distance uses Phase 3 service areas or private coordinates **server-side only**; output is coarse ("≈ 4 km away" bucket or area label) — never precise worker coordinates, never customer coordinate in response.
- Radius options fixed allowlist (e.g., 5/10/25 km); default manual.

### 4.3 Explainable result ordering
- Every result card can show *why* it ranked: primary reason chips from a fixed enum (`Exact category`, `Available on your date`, `Near your PIN`, `Matches wage range`, `Verified`) — computed server-side from the same query predicates; no invented scores.
- When sorting ≠ relevance, ordering reason shown once at list level ("Sorted by lowest wage").
- If Phase 7 AI handoff is active, the AI-proposed category enters as a normal filter — explainable the same way (model never ranks workers itself).

### 4.4 Privacy & performance
- Query log hygiene: `search_history` stores terms + broad locality only; strip anything GPS-ish; retention aligned with Phase 6 policy.
- Performance budget: p95 search page < 1.5s on preview (measure with harness timing); add indexes for common predicates (category, status, pin/town, availability date) — migration documented like Phase 3.
- Accessibility: sort control is a labelled select/radiogroup; results region `aria-live` count update; keyboard path through filters verified (sheet focus trap already exists — keep).

## Technical design (planned)

- `api/search-workers.php`: accept `sort` allowlist + optional `lat/lng/radius` (validated, ephemeral); distance computed in SQL (haversine) or PHP after indexed pre-filter — pick in delivery record with measured numbers; default path unchanged when params absent.
- No map SDK (rejected), no third-party geocoding (rejected for first scope).
- Indexes: migration up/down per Phase 3 conventions.

## Verification & testing

- Each filter + each sort value: correct results, stable pagination, unknown-sort fallback.
- Geolocation: allow / deny / timeout / unsupported — four scripted browser cases; assert **no coordinate appears in any stored row or response payload** (DB grep + network capture).
- Ordering explanation chips match actual predicates (fixture workers with known traits).
- Performance: timed queries on seeded DB; explain plans recorded for the main query.
- Regression: full harness + functional suite green; `find-worker` cases stay covered.

## Acceptance criteria

1. `sort` implemented backend + UI with allowlist and stable ordering; default relevance unchanged for old links.
2. Consent-first proximity works and is fully ephemeral; manual path always works; privacy assertions in test log.
3. Every ranking is explainable with fixed-enum reasons; no fabricated scores.
4. Query performance measured and indexed; no PII/location leakage.
5. All checks green; delivery record appended here.

## Out of scope

Maps UI, saved searches with alerts, ML ranking, GPS persistence, paid geo APIs, personalisation beyond session.

## Evidence & completion

> **✅ Delivery record — 2026-12-16**
>
> **4.1 Manual refinement:** `sort` param with hard allowlist `relevance (default) | wage_asc | wage_desc | experience_desc | availability_soon` enforced inside `kb_search_workers()` (page + API both pass through it; unknown values fall back to relevance — verified: `sort=x;DROP TABLE workers` → identical order to relevance, no error). Documented ordering: relevance keeps the legacy availability→verified→demo→recency order plus a new explicit `w.id DESC` tie-breaker; every non-relevance sort ends with the same verified/demo/id tie-breakers — repeat queries byte-identical and wage_asc pagination sweeps with **zero duplicate/gapped ids**. `availability_soon` uses an indexed `MIN(available_date)` subquery (param-safe). Result meta: honest `total` from the same query; list-level **"Sorted by …"** note (`#sortNote`, server-rendered + AJAX); **zero-result state suggests removing ONE filter at a time** (server links + JS mirror incl. keyword). **Decision: no `load_more`** — URL-shareable pagination kept (share/back/refresh intact).
>
> **4.2 Consent-first proximity:** "Search near me" + radius select (fixed allowlist **5/10/25 km**, default manual). Browser Geolocation → coordinates sent **only in the POST body** of `api/search-workers.php` — GET with `lat/lng` is ignored by design (URLs land in history/access logs). Server: bounding-box pre-filter (plain arithmetic, portable) → exact haversine (`kb_haversine_km`, PHP) → `w.id IN (…)` filter; distance exported only as a coarse int label **"≈ N km away"** — no worker/customer coordinates in any response key (asserted). Ephemeral: coords never written to DB, `search_history` strips `lat/lng/radius_km` (defence in depth), fixture-coord rows byte-identical after searches. If **no worker has coordinates** → `geo_status=unavailable` → manual results + honest note (the default-data path); if coords exist but none in radius → honest "0 within N km" note. Workers without location data are hidden while proximity is active (stated in the note). Four scripted browser cases all green: **allow** (POST body has coords, URL does not; only the near fixture returns; clear-to-manual restores full list), **deny** ("permission denied … manual search", results unchanged), **timeout**, **unsupported** — each with an honest inline note and manual path intact.
>
> **4.3 Explainable ordering:** server-computed `reasons[]` per result from the **fixed enum** (`Exact category`, `Available on your date`, `Near your PIN`, `Matches wage range`, `Verified`) — emitted only when the matching predicate is actually active/true (predicate↔chip correspondence asserted against fixtures); API re-whitelists the enum (no invented scores). Rendered as chips on cards in **both** render paths (`includes/worker-card.php` + `worker-search.js`), plus the coarse distance chip when proximity is on. Sorting ≠ relevance → one list-level "Sorted by …" line. Phase 7 AI handoff needs no special case: its category enters as the normal `category` filter, so chips explain it identically (noted for phase 07).
>
> **4.4 Privacy & performance:** `search_history` stores summary terms + broad locality only; GPS keys stripped before insert (test: logged-in search with coords → 0 GPS rows). Migration **`database/migrations/002_search_indexes.sql`** (MySQL UP + SQLite-seam UP + DOWN documented): `idx_workers_wage`, `idx_workers_experience`; existing category/verification/location/availability indexes confirmed covering — up×2 idempotent on seam, down removes only the two new indexes, workers untouched. **Measured p95 = 14 ms** over 15 mixed queries (budget 1500 ms); `EXPLAIN QUERY PLAN` captured (evidence above). A11y: labelled `Sort by` select, radius select has sr-only label, existing `aria-live` count/results regions retained, focus-trapped sheet untouched.
>
> **Bug found & fixed en route (pre-existing):** `min_wage`/`min_experience` filters compared `COALESCE(...)` **expression** against PDO string-bound params — no column affinity on the expression → TEXT-vs-number on the SQLite seam → always 0 rows (MySQL's loose typing had masked it; no suite covered `min_wage`). Fixed with `is_numeric()`-validated float/int literals (injection-safe); `min_wage=400` → 11 results, `min_wage=701` → 0, `min_experience=10` → 2 (verified).
>
> **Verification — `tools/preview/discovery.mjs`: 51/51 PASS, FAILS 0** (migration 002 up/up/down; sort allowlist/monotonicity/stability/full-pagination sweep; reason predicate matrix; privacy: URL/body/DB/history greps; perf p95 + EXPLAIN; browser: sort UI + URL share, zero-state hints, geo allow/deny/timeout/unsupported with network capture). **Full regression:** `roles.mjs` **81/81**, `functional.mjs` **25/25, 0 console**, `shoot.mjs` **58/58** — bad-status/unexpected-login/overflow/axe all CLEAN (one transient `ERR_EMPTY_RESPONSE` on the untouched AI route, confirmed non-reproducible on re-run). `php -l` + `node --check` clean.
>
> **Files:** new `database/migrations/002_search_indexes.sql`, `tools/preview/discovery.mjs`; modified `includes/functions.php` (sort/geo/reasons/haversine/history-strip/wage-literal fix), `api/search-workers.php` (sort+POST-only geo+reasons/distance/notes), `find-worker.php` (sort select, geo controls, sort/geo notes, zero-hints), `includes/worker-card.php` (chips), `assets/js/worker-search.js` (geo state, POST path, notes, chips, zero-hints, `chipLabelDisplay`), `assets/css/style.css` (chip/geo/zero-hint styles).
>
> **Decisions recorded:** (a) distance orders nothing by itself — proximity **filters** + coarse label (SQL trig not portable across the seam; set is tiny); (b) no `load_more` (URL shareability wins); (c) sheet footer preview count ignores geo (apply re-searches with it); (d) no map SDK / no reverse-geocoding (coords never become addresses).
>
> **Out of scope respected:** no GPS persistence, no maps UI, no ML ranking, no paid geo APIs, no personalisation beyond session.
