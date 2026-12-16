# Phase 6 — Trust, safety and administration

- **Status:** 📋 Planned; not started. Detailed brief (updated 2026-12-16).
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

Pending execution — append delivery record here when the phase runs.
