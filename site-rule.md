# KaajBondhu — project rules

> Operating rules for improving this existing repository. This is not a new-site bootstrap. AppFlow webplaybook v1.7 at `f3c2d1c3addbf07fc0632b7384a63f078a59e602` is a planning reference only. These project-specific rules and owner decisions govern this repository; no external playbook is required to understand the work.

## 1. Identity and current state

- Project: KaajBondhu — local worker discovery/contact platform.
- Repository already contains a PHP/MySQL application; preserve it unless a measured need and owner approval justify a migration.
- Current session branch: `arena/42d1b0bf-kaajbondhu` (branched from `01af8233f9f39f672e96359b488e6dbbacacbda6` on `main`, PR #1 merge); work only on the current assigned branch.
- Languages chosen: English, Bengali, Hindi.
- Monetization: none. Analytics: none.
- Geographic intent needs confirmation; working assumption is urban and rural users in India, with a bounded pilot and no unsupported coverage claims.
- Stack baseline from repository README: PHP 8.1+, MySQL 8.0+/MariaDB 10.6+, Apache/LiteSpeed; exact production host/state is unverified.
- Existing repository licence and Git author identity are not verified in the project docs. Do not invent either.
- No time waiver is recorded. A focused delivery plan must be agreed before implementation; any waiver of a project rule must be owner-approved and recorded in `docs/DECISIONS.md`.

## 2. Approval and safety gates

- Discuss and document before feature edits. Read `docs/DECISIONS.md` and the current phase brief before starting an implementation phase.
- Owner direction (2026-12-16): execute Phase 1 (responsive UI foundation and core discovery screens) using an **available-tools-first** workflow — use all available tools, accept and explicitly record unavailable tools/runtimes rather than blocking indefinitely. Later phases (1.5+) still require approval. No schema, authentication, AI, GPS/location collection, hosting, deploy, domain purchase, analytics, or legal/privacy change is authorized by Phase 1.
- Ask explicit owner permission before production deploy, DNS/domain changes, paid services, tracker/analytics installation, changing recorded owner decisions, licensing claims, or decisions that materially change user-data collection/retention.
- Never create/switch branches, push `main`, force-push, or reset hard. Follow the assigned session branch. Do not commit or push unless the owner asks.
- Before any commit, verify Git author and committer identity with `git var`; never guess an identity or use an agent personal address.

## 3. Evidence, privacy and security

- Evidence before proposals: inspect current code and tests before changing behavior. Cite file/line or dated external sources in phase records.
- Location permission is optional, user-initiated, and never required to use search. Denial, timeout, unsupported browser, inaccurate location and missing worker coordinates all retain usable manual locality/PIN search.
- Do not expose a worker’s exact coordinates or home address in public HTML/API. Do not persist a customer’s precise location by default; do not put it in URL, search history, analytics, logs or referrers.
- No background location tracking, surprise permission prompts, false “live” status, fabricated trust badges, fake reviews or unsupported guarantees.
- Minimize collected data; any privacy-policy wording must match actual code. Legal interpretation is not inferred from this plan.
- Preserve CSRF, validation, access control, prepared statements, upload protections, secret management and demo/live separation; verify actual behavior rather than assume it.
- No real personal data or credentials in tests/docs/fixtures. Demo/test workers must be obviously fictional and non-contactable.

## 4. Work cycle

1. Verify `git status`, branch, recent history, and current repository facts.
2. Work one approved roadmap phase at a time; no unrelated feature creep.
3. Scan for lawful reuse before adding any dependency. Record candidate, version, licence, activity date, verdict and reason in `docs/RESEARCH.md`/phase record and shipped licence in `docs/DECISIONS.md`.
4. Each phase requires tests/checks for its risk using all available tools. When a runtime, database, browser, or preview host is unavailable in the current environment, accept the limitation, run the strongest available surrogate checks, and explicitly label what remains unverified (do not block indefinitely and never fabricate a pass). Record any owner-openable preview URL once one exists. Preview is not production authorization.
5. Update the phase record, roadmap status, decisions and `site-prompt.md` with the same phase delivery.
6. Stop before any approval gate; report what was actually checked, what was unavailable/unverified, and not what is assumed.

## 5. Quality baseline

- HTTPS for any deployed environment; responsive and keyboard-operable at phone widths.
- Server-side validation and safe parameterized queries for user-controlled search inputs.
- Location inputs bounded/range checked; invalid coordinates/radii fail safely; distance logic verified using known fixtures.
- No public coordinate leakage; test API responses, rendered HTML, logs and search-history persistence.
- Accessibility checks include labels, visible focus, keyboard flow, non-color-only status, permission error states, and automated scan plus manual review.
- Test multilingual strings and layout in English, Bengali and Hindi; human review required before public release.
- Production release requires a separately approved launch gate and the project’s own updated security/privacy checklist.

## 6. Scope and definitions

- First proposed capability: consent-based nearby worker search layered onto current manual search.
- Maps, live tracking, route ETAs, paid services, payments, analytics, monetization and broad redesign are not in first scope.
- “Verified” means only the exact documented checks the platform has actually performed; it is not a quality/safety guarantee.
- “Available” means the worker’s explicit dated/time status, not real-time presence.
- A preview URL is a non-production environment that the owner can open. Production deployment is always separate.

## 7. Definition of done

Approved phase scope complete · relevant automated checks available in the workspace green · privacy/security checks pass · unavailable runtimes/checks explicitly listed as unverified (available-tools-first workflow) · phase record and decisions updated · roadmap status accurate · preview URL recorded when available (or explicitly noted as pending/unverified) · continuation prompt current · report states verified facts · stop at any next approval gate.
