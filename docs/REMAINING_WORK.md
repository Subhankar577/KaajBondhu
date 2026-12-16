# Remaining work per phase

Status snapshot: **2026-12-16 — UI phases 01.6 → 01.10 are complete and verified** (delivery records in each `docs/phases/01.*.md`; final regression green: 58-check harness 0 overflow/axe/console, 25/25 functional tests, 360–1440 sweep clean). This file lists **what is deliberately left** per phase, so the owner can pick the next scope. Nothing here is started without approval.

**How to use:** each item says *(decision)* — needs an owner answer, *(blocked)* — needs a small backend change first, or *(optional)* — polish. Pick items → approve → they become the next phase brief.

---

## Part A — UI phases (01.6–01.10): leftovers & owner decisions

### 01.6 — Global design system, shell, homepage
| # | Remaining item | Type | Notes |
|---|---|---|---|
| 1.6.r1 | Visual review of the homepage by owner (mobile + desktop screenshots in `/tmp/kb-qa/shots/final2/`) | *(decision)* | Approve or list pixel-level changes |
| 1.6.r2 | Hero CTA pair stacks at 360 px (same row at 390/430) — intentional fallback | *(decision)* | Accept or request denser 360 layout |
| 1.6.r3 | Footer compact restyle — evaluated as already responsive (4→2→1 cols); no change made | *(optional)* | Only if owner wants a different footer look |

### 01.7 — Discovery: About, Find Workers, Worker Profile
| # | Remaining item | Type | Notes |
|---|---|---|---|
| 1.7.r1 | **Sorting control on Find Workers** | ✅ *resolved 2026-12-16 (Phase 4)* | Backend `sort` allowlist (relevance/wage_asc/wage_desc/experience_desc/availability_soon) + labelled UI select + list-level "Sorted by" note, all server-backed — see `docs/phases/04-discovery.md`. |
| 1.7.r2 | "Load more" instead of classic pagination | *(optional)* | Pagination works today; UX preference only |
| 1.7.r3 | Result-card "last updated" timestamp | *(optional)* | `workers.updated_at` exists; needs a small template + backend field check |
| 1.7.r4 | Worker profile: structured skills chips already render; gallery/multi-photo needs upload backend | *(blocked)* | Single `profile_photo` column today |

### 01.8 — Authentication & AI Assistant
| # | Remaining item | Type | Notes |
|---|---|---|---|
| 1.8.r1 | **Live AI answers via Google Gemini API** (owner direction 2026-12-16) | *(blocked → Phase 07)* | Implementation brief: `docs/phases/07-ai-assistant.md` (Gemini `generateContent` + `responseSchema`, safety settings, fallbacks). Needs owner `GEMINI_API_KEY`. Without it: honest config notice + deterministic safety fallback (current, tested behaviour). |
| 1.8.r2 | Forgot-password flow | *(blocked)* | No backend (email/SMS) exists — must not be faked. Needs phase 2/8 scope. |
| 1.8.r3 | Per-step gating in become-worker (client-side "Next" validation) | *(optional)* | Visual 4-step stepper exists; single POST + server validation preserved |
| 1.8.r4 | Rate-limit/lockout UX copy tuning | *(optional)* | Current messages reflect real backend behaviour; polish only |

### 01.9 — Dashboards: User, Worker, Admin
| # | Remaining item | Type | Notes |
|---|---|---|---|
| 1.9.r1 | Notifications for contact requests / reports (email or SMS) | *(blocked)* | No delivery channel in backend |
| 1.9.r2 | Admin: bulk approve/reject, CSV export | *(blocked)* | Needs new endpoints + authorization |
| 1.9.r3 | Worker: earnings/job statistics | *(blocked)* | No job/payment lifecycle yet (phase 5); no fake metrics allowed |
| 1.9.r4 | Richer onboarding checklists on empty dashboards | *(optional)* | Content-only change |

### 01.10 — Legal/Contact, sitewide polish, regression, report
| # | Remaining item | Type | Notes |
|---|---|---|---|
| 1.10.r1 | **Dark mode** | *(decision)* | Documented as **not shipped**: zero `prefers-color-scheme` rules exist; a consistent theme across all 14 pages couldn't be guaranteed (brief allows documenting instead). Ship only with a full-page dark audit budget. |
| 1.10.r2 | Bengali/Hindi UI translations | *(blocked)* | Phase 8 (locale content + human review); structure is ready (flex/wrap, no fixed heights) |
| 1.10.r3 | Image optimization pass (WebP/AVIF, responsive srcset) | *(optional)* | Total images 448 KB today; needs conversion tooling + re-export |
| 1.10.r4 | axe sweep at 360/430 for **all** 29 routes | *(optional)* | Currently: full axe at 390 + 1440 for all routes, plus 360/430/768/1024 overflow sweep for 8 public pages |
| 1.10.r5 | Explicit motion audit vs `UI_MOTION_PERFORMANCE.md` (100–180 ms, transform/opacity only) | *(optional)* | Existing animations already subtle + `prefers-reduced-motion` honored; a dedicated measurement pass not run |
| 1.10.r6 | Owner review of the 7-section final report (delivered in chat) | *(decision)* | Approve or request follow-up phase |

