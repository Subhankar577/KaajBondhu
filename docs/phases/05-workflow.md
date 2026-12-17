# Phase 5 — Job request and work lifecycle

- **Status:** ✅ Delivered 2026-12-16 (commit `7177d7f`, PR #3) — delivery record below.
- **Predecessor:** Phase 3 (availability/wage truth), Phase 4 (discovery entry points).
- **Successors:** Phase 6 (disputes/reports on requests), Phase 9 (pilot measures this flow).
- **Owner brief reference:** product phase; requires separate approval before code. **No payments in scope.**

## Goal

Turn the current one-shot "contact worker" into a clear, honest **request ↔ response lifecycle**: a resident states what they need, a worker accepts/declines with real information, both sides see a truthful status timeline, and either side can close the request — without fake "booked/completed" claims, without chat/payment systems, and with full authorization.

## Inherited constraints (binding)

- Global requirements from `01.6` § "Inherited global requirements" + `site-rule.md` + `DECISIONS.md`.
- Preserve `contact_requests` semantics unless this phase explicitly evolves them (audit first — Phase 2/6 overlap).
- Truthfulness rules: status transitions only reflect real actions by real parties; no auto-"completed", no fabricated response-time stats.
- Notifications: no delivery channel exists today — any "notify" requirement must be owner-approved channel (email/SMS) or degrade to in-app states only (default: in-app).

## Current state (verified 2026-12-16)

- `contact_requests` table + `api/contact-worker.php` + worker "Incoming Contact Requests" page + user "Contact History" page exist (tested shell in UI phases).
- Worker privacy modes (`public` / `request_only` / `hidden`) gate how contact starts (`worker-details.php`).
- Reports (`reports`) and demo labelling already exist.

## Detailed requirements

### 5.1 Structured service request (resident side)
- Request form (from worker profile or find-results "Contact"): category (prefilled from profile), short description (bounded, plain text), preferred date window (optional; validated against worker availability when known), locality (broad label/PIN — **no GPS**), contact preference.
- Draft persistence for signed-in users (optional table `job_requests` — see schema); guests must sign in before final submit (honest gate, no silent anonymous spam).
- Duplicate-submission guard (idempotency key or disable-on-submit + server-side dedupe window).

### 5.2 Worker response actions
- Worker sees incoming requests with accept / decline / ask-question-once (bounded template reply — not a chat product).
- Accept sets an agreed slot only if it matches a real availability row (or worker explicitly overrides with a note — override is logged, honest).
- Decline requires a fixed-reason enum (too far / not my trade / unavailable / other) — reasons aggregated later for pilot insight; never shown publicly per-worker.

### 5.3 Status timeline & history
- State machine (single source of truth, enforced server-side):
  `draft → submitted → accepted | declined | expired → in_progress? → completed | cancelled`
  - Default conservative mapping: `completed` only by **resident confirm** or worker confirm + resident no-response after N days (decision recorded; no silent completion).
  - `expired`: auto after window end with no response (honest "no response").
- Timeline UI on both dashboards: actor, timestamp, status — from real rows only.
- Every transition: role check + CSRF + audit-friendly logging (reuse `admin_logs` pattern or request-scoped events table).

### 5.4 Cancellation / close-out
- Either side can cancel before completion with a reason enum; after completion either can "reopen dispute" → hands to Phase 6 report flow (no new dispute product here).
- Retention: request rows retained per Phase 6 policy; user-visible delete = soft-hide for requester (documented).

### 5.5 History & dashboards
- User: requests list (statuses + filters) alongside existing contact history.
- Worker: pipeline view (new/accepted/declined/expired) — counts are real row counts, no vanity metrics.
- Admin: read-only overview for pilot measurement (counts by status) — moderation powers come in Phase 6.

## Technical design (planned)

- **Schema (if approved):** `job_requests`, `job_request_events` (append-only timeline), optional `job_request_replies` (single bounded worker reply). FKs + indexes on (requester), (worker), (status, created_at). Migration up/down + SQLite-seam parity per Phase 3 conventions.
- **APIs:** `api/create-request.php`, `api/respond-request.php`, `api/update-request-status.php` — all: session role, CSRF (`kb_api_require_csrf`), allowlisted enums, ownership checks (`worker_id`/`user_id` match), rate limiting pattern copied from existing endpoints.
- **UI:** extend existing `user/*` and `worker/*` pages + one new section on `worker-details.php` ("Request this worker") respecting `contact_visibility`.
- Reuse, don't replace: `contact_requests` remains for simple contact; document relationship (either migrate rows forward with backfill or keep both with clear copy — decide in delivery record before coding).

## Verification & testing

- Full state-machine matrix: every (role, action, from-status) → allowed/denied; denied paths return 403/flash, never mutate.
- CSRF missing/invalid on each endpoint; duplicate submit; expired window; accept-without-availability override path.
- Privacy: requester phone never shown to worker beyond existing contact channel; worker reasons not public; no GPS fields.
- Authorization sweep: user cannot act on another user's request; worker cannot act on others' requests; admin read-only here.
- Notification absence: UI shows in-app states only — no "SMS sent" style lies.
- Regression: full `shoot.mjs` + `functional.mjs` + new lifecycle cases appended to functional suite.

## Acceptance criteria

1. End-to-end lifecycle works for both roles with server-enforced transitions and full timeline truth.
2. No payment/chat/booking claims; `completed` only via defined rules; expired behaves honestly.
3. All mutations authorized + CSRF'd; privacy assertions pass; demo workers labelled in any request UI.
4. Migrations documented/upgraded/rolled back safely; regression suites green.
5. Delivery record appended here with test log.

## Out of scope

Payments/escrow, real-time chat, mobile push/SMS, dispute resolution product (Phase 6), worker-side marketing profiles, auto-matching beyond filters.

## Evidence & completion

> **✅ Delivery record — 2026-12-16**
>
> **Relationship decision (recorded before coding): `contact_requests` is KEPT alongside the new `job_requests`.** `contact_requests` remains the simple quick-contact message (worker inbox page, one message, no lifecycle); `job_requests` is the structured request with the full state machine. They solve different needs (fast hello vs. accountable work order), both are surfaced honestly, and nothing migrates between them. No feature is removed.
>
> **5.1 Schema + state machine:** migration **`database/migrations/003_job_requests.sql`** — `job_requests` (resident-owned, worker-targeted, category FK, bounded `description` ≤1000, optional date window, **broad locality/PIN only — decimal-coordinate patterns rejected server-side**, contact pref enum, agreed date + override note, decline/cancel reason enums, worker-completed flag, soft-hide) and **`job_request_events`** (append-only timeline: actor role + name, event enum `created/submitted/accepted/declined/expired/started/completion_confirmed_worker/completed/cancelled/reply/override_used/auto_completed`, note). MySQL UP idempotent (`CREATE TABLE IF NOT EXISTS`) + commented DOWN (events first, FK cascade). `database/schema.sql` + `database/demo-data.sql` carry the same DDL + demo seeds (request 9001 submitted, 9002 accepted with an agreed date matching its real availability row; 5 timeline events). **Server-enforced transitions** live in `includes/job-requests.php` (`KB_JR_TRANSITIONS` + optimistic `WHERE id=? AND status=?` — a stale actor gets 409, never a silent double-transition): `draft → submitted → accepted|declined|expired|cancelled`, `accepted → in_progress|cancelled`, `in_progress → completed|cancelled`, terminal states immutable.
>
> **5.2 Honest closes:** `completed` happens only via (a) resident `confirm_complete`, or (b) worker `completion_confirm` **plus** resident no-response after **`KB_REQUEST_COMPLETION_DAYS = 7`** — the auto-close writes a `system` `auto_completed` event (never silent). `expired` fires lazily when the request window ends (date-window end, or 7 days for window-less requests) with an honest *"No response before the request window closed."* system event. Lazy transitions run scoped to the viewing user/worker (global for admin), `LIMIT 50`, and re-fetch after running so the timeline shown is always truth. **Worker accept** requires the agreed date to match a real `availability` row — otherwise an explicit ≥10-char **override note** is mandatory and an `override_used` event records it honestly. **Decline** requires the fixed reason enum (`too_far/not_my_trade/unavailable/other`) — stored privately, aggregated never public. **One bounded reply** per request (stored as a single `reply` event; second attempt → 409 — not a chat). **Either side can cancel** pre-completion with the fixed enum `no_longer_needed|found_someone_else|schedule_conflict|other` (same enum for resident and worker, `includes/job-requests.php`); after completion only a Phase-6 dispute/reopen path (no new product here). Resident **soft-hide** (user-visible delete) hides from their list; hard delete is reserved for drafts (owner-only, explicit, logs nothing sensitive).
>
> **5.3 APIs + authorization:** three endpoints — `api/create-request.php` (resident-only; rate limit `job_request` 15/h; validation: ≥10-char description, date window sanity + ≤90 days ahead, no GPS-like locality, no self-request, no hidden/rejected worker; **dedupe: one open request per resident+worker → 409**; `draft|submit`), `api/respond-request.php` (worker-owned; `accept/decline/reply/start/completion_confirm/cancel` — non-owned → **404**, no existence leak), `api/update-request-status.php` (resident-owned; `submit/cancel/confirm_complete/hide/delete_draft` — non-owner → 404). Every mutation: session role check **+ CSRF (header or body) + allowlisted enums + ownership**; denials are 401/403/419/422/409 JSON that never mutate; admin is **read-only** (moderation = Phase 6). Requester phone never enters `kb_jr_safe()` or any join the worker sees — contact flows only through the existing contact channel after acceptance; no GPS fields exist in the request schema.
>
> **5.4 Pages:** `worker-details.php` gained the **`#request` card** (category prefill, bounded description, optional date window with an availability-match hint computed against the worker's real rows, broad locality, contact pref; guest → sign-in gate with `next`, own profile → friendly block, demo badge shown, Send Request / draft buttons, disable-while-busy); `user/requests.php` (filter chips with **real row counts**, list, empty state); `user/request-detail.php` (profile block, full timeline `<ol>`, contextual actions: draft submit/delete, cancel-with-reason, confirm-completion with pending-worker banner, soft-hide, post-completion report link); `worker/requests.php` (pipeline chips with **real row counts**, drafts excluded — workers never see drafts); `worker/request-detail.php` (timeline + accept with date/override, decline with reason, one-reply, start, completion confirm, cancel); `admin/requests.php` (**read-only**: counts-by-status + last-20 table, no action buttons). Nav links added to every sidebar (user/worker/admin). **In-app states only — no SMS/push/notification claims anywhere**; demo workers in request UI are labelled.
>
> **5.5 Verification — test log (all green, `LD_LIBRARY_PATH=/tmp/al2023/lib`, DB `/tmp/kb-qa/kb.sqlite` rebuilt from `schema.sql` + `demo-data.sql`, admin re-seeded):**
>
> | Suite | Result | Coverage |
> |---|---|---|
> | `discovery.mjs` | **56/56 PASS, FAILS 0** | includes new **migration 003** up/up/down: pre-003 DB copy + converted DDL → both tables, second apply idempotent, column parity vs fresh `schema.sql` build, demo seeds present (12 rows/47 events at run time), DOWN removes only the two job tables with users intact |
> | `roles.mjs` | **101/101 PASS, FAILS 0** | 29→**34 routes** (added user requests + detail, worker requests + detail, admin requests) × guest/user/worker/admin + redirect-back/open-redirect behaviors |
> | `functional.mjs` | **TOTAL: 63, FAILS: 0** (25 core + **38 phase-5 lifecycle**) | lifecycle matrix: registration → create (201) / duplicate 409 / short 422 / GPS-locality 422 / no-CSRF 419 / guest 401 / worker-on-resident-API 403 / worker-create 403; accept off-availability 422 → accept+override 200 + `override_used` event; reply once → 2nd 409; start → `in_progress`; worker completion-confirm keeps status + flag; resident confirm → `completed`; decline enum 422→200 + reason private on public profile; resident-on-worker-API 403; foreign worker 404; lazy expiry on list + `system` event; draft save → invisible to worker → submit; timeline UI ≥8 events; detail hides requester phone; admin overview counts + admin-on-worker-API 403; request section + demo notice |
> | `shoot.mjs` | **68/68 entries CLEAN** (34 routes × mobile+desktop) | 0 bad statuses (only the intended notfound 404s), 0 overflow, **0 axe violations**, 0 console errors |
> | `supply.mjs` | **39/39 PASS** | phase-3 regression intact |
> | `ctacheck.mjs` / `axe-final.mjs` | clean / CLEAN | 360/390/430 metrics; admin shell axe |
> | `php -l` sweep | **28/28 files clean** | all new + sidebar-edited PHP |
>
> **Bugs found & fixed en route:** (1) `api/create-request.php` ternary read `$input['contact_preference']` directly after a `??`-guarded check → PHP warning printed before `http_response_code()`, so statuses degraded to 200 with a non-JSON prefix (browser saw empty 200s) — fixed with a normalized temp variable; (2) mobile overflow on both request lists (grid track sized to the nowrap date row → 511 px) — `grid-template-columns:minmax(0,1fr)` + wrap; (3) admin requests table needed the focusable `table-wrap` region (`tabindex/role/aria-label`); (4) harness hardening: `functional.mjs` sends an explicit form content-type (string bodies default to `text/plain` → empty `$_POST`) + retries transient network failures; `discovery.mjs` `setupFixtures` normalizes category/pin/coords on whichever non-demo workers it picks (QA runs polluted the pair); guest `next` link uses the `kb_safe_next` path format.
>
> **Files:** new `database/migrations/003_job_requests.sql`, `includes/job-requests.php`, `api/create-request.php`, `api/respond-request.php`, `api/update-request-status.php`, `user/requests.php`, `user/request-detail.php`, `worker/requests.php`, `worker/request-detail.php`, `admin/requests.php`; modified `config/app.php` (2 N-day defines), `database/schema.sql`, `database/demo-data.sql`, `worker-details.php` (request section + JS + nav), 17 sidebar nav links (user×5, worker×5, admin×7), `assets/css/style.css` (request list/timeline/chip styles), harness `tools/preview/{shoot,roles,functional,discovery}.mjs`.
>
> **Decisions recorded:** (a) contact_requests kept alongside job_requests (above); (b) single worker reply = one `reply` event (bounded, once); (c) drafts are worker-invisible and hard-deletable by owner; submitted+ rows are retained (soft-hide for the resident); (d) requester phone never leaves the server for worker-facing views; (e) decline reasons stay private (aggregation/reporting = Phase 6); (f) no auto-matching, no notifications — every state is visible in-app only.
>
> **Out of scope respected:** payments, chat, push/SMS, dispute/reopen product (Phase 6), auto-matching, marketing profiles. **Committed** in PR #3 (`7177d7f`).
