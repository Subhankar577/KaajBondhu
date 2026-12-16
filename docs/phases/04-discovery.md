# Phase 4 — Search and nearby matching

- **Status:** 📋 Planned; not started. Detailed brief (updated 2026-12-16).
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

Pending execution — append delivery record here when the phase runs.
