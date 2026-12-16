# System design — KaajBondhu

**Status:** Target architecture proposal; not implemented or owner-approved.

**Product maturity:** The owner identifies the current repository as a template/prototype (~1% of the intended product). Current code is a starting point for audit, not a completeness or production-readiness claim.

## 1. Technology decision: PHP and HTML are complementary

**Recommendation for the next increments: keep PHP + MySQL and use HTML/CSS/JavaScript in the browser. Do not replace PHP with HTML-only.**

- **HTML** defines page structure and forms. It cannot, by itself, safely implement accounts, sessions, role checks, private requests, database-backed search, moderation, or server-side AI calls.
- **CSS** controls responsive visual presentation and accessibility states.
- **JavaScript** provides optional browser interactions such as asking for location permission after a user action and updating search results. Core flows should still degrade to server-rendered/manual search.
- **PHP** runs on the server: renders pages, validates requests, authorizes roles, queries MySQL, protects secrets, and calls the AI provider from the backend.
- **MySQL/MariaDB** persists accounts, worker profiles, services, requests, availability, moderation and (only if approved) AI conversations.

A static HTML site is suitable for a brochure or public documentation, not as the replacement for this existing marketplace. PHP is appropriate for a focused student/research product if it is structured, tested and secured. The current custom PHP architecture should be audited first. Consider a framework such as Laravel only if the audit shows repeated security/maintainability problems that justify a migration; framework migration is a separate decision, not a prerequisite for location search.

## 2. Proposed architecture: modular monolith

```text
Resident / Worker / Admin browser
  ├─ HTML + CSS (server-rendered PHP templates)
  └─ small vanilla JS enhancements (location permission, accessible progressive search)
          │ HTTPS; same-origin requests; session + CSRF where required
          ▼
Apache/LiteSpeed + PHP application
  ├─ Page controllers / API endpoints
  ├─ Authentication + authorization
  ├─ Domain services: accounts, worker directory, search, requests, moderation, AI
  ├─ Validation, rate limits, audit events, privacy rules
  ├─ PDO/repository layer ───────────────► MySQL/MariaDB
  └─ AI adapter (server-side only) ──────► chosen model provider (optional)
```

No browser-to-database access. The AI provider key stays server-side. The browser should use same-origin relative endpoints, never a hard-coded localhost URL. Keep the first implementation as one deployable PHP application; do not split into microservices without measured need.

## 3. Major product modules

1. **Identity and access** — registration, sign-in, session lifecycle, recovery, role checks, account status, consent/privacy choices.
2. **Worker onboarding** — worker profile, multiple services/skills, service areas, optional location coordinates with provenance and privacy controls, verification status.
3. **Service catalogue** — categories and sub-services with localized names, descriptions and active status.
4. **Discovery and matching** — query by service/skill, manual locality/PIN, optional current location/radius, date/time availability, wage/experience; transparent result ordering and empty states.
5. **Availability** — worker-managed dates/time ranges and last-confirmed timestamp; never imply live tracking.
6. **Work request lifecycle** — customer describes task; worker responds; status transitions are explicit; contact data is minimized; cancellation and completion are recorded.
7. **Trust and safety** — verification evidence/status, user reports, admin moderation, audit trail, emergency/safety guidance for AI.
8. **AI assistant** — optional safety-first issue triage, structured response validation and handoff to actual categories/workers; no autonomous matching/booking.
9. **Admin operations** — user/worker/category/report management, role-protected settings, audit view and demo-data controls.
10. **Localization and accessibility** — English/Bengali/Hindi, keyboard and screen-reader usability, responsive and low-bandwidth behavior.
11. **Operations** — error handling/logging without sensitive payloads, database backups, migrations, rate limits, secret management and deploy/rollback discipline.

## 4. Request flow and trust boundary

1. Browser sends validated form fields to same-origin PHP.
2. PHP checks method, CSRF/session as appropriate, type/range/length and role permissions.
3. Domain layer performs prepared queries in a transaction where multiple related records change.
4. Only a minimal response DTO is returned; never serialize internal records wholesale.
5. Audit logs record privileged actions and minimal metadata, not user GPS/message/image contents by default.
6. Errors return safe user-facing messages; detailed diagnostics go to protected server logs with secrets and personal data redacted.

## 5. Cross-cutting non-functional goals

- **Privacy:** collect the least data needed; GPS is opt-in and transient by default; worker exact coordinates are private; define retention before adding data fields.
- **Security:** HTTPS, secure session cookies, CSRF, output encoding, prepared SQL, upload type/size checks, password hashing, rate limits, least privilege, protected configuration and backups.
- **Reliability:** transactions for request/status transitions; DB migrations are backward-compatible and tested on a copy; user-facing fallbacks on database/model outage.
- **Accessibility:** semantic HTML, labeled controls, visible focus, keyboard paths, screen-reader announcements for result changes, high-contrast statuses, reduced motion.
- **Performance:** paginate results; indexes follow measured query plans; bound search radius and result set; no map tile requests in the first proximity phase.
- **Localization:** UTF-8/utf8mb4 throughout; locale-aware UI and validated translation, not auto-translation at runtime.
- **Observability without tracking:** operational error logs can be retained with minimized/redacted data; this is distinct from product analytics. No trackers under the owner’s current decision.

## 6. Architecture decisions to make only after audit

- Whether to retain custom PHP structure or migrate to a framework.
- Whether user accounts can hold both customer and worker roles.
- Whether to keep search history and how users can clear/delete it.
- Whether worker coordinates are useful/consented and what location they represent.
- Whether messaging remains a contact-request system or becomes in-app messaging.
- Hosting that supports PHP, database, safe test data and branch previews.

These are open decisions in `docs/DECISIONS.md`; this proposal does not authorize implementation.
