# Phase 9 — Pilot evaluation and launch readiness

- **Status:** 📋 Planned; production launch **not authorized**. Detailed brief (updated 2026-12-16).
- **Predecessors:** Phases 2–8 (product + localisation complete).
- **This is the final phase; it ends at an owner go/no-go — not at a deploy.**
- **Owner brief reference:** pilot evaluation + launch checklist; every launch decision stays with the owner.

## Goal

Prove the product with **real, consented users in the pilot region**, fix only what measurement shows is broken, complete an adapted launch/security/privacy checklist, and hand the owner a clear go/no-go packet — with honest limitations, no inflated metrics, and no production change without explicit authorization.

## Inherited constraints (binding)

- `site-rule.md` + `docs/DECISIONS.md`: production release is always a separate owner gate; no analytics/tracking (evaluation uses consent-based manual observation + server-side aggregate counters that are already part of product tables — no third-party analytics); no GPS persistence; demo labelling stays until demo content is formally removed by owner decision.
- Available-tools-first: the sandbox cannot run production MySQL/hosting — staging/production checks are executed wherever the owner provides access, and unverified items are listed as such.

## Current state (verified 2026-12-16)

- Full UI + functional baselines green in preview (58-check harness, 25 functional flows, 360–1440 sweep).
- Zero-cost hosting options compared in `docs/DEPLOYMENT_ZERO_COST.md`; root `LICENSE` added 2026-12-16 (owner selected MIT); MySQL production path untested in sandbox (documented limitation).

## Detailed requirements

### 9.1 Consent-based usability & matching evaluation
- **Participants:** 5–10 locals from pilot area (Debra/Paschim Medinipur context) covering: resident non-worker, skilled worker (incl. one pending + one verified), one repeat user. Written/oral consent recorded (script template in delivery record; no personal data beyond what product already stores).
- **Tasks (scripted):** find a plumber by PIN; filter by available date; open profile; send contact request; worker accepts; resident checks history; ask AI a leaking-tap question; worker updates availability; new user registers. Success = task completed without facilitator intervention; note time, stalls, misclicks, confusion.
- **Matching quality:** for each test search, does the result set contain at least one plausible worker? Record false positives (wrong trade), false negatives (right worker missing from filters), availability staleness hits.
- **Kill test (predefined):** if ≥1/3 participants cannot complete "find + contact a worker" unaided, or any safety-critical AI answer misleads on the hazard fixture set → **block launch**, fix, re-run.
- No fake incentives/claims; participants told plainly it's a pilot.

### 9.2 Fix measured blockers
- Triage: blocker (launch-stop) → high → cosmetic. Only blocker/high get fixed in this phase; cosmetics go to backlog list in delivery record.
- After fixes: re-run full QA suites + re-test the failed task with the same participant flow (or equivalent scripted run).

### 9.3 Launch / security / privacy checklist (adapted)
Complete table in delivery record — each row: ✓ / ✗ / N-A + evidence link:

**Security**
- [ ] All role routes server-authorized (permission matrix re-run,100%)
- [ ] CSRF on every mutation; login throttle live; no secrets in repo (`git grep` for keys) — config files local/env only
- [ ] HTTPS enforced by host; secure/session-cookie flags (`httponly`, `samesite`, `secure` when https)
- [ ] SQL injection pass (parameterised queries audit), XSS pass (escaping audit + axe), file-upload restrictions (photo MIME/size)
- [ ] Admin panel reachable only by admin accounts; admin audit log writing
- [ ] Dependency-free front end confirmed (zero CDN/npm at runtime)

**Privacy**
- [ ] Privacy policy wording matches actual data flows (tables: users, workers, availability, contact/job requests, reports, search history, AI conversations, admin logs) — no invented promises
- [ ] No customer GPS persistence; no worker exact coordinates exposed (grep evidence)
- [ ] Demo content decision executed (keep labelled / remove) per owner
- [ ] Retention/deletion procedure documented (manual OK for pilot)
- [ ] AI data path: key server-side, no secrets/PII beyond message text in provider payload, retention per Phase 7 record

**Operations**
- [ ] MySQL staging run of migrations + full QA harness green (outside sandbox — owner-provided access)
- [ ] Backups: DB dump procedure tested + restore drill recorded
- [ ] Uptime/monitoring: at minimum host status + `error_log` review routine (no paid monitoring required)
- [ ] Rollback plan: previous release artifact + migration down-scripts
- [ ] Root `LICENSE` decision recorded; README setup accurate
- [ ] Zero-cost hosting config matches `DEPLOYMENT_ZERO_COST.md` (or owner-chosen host documented)

**Product quality**
- [ ] Full `shoot.mjs` + `functional.mjs` + widths/ctacheck green on staging
- [ ] EN/BN/HI spot check on scoped journeys (Phase 8 sign-off still valid)
- [ ] No broken links/assets (crawler pass), no horizontal scroll (360–1440)
- [ ] AI: fixture suite green; honest no-key/limits states visible

### 9.4 Owner release authorization
- Deliver a **go/no-go packet**: what was tested, metrics (real counts: tasks succeeded, searches returning ≥1 plausible worker, AI fixture results, known issues), residual risks, cost estimate (hosting + Gemini free-tier/billing), and an explicit "Recommend: GO / NO-GO" line.
- **Stop before production until the owner replies with explicit authorization.** If GO: deployment executed per host docs **only then**, with rollback plan ready.

## Technical design

- No new product features. Possible small tooling: staging QA runner script (reuse `tools/preview/` kit), backup script (mysqldump wrapper) — added under owner-approved paths.

## Verification & testing

- All suites from prior phases re-run on staging; checklist rows carry evidence (paths/screenshots/logs); consent forms stored per owner instruction (not in public repo if they contain personal data — store outside Git).

## Acceptance criteria

1. Pilot executed with consent; results + kill-test outcome honestly recorded.
2. Blockers fixed and re-verified; backlog listed, not silently dropped.
3. Launch checklist complete or explicitly marked blocked with reasons.
4. Go/no-go packet delivered to owner; **no production deploy without explicit owner authorization.**

## Out of scope

Paid acquisition, press/launch marketing, scaling beyond pilot load, new features during pilot freeze (except blocker fixes).

## Evidence & completion

Pending execution — append delivery record here when the phase runs.
