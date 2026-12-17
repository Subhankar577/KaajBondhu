# KaajBondhu

> **Find Solutions. Connect Locally. Work Together.**
> A trust-first marketplace that connects households with nearby skilled and daily-wage workers — with a safety-bounded AI assistant for everyday problems.

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Locales](https://img.shields.io/badge/locales-EN%20%C2%B7%20BN%20%C2%B7%20HI-blueviolet.svg)](docs/i18n-glossary.md)
[![Status](https://img.shields.io/badge/status-phases%200%E2%80%938%20delivered-orange.svg)](docs/ROADMAP.md)

---

## Table of contents

1. [Overview](#1-overview)
2. [Quick start (local)](#2-quick-start-local)
3. [Demo accounts](#3-demo-accounts)
4. [Features](#4-features)
5. [Tech stack](#5-tech-stack)
6. [Project structure](#6-project-structure)
7. [Environment variables](#7-environment-variables)
8. [Testing & quality evidence](#8-testing--quality-evidence)
9. [Security & privacy](#9-security--privacy)
10. [Project status & roadmap](#10-project-status--roadmap)
11. [Documentation index](#11-documentation-index)
12. [License](#12-license)

---

## 1. Overview

**The problem.** In small-town and rural India, finding a reliable tradesperson still runs on word-of-mouth and phone calls. Workers have no cheap way to publish availability or fair wages; residents cannot compare or verify anyone.

**The product.** KaajBondhu solves three pains at once:

| Pillar | What it does |
|---|---|
| **Discovery** | Search workers by trade, village, town, PIN, date, wage and experience — with honest "why this matched" badges. |
| **Trust** | Evidence-based admin verification (with an explicit *not a guarantee* disclaimer), dated availability published by workers, no fake reviews, full admin audit log. |
| **Immediate help** | An AI assistant that gives safety-first first steps for household problems and hands off to real local workers — never fabricating answers. |

**Scope honesty.** All demo profiles are clearly labelled as fictional. The platform is fully functional and tested (see §8), but the field pilot has not run yet — see [§10](#10-project-status--roadmap). No invented statistics: every number in this README is a measured test result or a documented scope fact.

---

## 2. Quick start (local)

**Requirements:** PHP **8.1+** with `pdo_sqlite` (included by default), `mbstring`, `curl`, `fileinfo`. **No Node, no Composer, no MySQL needed** for the default SQLite mode. Any OS — steps below work in VS Code's integrated terminal.

```bash
# 1. Clone and open in VS Code
git clone https://github.com/Subhankar577/KaajBondhu.git
cd KaajBondhu
code .

# 2. Create your environment file from the template
cp .env.example .env          # Windows: copy .env.example .env

# 3. Build the demo database (schema + demo data + admin account)
php setup.php                 # add --fresh to rebuild from scratch

# 4. Run the local server
php -S localhost:8000 router.php
```

Open **http://localhost:8000** and sign in with any [demo account](#3-demo-accounts).

> `router.php` mirrors the production `.htaccess` protections (blocks `config/`, `database/`, `.env`, SQL/log files) while using PHP's built-in server. On Apache/LiteSpeed hosting, `.htaccess` handles this natively.

**Optional — AI assistant with a live key:** create a key in [Google AI Studio](https://aistudio.google.com/apikey), put `GEMINI_API_KEY=...` in `.env`, restart the server. Without a key the assistant still works in an honest "not configured" mode with deterministic safety guidance.

**Optional — MySQL instead of SQLite:** create a `utf8mb4` database, set `KB_DB_DRIVER=mysql` + `KB_DB_*` in `.env`, then run `php setup.php --fresh`. (Production hosting uses MySQL — see [`docs/DEPLOYMENT_ZERO_COST.md`](docs/DEPLOYMENT_ZERO_COST.md).)

---

## 3. Demo accounts

Created by `php setup.php` from `database/demo-data.sql` (all fictional, labelled in-app):

| Role | Mobile | Password | What to try |
|---|---|---|---|
| **Resident** | `9000000001` | `Demo@1234` | Search, save workers, contact/job requests, history |
| **Worker** | `9000000002` | `Demo@1234` | Availability editor, services & wages, request inbox |
| **Admin** | `9000000099` | `Admin@1234` | Verify workers, moderate reports, audit log, settings |

**Two-minute tour:** switch the language to বাংলা in the header → Find Workers (category + PIN `721126` + "Available today") → open a demo profile → AI Assistant ("my bathroom tap is leaking" → safety answer + *Find Available Workers* CTA) → log in as worker → accept a request → log in as admin → verify queue + audit log.

---

## 4. Features

| Phase | Delivered capability |
|---|---|
| **0–1** | Foundation, design system, responsive shell, homepage, discovery screens, auth/AI UI, dashboards, legal pages |
| **2** | Accounts, 3-role permission matrix, safe redirect-back (open-redirect hardened), first-run onboarding |
| **3** | Multi-service workers, service areas (village/town/PIN + radius), dated 14-day availability & wages, staleness display |
| **4** | Search & sort allowlists, consent-first radius search (coords never stored/returned), fixed-enum reason badges, search indexes |
| **5** | Job-request lifecycle (draft → submitted → accepted/declined → in-progress → completed) with server-enforced state machine, event timelines |
| **6** | Evidence-based verification + recheck queue, report enum with honest receipts, moderation with before/after audit, admin idle-timeout & re-auth |
| **7** | Bounded Gemini AI: structured output, deterministic hazard rules that override the model, quotas, per-class honest fallbacks, privacy-safe logging |
| **8** | Inclusive UX: EN / বাংলা / हिन्दी (646 keys × 3), locale switcher, dynamic `<html lang>`, locale dates, axe-clean at 204 shots |
| **9** | *Planned:* consent-based field pilot, blocker fixes, launch checklist, owner go/no-go |

**Screens:** homepage (hero search, live worker preview, categories) · find-worker (filters, quick chips, near-me with consent radius, sort, pagination) · worker profile (availability calendar, contact request, job request, save, report) · AI assistant (7 suggestion prompts, safety disclaimer, worker handoff) · login / register / become-a-worker (4-step) · user dashboard (saved, history, requests + timelines) · worker dashboard (availability, services, request inbox) · admin (verify, moderate, users, settings, audit) · contact, terms, privacy, 404.

---

## 5. Tech stack

- **Backend:** pure PHP 8.1+, typed (`strict_types`), flat-file routing — **no framework, no Composer, no build step**
- **Database:** SQLite (default, zero-install local) or MySQL 8 / MariaDB (production), PDO with parameterised queries
- **Frontend:** semantic HTML5, CSS3 with design tokens, vanilla JS (~12.5 KB gzipped total), Fetch API
- **AI:** Google Gemini (`gemini-2.5-flash`) behind a deterministic safety layer — optional
- **i18n:** three static dictionaries + `__()` helper — zero external widgets, zero CDNs, zero third-party requests
- **Tests:** custom Playwright + axe-core harness in `tools/preview/` (see §8)

---

```
KaajBondhu/
├── index.php, find-worker.php, worker-details.php, ai-assistant.php   # public core
├── login.php, register.php, become-worker.php, logout.php             # auth
├── user/  worker/  admin/                                             # role dashboards
├── api/                                                               # JSON endpoints (CSRF + role + ownership)
├── includes/                                                          # shell, auth, i18n, AI adapter, job logic
├── lang/en.php  lang/bn.php  lang/hi.php                              # 646 keys × 3 locales
├── database/schema.sql  demo-data.sql  migrations/  create-admin.php
├── config/app.php  auth.php  security.php  database.php  ai-config.php  env.php
├── assets/css|js|images                                               # design system, vanilla JS
├── tools/preview/                                                     # QA harness (shoot, roles, functional…)
├── docs/                                                              # phase briefs, decisions, roadmap, i18n glossary
├── .env.example  setup.php  router.php  LICENSE
```

---

## 7. Environment variables

All read from the real server environment first, then from `.env` (template: [`.env.example`](.env.example), loaded by [`config/env.php`](config/env.php)).

| Variable | Default | Purpose |
|---|---|---|
| `KB_DB_DRIVER` | `mysql` (`sqlite` in the template) | `sqlite` \| `mysql` |
| `KB_DB_SQLITE_PATH` | `var/kaajbondhu.sqlite` (set by setup) | SQLite file location |
| `KB_DB_HOST` / `KB_DB_NAME` / `KB_DB_USER` / `KB_DB_PASS` | `localhost` / `kaajbondhu_db` / … | MySQL credentials |
| `GEMINI_API_KEY` | *(empty)* | Google AI Studio key; empty = honest "not configured" mode |
| `KB_AI_PROVIDER` | `gemini` | `gemini` \| `off` |
| `KB_AI_MODEL` | `gemini-2.5-flash` | Pinned model |
| `KB_AI_RATE_HOUR` / `KB_AI_RATE_DAY` | `20` / `100` | Assistant quotas |

`.env` is git-ignored; never commit real credentials. The AI key stays server-side only and is never logged.

---

## 8. Testing & quality evidence

Custom harness in `tools/preview/` (Playwright + axe-core) against a seeded database. **Last full run: 2026-12-17, all green:**

| Suite | Result | Covers |
|---|---|---|
| `roles.mjs` | **101/101** | Permission matrix, redirects, open-redirect rejection, API authz (401/403/419) |
| `functional.mjs` | **63/63** | Auth flows, job-request lifecycle end-to-end, validation, throttle |
| `discovery.mjs` | **56/56** | Search/sort/filters, geo-consent privacy greps, migrations |
| `supply.mjs` | **39/39** | Services, areas, availability, staleness, demo labelling |
| `trust.mjs` | **53/53** | Verification, reports, moderation, audit rows, admin locks |
| `aifixtures.mjs` | **43/43** | AI contract, hazard overrides, quotas, fallbacks, key privacy |
| `ctacheck.mjs` | **3/3** | CTA tap targets at 360–430 px |
| `shoot.mjs` × EN/BN/HI | **204 shots → 0 axe violations, 0 overflow** | WCAG 2.1 A/AA, layout, console at 390 px + 1440 px |
| `i18ncheck.mjs` | **PASS — 646 keys × 3, 0 warnings** | Key parity, JS manifest, `{token}` integrity |
| `php -l` / `node --check` | clean | All touched files |

Performance (throttled Slow-4G): **LCP 1.56 s** (budget <2.5 s) · first view **271 KB** · JS **12.5 KB gzip** · **CLS 0** · **0 third-party requests**.

> The harness was built for the project sandbox; on your machine the suites need Playwright + Chromium (`npm i playwright` is *not* required by the app itself — only by the test harness).

---

## 9. Security & privacy

- Server-side role checks on every route/API; CSRF on every mutation; parameterised SQL; output escaping everywhere; login throttling; open-redirect guard; admin idle-timeout + settings re-auth; bcrypt password hashing.
- **Privacy by design:** no analytics, no trackers, no CDNs; customer GPS never persisted; worker coordinates never returned to clients; AI keys server-side only; logs store failure classes, never user text.
- Honest verification copy: *"we checked the basics … not a guarantee of work quality."*
- Demo data is fictional and labelled; production deployment always requires a separate owner gate (see §10).

---

## 10. Project status & roadmap

| | Status |
|---|---|
| Phases 0–8 (foundation → inclusive UX) | ✅ **Delivered** — merged to `main`, suites green |
| MIT licence | ✅ Added (owner decision) |
| Independent review of phases 2–8 | ✅ Addressed (PR #3, all findings fixed) |
| **Phase 9 — field pilot & launch gate** | ⏳ **Pending** — consent-based pilot, blocker fixes, checklist, owner go/no-go |
| bn/hi human translation sign-off (§8.2) | ⏳ Pending — machine drafts; no "human-reviewed" claim until signed |
| Live Gemini smoke (real key) | ⏳ Pending — offline contract fully tested via fixtures |
| MySQL staging run + backup drill | ⏳ Pending before any production claim |
| **Production deploy** | 🔒 **Owner authorization required — never automatic** |

Key documents: [`docs/ROADMAP.md`](docs/ROADMAP.md) · [`docs/REMAINING_WORK.md`](docs/REMAINING_WORK.md) · [`docs/DECISIONS.md`](docs/DECISIONS.md) · [`docs/phases/09-pilot-launch.md`](docs/phases/09-pilot-launch.md).

---

## 11. Documentation index

| Document | Contents |
|---|---|
| [`docs/ROADMAP.md`](docs/ROADMAP.md) | Phase-by-phase status table |
| [`docs/REMAINING_WORK.md`](docs/REMAINING_WORK.md) | What is left per phase + owner gates |
| [`docs/DECISIONS.md`](docs/DECISIONS.md) | Owner decision log (scope, licence, gates) |
| [`docs/DEPLOYMENT_ZERO_COST.md`](docs/DEPLOYMENT_ZERO_COST.md) | Hosting options compared, $0 demo path, deployment checklist |
| [`docs/LOCAL_PREVIEW.md`](docs/LOCAL_PREVIEW.md) | Preview/QA harness runbook |
| [`docs/i18n-glossary.md`](docs/i18n-glossary.md) | Fixed EN/BN/HI terminology (translation source of truth) |
| [`docs/phases/`](docs/phases/) | Self-contained brief + delivery record per phase (01.6–09) |
| [`docs/phases/08-inclusive-ux.md`](docs/phases/08-inclusive-ux.md) | i18n delivery record, accessibility & performance evidence |

---

## 12. License

[MIT](LICENSE) © 2026 Subhankar577.

---

*Built framework-free on purpose: everything above is auditable line-by-line, runs on a cheap host, and depends on nothing you cannot see in this repository.*
