# Phase 5 — Job request and work lifecycle

- **Status:** 📋 Planned; not started. Detailed brief (updated 2026-12-16).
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

Pending execution — append delivery record here when the phase runs.
