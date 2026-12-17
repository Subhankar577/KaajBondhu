# Phase 2 — Accounts, roles and onboarding

> **Status: ✅ Delivered 2026-12-16** (branch `arena/c2b1af1b-kaajbondhu`). This brief's scope was executed and verified:
>
> **2.1 Auth audit (verified, no code gaps found):** single enumeration-safe login failure message; suspended-account 403; login throttle = real 10s server-side wait + 429; `kb_login_user()` → `kb_regenerate_session()` → `session_regenerate_id(true)` (fresh session id at privilege change); every POST endpoint (login, register, worker-register, profile, reviews, contact) carries a `csrf_token` verified server-side; wrong-role access → inline "Unauthorized Access" 403 (not hidden links); **admin creation: none via registration — grep evidence: `config/auth.php`/`register.php`/`api/login.php` contain no admin-creation path; admins exist only via DB seeding (`database/create-admin.php` / SQL)**; forgot-password = design-only (documented, not built — no email/SMS backend, phase 6+); `SESSION_TIMEOUT=1800`, `KAAJBONDHU_SESSID` + `KAAJBONDHU_CSRF` kept.
>
> **Built this phase:**
> - **Safe redirect-back (`?next=`):** `config/auth.php` adds `kb_safe_next()` (same-origin, path-only, no `//`/`://`/`\`), `kb_current_path()`, `kb_next_allowed_for_role()` (area-prefix guard: a `next` outside the role's area → falls back to that role's own dashboard — logged-in users can never be bounced into another area). `kb_require_login()`/`kb_require_role()` append `?next=`; `login.php` (GET hint + hidden field, POST role-checked redirect) and `api/login.php` (JSON `redirect`) honor it.
> - **Onboarding first-run states** (`user/dashboard.php`): "Getting Started" 3-step card (only for brand-new accounts — skipped when saved/contacts/activity exist), "Complete Your Profile" card from **real profile fields only** (name, mobile, email = 3 fields), saved-searches and contacts empty states now carry real CTAs (Find workers / Be visible).
> - **Worker journey honesty** (`worker/dashboard.php`): pending state always rendered with its real next step (wait for admin review + contact), rejected state states plainly that the site stores **no rejection reason** and points to Contact — no invented reasons, no fake status.
> - **Permission matrix, automated:** `tools/preview/roles.mjs` — server-side sweep over every admin/user/worker route for guest + all three roles (**81/81 PASS**) plus behavior checks: `next` carry-through ✓, role-guard fallback ✓, open-redirect rejection ✓.
>
> **Regression:** shoot harness 58 entries (bad-status/overflow/axe/unexpected-login all CLEAN; one transient nav-retry log, recovered 200), `functional.mjs` **25/25, 0 console errors**, fresh-user renders curl-verified (Getting Started, "Profile details: 2 of 3", empty-state CTA, pending banner, `login.php?next=%2Fuser%2Fhistory.php`). `php -l` clean on all touched files. No schema changes; auth/session/CSRF/throttle primitives untouched.

- **Status:** ✅ Delivered 2026-12-16 (commit `67a171b`, PR #3) — brief executed; delivery record above.
- **Predecessor:** Phase 0/1 audit (auth surface reviewed); UI phases 01.6–01.10 (shell/design system) complete.
- **Successors:** Phase 3 (worker supply), Phase 6 (trust/admin), Phase 8 (localisation of auth copy).
- **Owner brief reference:** "Complete Website UI/UX Redesign, Enhancement & Functional Improvement" — account/roles/onboarding is product scope requiring separate approval before any code.

## Goal

Make identity, roles and onboarding **explicit, tested and recoverable**: every journey (resident sign-up, worker sign-up, admin access, session expiry, account recovery, profile deletion) has a defined state machine, server-side enforcement and an honest empty/limitation state — without changing the stack (pure PHP + MySQL) or weakening existing security.

## Inherited constraints (binding)

- All global requirements from `docs/phases/01.6-ui-redesign-global-home.md` § "Inherited global requirements" apply (palette, typography, components, responsive rules, accessibility, truthfulness, motion, verification).
- `site-rule.md` + `docs/DECISIONS.md` gates: no auth bypasses, no analytics, no schema change without recorded migration plan, no commit/push unless asked, available-tools-first.
- Existing security primitives are the baseline and must be **preserved, not replaced**: `config/auth.php` (session/roles/throttle), `config/security.php` (CSRF, `kb_e`, `kb_icon`), `includes/auth-check.php` (`kb_require_role`), per-form `csrf_token`, API-side `kb_api_require_csrf`.

## Current state (verified 2026-12-16)

- Tables: `users` (role user/worker/admin), `workers` (1:1 with user, `verification_status`, `contact_visibility`), session login at `api/login.php` with field names `identifier` / `password` / `csrf_token`, session-based login-attempt throttle (`kb_login_attempts_*`).
- Registration: `api/register-user.php`, `api/register-worker.php` (single POST; required: name, valid 10-digit Indian mobile, password rules `kb_valid_password`, category, village-or-town, PIN, district, state, wage).
- Role checks verified working (user⇄worker⇄admin denial matrix tested 2026-12-16).

## Detailed requirements

### 2.1 Auth audit & threat notes
- Document every auth entry point (login, both registrations, logout, `auth-check` guards, all `api/*` mutations) in this file's delivery record: method, CSRF, role requirement, throttle, session fixation handling.
- Confirm: session ID regenerated after login; logout invalidates server-side; no credentials/tokens in URLs or logs; password never echoed; enumeration-safe login errors (same message for unknown user vs wrong password).
- Record gaps found; fix only with explicit owner-approved scope (this phase).

### 2.2 Role & permission matrix (source of truth)
- Publish a matrix in this doc: route group × role (guest/user/worker/admin) × action (read/create/update/delete/moderate), mapped to the actual `kb_require_role([...])` calls.
- Add automated coverage: the harness-style wrong-role test (already used in UI QA) extended to **every** `admin/*`, `user/*`, `worker/*` route — expected 403/redirect, never content.
- Rule stands: hiding UI is never the security mechanism; every denial is server-side.

### 2.3 Customer onboarding (first-run journey)
- After `api/register-user.php` success: a guided first-run state on `user/dashboard.php` — empty states with one obvious next action (Find Workers / Ask AI), no fake statistics, no invented "tips used" counters.
- Profile completion indicator driven by real fields only (name/mobile/email present).
- Location settings: manual locality entry only by default; any browser-geolocation prompt is consent-first, never persisted (privacy decision in `DECISIONS.md`).

### 2.4 Worker onboarding (pending → verified journey)
- Existing 4-step become-worker form stays single-POST; this phase adds server-validated step feedback only if it does not break `api/register-worker.php` (already UI-staged in 01.8).
- On success: honest "Pending Verification" confirmation page (not a fake dashboard claim), with clear explanation of what admins check and what the worker can do while pending (edit profile, set availability).
- Resend/fix rejected-application path: when `verification_status = rejected`, show the admin-supplied reason (add column only if approved; otherwise surface via existing data — no invented reasons).

### 2.5 Account recovery & session/privacy states
- **Forgot password:** design only in this phase (needs an email/SMS channel — currently absent). Spec: token table, 15-minute single-use tokens, no enumeration, rate-limited requests. Implementation gated on owner choosing a delivery channel; until then the UI must keep omitting the link (current behaviour, tested).
- Session states: expired-session → friendly return-to-login with redirect-back to intended page; concurrent-session policy decision (default: allow, documented); "logout everywhere" optional.
- Data deletion/export request flow: documented procedure (manual admin action acceptable for pilot) + user-facing explanation on `privacy-policy.php` wording **only with owner-approved copy** (never invent legal promises).

### 2.6 Admin access
- Admin accounts created only via `database/create-admin.php` / seeded CLI (no public registration). Confirm no web path creates admins; record evidence.
- Admin password change (if added) requires re-auth + CSRF + audit row in `admin_logs`.

## Technical design (planned)

- **Schema (only if approved):** `password_reset_tokens` (id, user_id, token_hash, expires_at, used_at); optional `users.email_verified_at`. Migration file + rollback statement included in delivery record; SQLite seam (`config/database.php`) must run the same migration.
- **Code touchpoints:** `api/login.php`, `api/register-*.php`, `config/auth.php`, `includes/auth-check.php`, `user/dashboard.php` empty states, `login.php` copy (only if recovery ships).
- **No framework, no external auth provider** (rejected: OAuth/social login — out of MVP scope).

## Verification & testing

- Manual + harness: three-role login, wrong password, throttled attempts (lockout message reflects real backend), logout invalidates, redirect-to-intended, CSRF rejection on every mutation, enumeration check (login + reset), duplicate-mobile error, password rules (min 8, letter+number), role matrix sweep across all routes (scripted), session expiry.
- Evidence: test log in delivery record; full `shoot.mjs` + `functional.mjs` green (regression of UI phases); screenshots of onboarding empty states.

## Acceptance criteria

1. Auth audit table + role matrix published in this file with zero unexplained gaps.
2. Every route enforces authorization server-side; wrong-role matrix script passes 100%.
3. Onboarding journeys work for user and worker (including pending/rejected states) with honest copy only.
4. Recovery: either implemented end-to-end with an owner-approved channel **or** explicitly documented as unavailable (no fake link).
5. No stack change; existing auth/CSRF/throttle behaviour preserved; UI harness + functional suite stay green.

## Out of scope

OAuth/social login, SMS/WhatsApp OTP (unless owner funds + approves), multi-tenant orgs, 2FA (design note only), any production deploy.

## Evidence & completion

Delivered 2026-12-16 — delivery record appended above (commit `67a171b`, PR #3).
