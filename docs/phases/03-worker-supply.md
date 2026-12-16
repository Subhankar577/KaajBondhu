# Phase 3 — Worker services, service areas and availability

- **Status:** ✅ **Delivered 2026-12-16** (branch `arena/c2b1af1b-kaajbondhu`). Delivery record at the bottom of this document.
- **Predecessor:** Phase 2 (roles/onboarding), UI 01.7 (Find Workers + profile pages).
- **Predecessor:** Phase 2 (roles/onboarding), UI 01.7 (Find Workers + profile pages).
- **Successors:** Phase 4 (search uses this data), Phase 5 (requests consume availability).
- **Owner brief reference:** product phase; requires separate approval before code.

## Goal

Let a worker accurately represent **what they do** (multiple services), **where they work** (service areas without exposing home address), **when they are free** (dated availability) and **what they expect to earn** (wage ranges) — with safe schema migration, truthful display everywhere, and zero exact-location leakage.

## Inherited constraints (binding)

- Global requirements from `01.6` § "Inherited global requirements" (design/accessibility/truthfulness/verification) + `site-rule.md` + `DECISIONS.md`.
- **Privacy hard rule (existing decision):** never expose worker exact coordinates; customer GPS never persisted by default; manual locality search always available.
- Demo safeguards: `is_demo` rows stay labelled; migrations must not silently convert demo data into "real" claims.

## Current state (verified 2026-12-16)

- `workers`: **single** `category_id` + free-text `other_category`, `skills` (single text blob), `description`, `daily_wage` (single number), location fields (village/post_office/pin_code/block/town/district/state/country, lat/long columns exist but unused in UI), `contact_visibility`, `verification_status`.
- `availability`: per-date rows (`worker_id, available_date, status ∈ available|partially_available|not_available, start_time, end_time, daily_wage, note`) — write/read paths tested green 2026-12-16.
- Worker UI: `worker/profile.php` (single category), `worker/dashboard.php?route` pages, `worker/availability.php` calendar; public display on `worker-details.php`.

## Detailed requirements

### 3.1 Multiple services/skills per worker
- **Schema:** `worker_services` (id, worker_id, category_id, other_label, is_primary, sort_order) + backfill from existing `workers.category_id`/`skills`.
- Keep `workers.category_id` as the primary/searchable category until Phase 4 consumes the new table (avoid breaking `api/search-workers.php` mid-phase; document dual-read strategy).
- UI: manage services on `worker/my-services.php` (exists as page shell) — add/remove rows client-side, single POST endpoint with CSRF, per-row validation against real `categories` table (never free-assign slugs).
- Public profile: show primary category first, then other services as chips; search still filters on primary until Phase 4 upgrades.

### 3.2 Service areas (public vs private)
- **Schema:** `worker_service_areas` (id, worker_id, area_type ∈ village|town|block|district|pin, value, radius_km nullable).
- Worker enters areas they serve — **never** their home address in public output; public profile shows aggregated area labels only (e.g., "Serves: Debra block + nearby PINs").
- Reuse existing locality fields for display; coordinates (if ever used for distance) stay private, server-side only, and only with the existing consent posture — default build does not collect new GPS.

### 3.3 Availability & wage improvements
- Availability calendar stays date-wise with the three existing statuses only (no invented states).
- Optional per-date wage override already exists (`availability.daily_wage`); clarify UI copy: profile wage = expected, per-date = confirmed expectation for that day.
- Staleness rule: if `availability.updated_at` older than N days (config, default 14), show "Schedule last updated X ago" on public profile — honest freshness, no fake "available now" claims.
- Empty/over-availability states: "No upcoming dates published" (honest), never auto-inferred availability.

### 3.4 Safe schema migration
- Written migration (up/down) in `database/migrations/` style consistent with repo; runs on MySQL; equivalent statements work through the SQLite seam for preview testing.
- Backfill must be idempotent; rollback drops new tables only (never deletes original worker rows).
- Verify demo rows: backfill preserves `is_demo` and labels.

## Technical design (planned)

- Tables: `worker_services`, `worker_service_areas` (both InnoDB, FK to `workers.id`, cascade delete with worker).
- APIs: `api/update-services.php`, `api/update-service-areas.php` (worker-session + CSRF + validation; mirror `api/update-profile.php` patterns).
- Read paths: `includes/worker-card.php` and `worker-details.php` extended with dual-read (legacy fields first, new tables when present).
- No map SDK (rejected for first scope), no third-party geo services.

## Verification & testing

- Multi-service CRUD round-trip (create → public profile → delete) incl. primary switching.
- Service area display never contains lat/long or street address (grep rendered HTML).
- Availability: add/edit/remove on multiple dates, future/past bounds, status transitions, stale-banner trigger, empty states.
- Migration: fresh DB install + upgrade-from-current-DB + rollback, on SQLite preview and documented for MySQL staging.
- Permissions: worker edits only own rows; guest/user denied; admin read-only unless moderation needs it.
- Regression: `shoot.mjs` + `functional.mjs` green; availability flow stays in the functional suite.

## Acceptance criteria

1. Worker can maintain multiple services + service areas + dated availability end-to-end; all writes persist to the existing backend.
2. No exact coordinates/address in any public output (automated grep check in test log).
3. Migration up/down documented, idempotent, demo-safe; runs in preview via SQLite seam.
4. Search/profile pages remain correct with dual-read (no regression for un-migrated rows).
5. All UI/axe/overflow/functional checks green.

