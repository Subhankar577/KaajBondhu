# UI specification — page-by-page product map

**Status:** product UX blueprint; not a finished visual design or implementation. Every page needs loading, empty, validation-error, permission-denied, success and service-error states where relevant. Retain existing KaajBondhu styling as a starting point, but treat the current screens as prototype surfaces pending user testing.

## Shared application shell

- **Header:** KaajBondhu identity; primary navigation by user role; visible current language selector (English / বাংলা / हिन्दी); sign-in/profile entry.
- **Global states:** offline/slow connection message, session expired, unavailable service, maintenance, success/error feedback. Do not lose form state after recoverable errors.
- **Footer:** about/contact, privacy, terms, safety/report path, language, accurate pilot coverage and organization/operator contact only after owner verifies facts.
- **Rules:** mobile-first; keyboard access; visible focus; no color-only meaning; labels and actionable error messages; no surprise location prompts or notification requests.

## Public/customer pages

| Page | Primary job | Main sections and actions | Key states / acceptance |
|---|---|---|---|
| Home | Choose “Find a worker” or “Offer work as a worker” | Plain-language purpose; primary search; service categories; how it works; pilot area/coverage; trust/safety explanation | Do not claim nationwide coverage; CTA works without login until a gated action requires account |
| Find worker | Find an appropriate service provider | Query/category; manual village/town/block/district/PIN; optional “Use my location”; radius only after location is set; date/time, budget/experience; sort; result cards | Permission is user-initiated; deny/timeout/unavailable keeps manual search; no-results explains how to broaden; result count announced; no coordinate exposure |
| Search results/card | Compare useful candidates | Service fit, worker display name, approximate area/distance, skills, experience, wage expectation, verification definition, availability timestamp, profile/contact actions | Clearly distinguish “not confirmed” from “unavailable”; no fake ratings; paginate large results |
| Worker profile | Decide whether to contact | Skills/services; experience; work description/photos if reviewed; broad service area; wage expectations; verification explanation; availability freshness; report/contact | No exact home address or coordinates; contact visibility respected; report action accessible |
| Contact / request form | Explain work and request a response | Task category, short description, preferred date/time, service location chosen manually or optional map/address field after separate need/privacy approval, optional photo only with clear consent | Validation identifies errors; prevent sensitive data in URL; duplicate submit prevention; clear success/next step |
| Request status | Know what happened after sending | Sent/seen/responded/accepted/declined/cancelled/completed state and timeline; next action | Only valid state transitions shown; never claim a worker accepted before they did |
| Saved workers | Revisit useful profiles | Saved list, last-known availability with stale disclaimer, remove/save actions | Empty state links back to search; account ownership enforced |
| Customer dashboard | Manage account and work requests | Open requests, history, saved workers, profile, privacy controls, sign out | Handle no requests and expired sessions; data export/delete behavior requires policy decision |
| AI assistant | Get cautious initial guidance and relevant worker categories | Problem description; language; optional photo only if privacy-approved; response with safety card, next steps and matching category links | Strong emergency/electrical/gas/structural stop states; no fabricated professionals, diagnoses or guarantees; model-offline fallback |

## Worker pages

| Page | Primary job | Main sections and actions | Key states / acceptance |
|---|---|---|---|
| Worker registration | Join the marketplace | Account details, role choice, consent/privacy disclosure | Clear required/optional fields; safe password handling; duplicate mobile/email behavior |
| Worker onboarding | Build a useful, honest profile | Name/display choice, services and skills, experience, languages, broad service area, expected rates, contact visibility, optional location setup | Save progress; explain public/private fields; coordinates optional and never a hidden requirement |
| Worker dashboard | Manage work and profile | Profile completeness, new requests, today/near-term availability, response prompts | No false urgency or invented work volume; empty state helps finish onboarding |
| My services | Choose what work is offered | Multiple services/subcategories, skill detail, service-area boundaries | Avoid treating one worker as exactly one category; validation and localized labels |
| Availability calendar | Tell customers when contact/work is possible | Date/time ranges, available/partial/unavailable, update timestamp, optional note | Confirmed by worker, not inferred; timezone Asia/Kolkata; edit/cancel behavior clear |
| Request inbox/detail | Decide whether to respond | Request summary, broad service location, date/time, customer message, accept/decline/respond actions | Only authorized worker; state changes logged; sensitive customer data minimized |
| Worker profile/privacy | Control discoverability | Public fields, service area, contact visibility, coordinate consent/revocation, account status | Explain consequences before hiding profile or withdrawing location |

## Admin and support pages

| Page | Main responsibility | Required safeguards |
|---|---|---|
| Admin dashboard | Operational overview and queues | No user location or message content on overview unless needed; admin-only access |
| User/worker management | Review account/profile state | Least privilege, confirm destructive actions, audit every privileged change |
| Verification review | Apply a documented verification standard | Separate status from guarantee; sensitive documents (if ever collected) private, access-logged, retention defined; do not collect more than necessary |
| Categories/services | Maintain service taxonomy and translations | Stable slugs/IDs; prevent accidental removal of referenced data; human-reviewed locale strings |
| Reports/moderation | Assess reports and action | Status, reason, reviewer, timestamps, appeal/contact path; avoid publishing reporter identity |
| Settings/audit | Manage system configuration and review sensitive actions | Allowlisted keys, role checks, secret values never displayed, immutable-ish event history |

## Account, legal and system states

- Registration, sign-in, sign-out, password recovery, profile and account closure.
- Privacy policy and terms (must accurately describe the shipped system; not copied boilerplate or legal advice).
- 403/404/500, expired session/CSRF, rate-limited, no network, DB unavailable, AI disabled/failed.
- For every form: initial, submitting, field validation, server rejection, success, retry, duplicate submit.

## Core task flows to prototype and test before UI polish

1. Resident uses manual village/PIN search and contacts a worker.
2. Resident opts into GPS, selects radius, then denies or gets an inaccurate fix and continues manually.
3. Worker registers, lists multiple skills, defines a broad service area, and sets availability.
4. Worker receives a request and responds; resident sees a truthful status.
5. User reports a concern; moderator reviews it; reporter is not exposed publicly.
6. User asks AI a potentially dangerous question; safety guidance appears before any ordinary repair suggestion.
7. English/Bengali/Hindi users complete the same supported journey without mixed-language errors.
