# Product journeys and information architecture — KaajBondhu

> This is an existing authenticated web application, so this file describes product areas and user journeys rather than a static marketing-site sitemap. Scope is proposed for discussion, not a claim that every journey is currently complete.

## One-sentence product description

KaajBondhu helps residents discover and contact local workers, and helps workers present their skills and availability, with urban and rural use in mind.

## Primary roles and jobs

### Resident/customer

1. Understand available service categories.
2. Search by service/skill and locality, or optionally use device location for a nearby radius.
3. Compare worker service, approximate area/distance, experience, expected wage and current availability.
4. Inspect a profile and contact the worker through the current privacy-controlled request flow.
5. Save a worker, review contact history, or report a concern where appropriate.

### Worker

1. Register as a worker and complete profile/service/location information.
2. Set or update availability for dates/times.
3. View incoming contact requests and respond/manage work through current worker tools.
4. Understand what profile details are public and what contact information stays private.

### Administrator

1. Review and moderate users/workers/categories/reports.
2. Manage platform settings and respond to operational issues.
3. Keep demo/test data clearly separated from genuine worker records.

## Current product areas to preserve and audit

- Public entry: `index.php`, `about.php`, `contact.php`, legal pages.
- Search/discovery: `find-worker.php`, `worker-details.php`, `api/search-workers.php`.
- Customer accounts: registration/login, profile, saved workers, history, contact history.
- Worker tools: profile, dashboard, services, availability, contact requests.
- Admin tools: dashboard, users, workers, categories, reports, settings, logs.
- Optional AI helper: `ai-assistant.php` and `api/ai-chat.php`; not part of the first proximity phase.

These paths are repository observations, not a completed QA audit. Verify authorization, errors, mobile and accessibility behavior during relevant phases.

## Proposed search flow (first feature)

1. User selects a service/category and sees a manual location search by default.
2. Optional action: “Use my location” with an explanation of purpose and a browser permission request only after the user chooses it.
3. On success, show a location-used indicator and a user-selectable radius. On deny, timeout, unsupported browser or poor accuracy, show an understandable message and retain manual locality/PIN filters.
4. Search combines selected radius with existing category, availability and other filters. Worker records without coordinates remain discoverable through manual location search.
5. Cards may show an approximate distance and freshness of availability; exact coordinates remain private. No map, background location or route estimate in the first increment.
6. User can clear location and return to locality search at any time.

## Page and state inventory

| Page/state | User job | Important elements / content | Search/accessibility/privacy notes |
|---|---|---|---|
| Home (`index.php`) | Choose between finding help and joining as a worker | Clear purpose and primary actions; categories; accurate pilot area only | No unsupported nationwide coverage claim; keyboard-reachable actions |
| Worker search (`find-worker.php`) | Find a suitable worker | Search term, category, manual locality/PIN, optional GPS/radius, availability, wage/experience filters, results/empty/loading/error states | Labels, permission explanation, no GPS required, no exact coordinate output, results announced accessibly |
| Worker profile (`worker-details.php`) | Decide whether and how to contact | Skills, location area, experience, wage expectation, verification meaning, freshness, privacy-controlled contact action | Avoid home address/exact pin; state limits of verification |
| Worker registration/profile | Become discoverable | Skills/category, service area, coordinates only if there is a clear, explained use, contact privacy | Keep location collection optional; clear consent/withdrawal behavior requires owner/privacy review |
| Worker availability | Set truthful availability | Date/time/status and last updated | Avoid stale status presented as live certainty |
| Contact request | Describe job and reach worker | Job details, privacy notice, status and error/success feedback | Validate/CSRF/rate limiting; never put sensitive content in URL |
| Customer dashboard/history | Resume past interactions | Saved workers, contact and search history | Retention/deletion behavior to be audited before changing |
| Worker request dashboard | Respond to potential work | Incoming request summary, status and response | Show only data needed for the task |
| Admin moderation | Review risks and service quality | Users, workers, categories, reports, logs, settings | Restrict access and audit; keep demo records clearly labeled |
| AI helper | Get cautious initial guidance and worker handoff | Safety caveats, problem category, appropriate worker links | Not an authority; no claims that AI replaces emergency/professional help |
| Legal/privacy pages | Understand use and rights | Honest explanation based on real shipped data flows | Update only after policy/owner review; no template legal claims |

## Content/data concepts to validate against the implementation

- **Worker:** user identity reference; service category and skills; self-described service area (village/town/block/district/PIN); optional private coordinates with provenance/accuracy and collection date if retained; experience; wage expectation; verification state and what it means; contact visibility; demo/live distinction.
- **Availability:** worker, date, start/end time, status, wage override if applicable, updated timestamp.
- **Search request:** service/category, manual locality and/or transient customer coordinates plus radius, availability and optional wage/experience filters. Proposed default is not to persist customer coordinates.
- **Contact request:** requester, worker, message/task details, lifecycle state and timestamps, access/privacy controls.
- **Report:** reporter when authenticated, worker, reason, description, moderation state and audit.

This is a planning schema only. Do not add or change database fields until Phase 0 verifies the current schema, retention, migrations and privacy implications.