## Out of scope

GPS collection, radius search UI (Phase 4), job matching (Phase 5), payments, calendars/ICS sync, push notifications.

## Evidence & completion

> **✅ Delivery record — 2026-12-16**
>
> **3.1 Multiple services:** new tables `worker_services` (worker_id, category_id, other_label, is_primary, sort_order; UNIQUE(worker,category); FK cascade) — `workers.category_id` remains the searchable primary (dual-read; `api/search-workers.php` untouched). UI: `worker/my-services.php` "Additional Services" card (dynamic rows, primary shown read-only & managed by the existing primary form). API: `api/update-services.php` (worker-session + CSRF; every row validated against the live `categories` table — never free-assigns slugs; rejects primary duplicate, caps at 10, REPLACE of non-primary rows only in a transaction). Primary mirror: `kb_sync_worker_primary_service()` called from the my-services form POST and `api/register-worker.php` (new workers get their primary row at registration).
>
> **3.2 Service areas:** new table `worker_service_areas` (area_type ∈ village|town|block|district|pin, value, radius_km nullable; ≤8 rows). API: `api/update-service-areas.php` (worker-session + CSRF; PIN validated with `kb_valid_pin`, radius 1–50, type whitelist, REPLACE in transaction). Public output only through `kb_service_area_labels()` → aggregated labels ("Debra block", "PIN 721101 + 5 km") — no coordinates/street data ever; fallback on profile = existing locality label when no areas listed. UI: "Service Areas" card with public-preview line + privacy note.
>
> **3.3 Availability & wage:** calendar statuses unchanged (available/partial/not_available). Copy clarified: profile wage = standard expectation, per-date wage = confirmed expectation for that day (`worker/availability.php` label/hint + `worker-details.php` availability hint). Staleness: `KB_AVAIL_STALE_DAYS = 14` (`config/app.php`) → public profile shows "**Schedule last updated X days ago — please confirm before work**" when the newest upcoming row is older; empty schedule shows honest "**No upcoming dates published**". `kb_worker_upcoming_availability()` now uses portable PHP date params (works on MySQL + SQLite seam; previously `CURDATE()`/`DATE_ADD()` broke silently on SQLite).
>
> **3.4 Migration:** `database/migrations/001_worker_services_and_areas.sql` — UP (CREATE IF NOT EXISTS ×2 + idempotent backfill of one primary row per categorised worker from `workers.category_id`/`other_category`, never touching `workers` rows or `is_demo`), DOWN commented (drops only the two new tables). Same CREATEs appended to `database/schema.sql` (fresh installs) and demo seeds added to `database/demo-data.sql` (additional services grounded in each demo worker's own skills text; areas from their own locality fields; `workers.is_demo` stays 1).
>
> **Verification (`tools/preview/supply.mjs`, run from /tmp/kb-qa): 39/39 PASS, FAILS 0 —**
> - Migration: old-DB → up (tables created, workers/users/availability counts unchanged, demo flags preserved, backfill = categorised workers) → up again idempotent → down removes only new tables. SQLite seam via convert.py translation; MySQL statements documented for staging.
> - API/HTTP: guest → 401 (with valid public CSRF), non-worker user → 403, missing CSRF → 419, invalid category/primary-duplicate/bad PIN/bad area-type → 422.
> - Round-trips: register → primary row auto-created; add 2 services → DB rows + public chips ("Carpentry", "Test extra service") with primary chip first; save 2 areas → labels "Debra block" + "PIN 721101 + 5 km" on profile; clear services → primary chip only.
> - Form sync: primary change via my-services form → exactly one primary row matching `workers.category_id`; additional rows survive.
> - Privacy greps on rendered public HTML (test + demo profiles): no `latitude`/`longitude`, no coordinate-like decimals — CLEAN.
> - Availability: empty → "No upcoming dates published"; backdated row (30 days) → "Schedule last updated 30 days ago" banner.
> - Search regression: `api/search-workers.php?category=plumber` still returns results (dual-read intact).
> - Demo showcase: demo worker 9001 shows seeded extra-service chip + "PIN 721124 + 5 km" areas + fictional label; privacy grep clean.
>
> **Full regression:** `roles.mjs` **81/81**, `functional.mjs` **25/25, 0 console errors**, `shoot.mjs` **58/58** — bad-status/unexpected-login/overflow/axe/console all CLEAN (one transient nav-retry log, recovered 200). `php -l` clean on all touched files.
>
> **Also fixed en route:** `api/register-worker.php` warning when `contact_visibility` omitted (ternary read the raw key — pre-existing bug that corrupted the JSON response); ARIA labels on the new dynamic selects/inputs (axe `select-name` ×4 → 0).
>
> **Files:** new `database/migrations/001_worker_services_and_areas.sql`, `api/update-services.php`, `api/update-service-areas.php`, `tools/preview/supply.mjs`; modified `database/schema.sql`, `database/demo-data.sql`, `config/app.php`, `includes/functions.php` (5 helpers + portable availability query), `worker/my-services.php` (2 cards + JS), `worker-details.php` (chips/areas/staleness/empty/wage copy), `worker/availability.php` (copy), `api/register-worker.php` (primary sync + visibility fix).
>
> **No schema changes beyond the two approved brief tables; no GPS collected; out-of-scope items (radius search UI, job matching, ICS, push) untouched.**