---

## Part B — Product phases (02–09): not started, pending separate approval

Summaries from `docs/ROADMAP.md` rows; full acceptance criteria live there.

| Phase | Scope | Key remaining work |
|---|---|---|
| **02 — Accounts, roles & onboarding** ✅ *delivered 2026-12-16* | Audit auth; formal role/permission model; customer/worker onboarding + profile flows; recovery/session/privacy states | Done: auth audit, safe redirect-back, onboarding first-run states, role matrix 81/81 (delivery record in phase doc). Remaining 🔒: forgot-password/email-SMS (phase 6+), live MySQL auth testing, TOTP 2FA, recovery policy |
| **03 — Worker services, areas & availability** ✅ *delivered 2026-12-16* | Multiple services/skills per worker; service-area model; dated availability + wage expectations; worker dashboard | Done: schema + APIs + my-services UI + public chips/areas/staleness (supply 39/39, migration up/down tested). Remaining 🔒: MySQL staging run of the migration, Phase 4 consumes `worker_services` for search |
| **04 — Search & nearby matching** ✅ *delivered 2026-12-16* | Manual locality/PIN/category search (exists); optional location permission/radius; explainable ordering + pagination; privacy/query-performance | Done: backend+UI `sort` (1.7.r1 resolved), ephemeral consent-first radius, fixed-enum reason chips, migration 002 indexes + **p95 14 ms**, privacy greps (`discovery.mjs` 51/51). Remaining 🔒: live-MySQL timing, radius tuning with real PIN density |
| **05 — Job request & work lifecycle** | Structured service request; worker accept/decline; status timeline + history; cancellation/close-out | Entire new workflow (tables, APIs, both dashboards, notifications) |
| **06 — Trust, safety & administration** | Evidence-based verification definition; reports/moderation; admin permissions/audit; abuse/demo safeguards | Verification evidence model, moderation SLAs, permission matrix hardening, audit log review |
| **07 — Bounded AI helper (Gemini API)** | Migrate adapter to **Google Gemini API** per detailed brief `docs/phases/07-ai-assistant.md`: `generateContent` + `responseSchema`, safetySettings, hour+day quotas, deterministic fallback parity, fixture suite | Structured-output validation, retention policy, adversarial tests — AI must never invent workers; owner `GEMINI_API_KEY` required for live smoke |
| **08 — i18n, accessibility & performance** | Locale coverage for scoped journeys (Bengali/Hindi); human language review; keyboard/mobile/contrast/slow-network pass | Translations (see 1.10.r2), human review, slow-network profiling |
| **09 — Pilot evaluation & launch readiness** | Consent-based usability/matching evaluation; fix measured blockers; launch/security/privacy checklist; owner launch decision | Field evaluation, launch checklist, **owner launch gate** |

---

## Part C — Cross-cutting owner gates (block release, not UI work)

1. **Commit/push** — repo rule: nothing is committed/pushed unless the owner asks (all work sits uncommitted on `arena/df7d75c0-kaajbondhu`).
2. **Production database** — everything verified against SQLite dev driver; **live MySQL run still unverified** in this environment (no MySQL available). Run the harness against a MySQL staging copy before release.
3. **OpenAI key** — owner decision for live AI (1.8.r1).
4. **Licensing** — root `LICENSE` file missing; owner/legal decision required before claiming a license.
5. **Demo content** — competition demo profiles must stay clearly labelled; owner to confirm they remain in or get removed before public launch.
6. **Location/GPS policy** — default: manual search only, no customer location persistence; any GPS feature needs explicit consent design (phase 4).
7. **Analytics** — none allowed (project rule); keep it that way unless the owner changes the rule.
8. **Deployment** — production release is always a separate owner gate (`docs/DEPLOYMENT_ZERO_COST.md` for zero-cost options).

---

## Suggested next actions (in order)

1. Owner reviews final screenshots + report → answers decisions **1.6.r1, 1.6.r2, 1.8.r1, 1.10.r1, 1.10.r6**.
2. ~~Sorting API (1.7.r1)~~ **done in Phase 4** (backend `sort` + Find Workers UI shipped 2026-12-16). Still unlocked pending owner action: **Gemini AI integration**, fully specified in `docs/phases/07-ai-assistant.md` — runs as soon as the owner approves Phase 07 + provides a `GEMINI_API_KEY`.
3. Product work is approved one phase at a time: **phases 02, 03 and 04 delivered 2026-12-16** — next up is **phase 05** per `docs/ROADMAP.md` and its brief `docs/phases/05-workflow.md`.
4. Before any release: MySQL staging run + gates in Part C.

*Update this file when an item is decided, started, or completed; keep `docs/ROADMAP.md` as the phase source of truth.*
