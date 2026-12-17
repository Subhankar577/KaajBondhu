# Phase 6 — Trust, safety and administration

- **Status:** ✅ Delivered 2026-12-16 (delivery record at the bottom).
- **Predecessor:** Phase 2 (roles), Phase 5 (requests generate disputes).
- **Successors:** Phase 9 (launch checklist consumes these controls).
- **Owner brief reference:** product phase; requires separate approval before code. **No identity-Document vendor selected.**

## Goal

Define and enforce **evidence-based trust**: what "Verified" actually means, how reports are moderated with history, who can do what in admin (with audit), and how abuse/demo content is contained — so every trust claim on the site matches real evidence and real processes.

## Inherited constraints (binding)

- Global requirements from `01.6` § "Inherited global requirements" + `site-rule.md` + `DECISIONS.md`.
- **Truthfulness:** never claim verification levels the platform does not perform; demo profiles stay labelled; no fake review/star systems.
- **Security:** admin actions enforce `kb_require_role(['admin'])` server-side; hiding buttons is never enough (existing rule, tested).
- Settings UI must never display secret values (existing rule).

## Current state (verified 2026-12-16)

- `workers.verification_status` ∈ pending/verified/rejected with admin actions on `admin/workers.php` (Verify/Reject/Set Pending; demo rows intentionally have no moderation buttons — tested).
- `reports` (profile reports, status open/reviewed/resolved/dismissed + optional suspend flag) with `admin/reports.php` — status transition tested 2026-12-16.
- `admin_logs` audit table + page exist; `admin/settings.php`, `admin/categories.php` shells; login throttling exists (session-based).

## Detailed requirements

### 6.1 Evidence-based verification definition
- Publish (in this file + user-visible copy) exactly what admin Verify checks: e.g., mobile reachable, category plausible, locality consistent, no duplicate account, demo flag off. **No document upload/vendor in first scope** — if the owner later adds ID checks, that's a new decision.
- Verification record: who verified, when, note (internal) → columns `verified_by`, `verified_at`, `verification_note` (migration).
- UI: profile shows "Verified by KaajBondhu admins — checked basics, not a guarantee of work quality" style honest microcopy (owner-approved wording; no legal promises).
- Re-verification triggers: profile edit to category/locality after verification → status stays verified but `recheck_flag` set for admin queue (decision: full reset to pending vs flag — record in delivery).

### 6.2 Reports & moderation workflow
- Extend report reasons to fixed enum (fake profile / wrong trade / abusive behaviour / demo confusion / other) + optional note; existing endpoint gains fields backward-compatibly.
- Moderation actions with audit: warn (internal note), reject-profile (→ verification_status=rejected), suspend visibility (is_suspended column or reuse rejected), dismiss. Each writes `admin_logs`.
- Reporter feedback: "Report received" state for the reporter; never expose reporter identity to the worker.
- SLA field: `first_actioned_at` for pilot metrics (real timestamps only).

### 6.3 Admin permissions & audit
- Role granularity decision: single admin role (current) vs `admin` + `moderator` — **default: keep single role**, document; two-tier only if owner asks.
- Audit coverage: every mutating admin action logs actor, action, target, before/after snapshot (JSON), IP-ish session id — extend existing `admin_logs` schema if columns insufficient (migration).
- Admin session hardening: idle timeout shorter than member sessions (config), re-auth for settings changes containing sensitive config (write-only fields).

### 6.4 Abuse & demo safeguards
- Rate limits: login throttle (exists — consider moving session-based counters to DB/IP-based with privacy note), report submissions per user per day, contact/request creation limits (ties to Phase 5), AI limits (Phase 7).
- Demo safeguards: `is_demo` rows excluded from any "real" aggregate (counts shown to users), never moderated as real reports, admin list visually separated (badge already exists — add filter default "hide demo" toggle).
- Enumeration/privacy: admin exports (if any) logged; no bulk phone listing endpoint.

## Technical design (planned)

- Migrations: `workers.verified_by/verified_at/verification_note/recheck_flag`, `reports.reason_enum/first_actioned_at/reporter_user_id`, optional `workers.is_suspended` — up/down + SQLite parity (Phase 3 conventions).
- Endpoints: extend `admin/workers.php`, `admin/reports.php` POST handlers (CSRF + role + enum validation); `api/report-worker.php` gains reason enum.
- No vendor integrations (rejected: KYC APIs) in first scope.

## Verification & testing

