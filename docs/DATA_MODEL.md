# Data and database design — proposed target model

**Status:** conceptual model only; do not run migrations from this document. Phase 0 must inspect the real schema, code paths, current test data and data-retention behavior first. Use additive, reversible migrations and preserve backward compatibility until verified.

## 1. Principles

- MySQL/MariaDB with `utf8mb4`, foreign keys, explicit indexes and transactions.
- Use relational tables for core records; do not put core searchable business data into a single JSON blob.
- Separate public profile fields from private account/contact/verification fields.
- Use integer IDs and stable category slugs; store timestamps in UTC and render in `Asia/Kolkata`.
- Validate all inputs server-side; use prepared statements; enforce authorization on every query/action.
- Location is sensitive: worker coordinates are private service-base hints, not public address pins; customer GPS is transient by default and never stored in search history.
- Keep an audit trail for privileged/security-relevant state changes, but do not duplicate message contents or location coordinates into logs.
- Data retention, account deletion, export and backup expiry need an owner-approved privacy policy before launch.

## 2. Proposed entity map

```text
users ──< user_roles >── roles
  ├── 0..1 customer_profiles
  ├── 0..1 worker_profiles ──< worker_services >── service_categories
  │                         ├──< worker_service_areas
  │                         ├──< availability_slots
  │                         └──< verification_records
  ├──< service_requests ──< request_events
  │                      ├──< request_matches >── worker_profiles
  │                      ├──< contact_messages (only if approved)
  │                      └── 0..1 completed-work review
  ├──< saved_workers >── worker_profiles
  └──< reports ── moderation_actions

AI conversations/messages remain logically separate and optional; they must not be used as a substitute for job requests.
```

## 3. Tables and important fields

| Entity | Purpose / core fields | Privacy and integrity notes |
|---|---|---|
| `users` | `id`, display/legal name as needed, mobile/email, password hash, account status, created/updated timestamps | Unique normalized login identifiers; password hash only; no plaintext password; avoid retaining unnecessary PII |
| `roles` / `user_roles` | User-to-role membership (`customer`, `worker`, `moderator`, `admin`) | Consider role membership only if users may have both customer and worker roles; otherwise a validated single role may remain. Never trust client-supplied role. |
| `customer_profiles` | User reference, language preference, optional profile preferences | Keep separate from private authentication fields; avoid storing GPS as profile preference by default |
| `worker_profiles` | User reference, public display fields, summary, experience, verification state, contact visibility, active/demo status | Do not expose exact private coordinate; one profile per worker account unless product explicitly supports multiple branches |
| `service_categories` | Stable slug, parent category, active flag, localized names/descriptions | Avoid hardcoded UI-only categories; changes audited |
| `worker_services` | Worker, category/subcategory, skill description, experience for service | Many-to-many; replaces the one-worker-one-category limitation if confirmed by audit |
| `worker_service_areas` | Worker, country/state/district/block/town/village/PIN; optional private lat/lon or area centroid; radius/coverage definition; coordinate source, accuracy, consent and updated time | Public results use broad label/approximate distance only. Distinguish exact worker home from chosen service base/coverage. Coordinate provenance/consent required before use. |
| `availability_slots` | Worker, start/end datetime, status, optional rate override, updated time | Check overlapping slots and valid date; no inferred live presence; time zone explicit |
| `service_requests` | Customer, service, description, preferred time, broad service area, status, created/updated/closed time | Do not save customer precise GPS by default; sensitive attachments separate and short-lived; avoid PII in URL |
| `request_matches` | Request, worker, match reason/score version, offered/seen/accepted/declined state | Explainable matching; no hidden ranking manipulation; don't persist raw coordinates. May be unnecessary for first release. |
| `request_events` | Request, actor, old/new state, timestamp, safe metadata | Append-only where practical; valid transition rules; minimal metadata |
| `contact_messages` | Request, sender, body, created/edited state | Add only if in-app messaging is approved; encryption/retention/reporting policy required. Existing contact request may be sufficient initially. |
| `reviews` | Completed request, reviewer, worker, rating/text, moderation status | Only permit if completed work can be verified; one review per eligible party; abuse/moderation and appeal process. Defer until lifecycle exists. |
| `saved_workers` | User, worker, created time | Unique pair; ownership checked server-side |
| `verification_records` | Worker, verification type, status, reviewer, checked date, expiry/review date, restricted reference | Avoid storing raw identity docs unless essential and explicitly approved; never publicize documents; access log and deletion schedule required |
| `reports` / `moderation_actions` | Reporter, target, reason, status, assigned moderator, action, timestamp | Reporter identity private; admin-only access; user-facing status without exposing investigation details |
| `notifications_outbox` | User, notification type, template key, queued/sent/failed timestamps | Add only when notification channel selected; do not log sensitive message content; consent and delivery limits |
| `ai_conversations` / `ai_messages` | Optional user/session, locale, role, validated response, category and safety metadata, timestamps | Explicit retention and delete behavior; no customer GPS; image storage private with expiry; avoid logging provider payloads |
| `admin_audit_events` | Actor, action, target type/id, timestamp, minimal reason | Never log passwords, tokens, full message bodies, private documents or precise GPS |
| `app_settings` | Allowlisted key/value settings | Admin-only; secrets belong in environment/secret store, never DB or UI plaintext |

## 4. Relationship to current schema

The current `database/schema.sql` already has `users`, `categories`, `workers`, `availability`, `ai_conversations`, `ai_messages`, `saved_workers`, `reports`, `contact_requests`, `admin_logs`, `settings`, and `search_history`. `workers` includes one `category_id`, location strings, nullable latitude/longitude, verification status and contact visibility. This is useful prototype scaffolding, but it is not proof that the target product data model is complete.

Phase 0 must determine whether to extend or replace each model. Avoid destructive schema edits. Potential evolutions include a worker-to-many-services bridge, service-area records, a formal request lifecycle/events, locale fields, and explicit AI retention metadata. Do not add every proposed table at once; only create what an approved phase needs.

## 5. Location query design constraints

- Accept coordinates only after an explicit user action; require finite numeric values and legal latitude/longitude bounds.
- Radius must be selected from an allowlist (initial candidates in research are proposals, not final decisions); reject negative, excessive or malformed values.
- Filter server-side using a bounding prefilter plus a tested great-circle distance calculation if query volumes require it; start with correctness and inspect query plans before adding spatial indexes.
- Do not describe straight-line distance as walking/driving time or guaranteed worker travel distance.
- Worker without coordinate remains eligible through manual locality search; do not assume missing = unavailable.
- Return an approximate distance label, never lat/lon. Consider jitter/rounded display only after privacy review; do not confuse that with access control.
- Do not place customer coordinates in GET query strings. Prefer POST when coordinates are sent to the search endpoint, and ensure server/proxy logs do not retain the body unnecessarily.

## 6. Migration and test strategy

- Create a schema diagram and migration plan from the actual baseline before implementing.
- Add migrations with rollback/backup strategy; test on a copy and preserve existing demo/live separation.
- Fixtures: no real names, emails, phones, photos or precise personal locations; use fictional, non-contactable records.
- Test foreign-key behavior, uniqueness, role boundaries, valid/invalid request transitions, stale availability, multiple services, missing coordinates, edge-of-radius, timezone boundaries, deletion/retention, and restricted admin access.
- Verify response DTOs and rendered HTML explicitly do not contain worker exact coordinates, password hashes, verification evidence or unrelated personal fields.