- Permission matrix: every admin mutation as user/worker/guest → 403; as admin → success + audit row written (assert row exists).
- Report lifecycle: submit → appears for admin with correct enum → action → worker state changes → reporter sees receipt; reporter identity absent from worker-visible output (grep).
- Verification: verify/reject/recheck flows; demo rows excluded from moderation by default; audit before/after captured.
- Abuse: limit-triggered responses return honest 429/flash, not silent drop.
- Regression: full harness + functional suite (admin approve/report cases stay).

## Acceptance criteria

1. "Verified" copy matches the documented checklist; verification history recorded (who/when).
2. Every admin action is authorized server-side **and** audited; permission sweep 100% green.
3. Report flow round-trip works with enum reasons and reporter privacy.
4. Demo separation enforced in lists/aggregates; abuse limits enforced honestly.
5. All checks green; delivery record appended here.

## Out of scope

KYC/document vendor, public reviews/ratings, police/legal integrations, automated content classification (AI moderation — would need Phase 7 scope + owner approval), insurance/guarantees.

## Evidence & completion

> **✅ Delivery record — 2026-12-16**
>
> **6.1 Evidence-based verification:** the published checklist for admin **Verify** is: reachable mobile, plausible trade (category), consistent locality, no duplicate account, demo flag off — **no document upload / KYC vendor** (rejected for first scope; would be a new owner decision). Migration **`database/migrations/004_trust_safety.sql`** adds `workers.verified_by / verified_at / verification_note / recheck_flag / is_suspended`, `reports.reason_enum / first_actioned_at` (`reporter_id` already existed — no duplicate column), and `admin_logs.before_json / after_json / session_ref`. Verify now records **who + when + optional internal note** and clears the recheck flag; every verify/reject/pending/suspend/visibility action writes an audit row with before/after JSON. Public profile shows honest microcopy under the badge: *"Verified by KaajBondhu admins — we checked the basics (reachable mobile, plausible trade, consistent locality), not a guarantee of work quality."* **Re-verification decision: FLAG, not full reset** — a category/locality edit by a verified worker (from `worker/profile.php` **or** `worker/my-services.php` — services-screen primary-trade change added after review Minor #3) keeps `verified` and sets `recheck_flag=1` for the admin queue (`admin/workers.php?recheck=1`, "Recheck" badge, Re-verify button re-runs Verify and clears the flag). Rationale: demoting to pending would hide an honest worker over a routine edit; the queue keeps a human in the loop.
>
> **6.2 Reports & moderation:** fixed reason enum `fake_profile / wrong_trade / abusive_behaviour / demo_confusion / other` + optional note, in **both** report paths (`worker-details.php` page form and `api/report-worker.php` — legacy free-text reasons are stored as `reason_enum='other'` with the text kept, so old clients keep working). **Decision: reports are login-gated** (guests get a sign-in gate) — an honest receipt and accountable limits need a known reporter; reporter identity is never worker-visible (grepped across worker pages + public profile). Receipt: *"Report received — reference #N…"* shown to the reporter. **Daily limit `KB_REPORT_DAILY_LIMIT = 5`** per reporter, DB-counted. Moderation actions on `admin/reports.php`: **warn** (internal note → audit only + status reviewed), **reject profile** (→ `verification_status='rejected'`, public 404), **hide visibility** (→ `workers.is_suspended=1`, public 404 + excluded from search; reversible via Show profile), **dismiss** — each with audit snapshot; legacy status+suspend flow kept backward-compatible (functional case stays green). `first_actioned_at` set on the first action (SLA pilot metric, real timestamp). **Demo targets are never moderated as real reports**: warn/reject/hide refuse with an honest flash; only Dismiss/status changes apply.
>
> **6.3 Admin permissions & audit:** **Decision: keep the single `admin` role** (two-tier admin/moderator only if the owner asks). `kb_admin_log()` extended with optional before/after JSON + `session_ref` (**session id only — no IP addresses are collected**, privacy note) and the Admin Logs page renders both. **Admin idle timeout = 15 min** (`KB_ADMIN_IDLE_TIMEOUT`), shorter than the member 30 min (`KB_SESSION_IDLE_TIMEOUT`), enforced in `kb_start_session()` (idle → session destroyed → honest redirect). **Settings re-auth:** `admin/settings.php` saves require the admin's current password in a write-only field (verified with `password_verify`, never stored/logged); wrong password → *"Settings were NOT saved"* + no mutation; saves audit old→new values.
>
> **6.4 Abuse & demo safeguards:** report daily limit above (honest **429** with an explanation, never a silent drop); hourly report + Phase-5 contact/request limits retained; **login throttle kept session-based** — decision: no IP storage (privacy over bypass-resistance for the pilot; DB/IP counters = future hardening if the owner asks). **No export endpoints exist and none were added; no bulk phone-listing endpoint exists** (admin user list is page-rendered for admins only, no download/API). Admin workers list now **hides demo rows by default** with an explicit `?demo=1` "Show demo" toggle (badged); admin aggregates already excluded demo (`verified` count etc.); **no user-facing marketing aggregates exist** (verified by grep — search results are labelled listings, not counts), so nothing user-visible needed changing.
>
> **Verification — test log (all green):**
>
> | Suite | Result | Coverage |
> |---|---|---|
> | **`trust.mjs` (new)** | **53/53 PASS, FAILS 0** | migration 004 up/down/re-up + column parity vs fresh `schema.sql` build; fixture registration via real APIs; report lifecycle (page form receipt with reference, API legacy→`other`, empty reason 422, no-CSRF 419, guest API 401 + page sign-in gate, invalid enum no-row, **daily limit honest 429 at exactly 5 rows**); admin enum rendering + reporter-privacy note; reporter identity absent from worker-visible pages; verify who/when/note + audit before/after/session; honest public microcopy; locality edit → recheck flag (status stays verified) → queue listing → Re-verify clears; warn/reject/hide/dismiss with `first_actioned_at` + audit snapshots; rejected & hidden profiles 404 + search exclusion + restore; demo-target moderation refusal; permission sweep (guest/user/worker admin mutations →403/login, zero audit rows, targets untouched); settings wrong-password refusal + correct save + audit; demo list default-hide/toggle; config defines + admin-shorter-than-member idle |
> | `roles.mjs` | **101/101 PASS** | full role matrix incl. phase-5/6 pages |
> | `functional.mjs` | **63/63 PASS, 0 unexpected console** | core + phase-5 lifecycle intact (admin report transition still green) |
> | `discovery.mjs` | **56/56 PASS** | phase-4 + migration 003 regression |
> | `supply.mjs` | **39/39 PASS** | phase-3 regression |
> | `shoot.mjs` | **68/68 entries CLEAN** | 0 bad statuses, 0 overflow, **0 axe violations**, 0 console errors (one run hit a transient php-wasm restart — `ERR_CONNECTION_REFUSED` on one route, confirmed non-reproducible on re-run) |
> | `ctacheck.mjs` / `php -l` | clean | 3/3 widths; all phase-6 PHP files |
>
> **Bug found & fixed en route (real):** the report **daily limit never fired on the SQLite seam** — the app sets `date_default_timezone_set('Asia/Kolkata')` while SQLite's `CURRENT_TIMESTAMP` stores UTC, so a PHP-computed day boundary (`>= '2026-12-17 …'`) never matched stored rows (`2026-12-16 …`). Fixed with a **dialect-aware boundary**: `CURDATE()` on MySQL (session clock) vs `datetime('now','start of day','localtime')` on SQLite (stored clock) — in both report paths; verified by the suite's exactly-5-rows/429 assertions. Harness fixes: India-mobile `rand()` (`6-9` prefix), Chromium `redirect:'manual'` yields opaque status 0 (read final URL/text instead), sqlite returns `1/0` not `True/False`.
>
> **Files:** new `database/migrations/004_trust_safety.sql`, `tools/preview/trust.mjs`; modified `database/schema.sql` + `database/demo-data.sql` (demo report seed), `config/app.php` (3 defines), `config/auth.php` (idle enforcement), `config/security.php` (`kb_admin_log` extension), `admin/workers.php` (verify note/who-when, recheck queue, visibility toggle, demo default-hide, demo-guarded buttons, snapshots), `admin/reports.php` (moderation actions + enum display + SLA + demo guard), `admin/settings.php` (re-auth + snapshot audit), `admin/admin-logs.php` (snapshot/session rendering), `api/report-worker.php` (enum/note/limit/receipt), `worker-details.php` (report enum + gate + receipt, suspended 404, verified microcopy), `worker/profile.php` (recheck trigger), `includes/functions.php` (search excludes suspended), `assets/css/admin.css` (compact inline controls).
>
> **Out of scope respected:** KYC/document vendor, public reviews/ratings, police/legal integrations, AI moderation (Phase 7 scope + owner approval), insurance/guarantees. **Committed** in PR #3 (`7177d7f`).
