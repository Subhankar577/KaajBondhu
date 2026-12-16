# Phase 8 — English/Bengali/Hindi, accessibility and performance

- **Status:** 📋 Planned; not started. Detailed brief (updated 2026-12-16).
- **Predecessors:** UI 01.6–01.10 (layout/AA baseline shipped), Phase 7 (AI reply language fields).
- **Successor:** Phase 9 (pilot runs on localised, accessible, fast builds).
- **Owner brief reference:** product phase; requires separate approval before code. **No external translation widget / no machine-translation of legal content without human review.**

## Goal

Make the core journeys genuinely usable in **English, Bengali and Hindi** and across devices/networks: complete locale coverage for scoped journeys with human-reviewed wording, maintain WCAG 2.1 AA (and push toward AAA where cheap), keyboard/screen-reader completeness, and a measured mobile performance budget on slow connections — without adding trackers, CDNs or framework dependencies.

## Inherited constraints (binding)

- Global requirements from `01.6` § "Inherited global requirements" (incl. language readiness: structure suits long Bengali/Hindi strings — no fixed heights, flex/wrap layouts) + `site-rule.md` (zero external fonts/CDNs/analytics) + `DECISIONS.md`.
- Existing QA baselines stay green: axe 0 violations, 0 overflow 360–1440, functional suite.
- AI replies: `language` field from Phase 7 used; UI chrome strings are human-translated (Phase 8), never auto-translated silently.

## Current state (verified 2026-12-16)

- English-only UI strings across PHP/JS; `Noto Sans Bengali`/`Noto Sans Devanagari` already in the `--font` stack fallback (system-resident, no downloads).
- AA clean (axe) at 390/1440 all routes; fonts stack Inter→Manrope→system; images lazy below fold; gzip sizes: style.css 15.9KB, main.js 1.6KB, worker-search.js 7.1KB, ai-assistant.js 2.6KB; images total 448KB; zero third-party requests.
- Skip link, focus-visible, `aria-live` chat, labelled forms, bottom-sheet focus behaviour exist.

## Detailed requirements

### 8.1 Locale inventory & plumbing
- Audit every user-visible string (PHP views, JS strings, flash messages, API error messages, email-less notices) → `docs/` string inventory CSV (key, file, current EN text, context).
- Choose mechanism (decision recorded here): lightweight PHP array dictionaries (`lang/en.php`, `lang/bn.php`, `lang/hi.php` + `__('key')` helper) — **rejected: framework i18n libs** (stack rule). Session/cookie `locale` switcher in header (EN | বাংলা | हिन्दी), `<html lang>` updates per locale.
- Scope of translation (pinned for this phase): **journeys** — homepage, find-worker + filters + results, worker profile, AI assistant (incl. 7 prompts + safety disclaimer), login/register/become-worker, user & worker dashboards (main screens), contact, privacy/terms headings+TOC (body legal text only with owner-approved translations — default: keep legal body English with translated headings, documented).
- Numbers/dates: locale-aware date display helper (existing `kb_format_date` extended); currency stays `₹` + Arabic digits (decision: Western digits for wage clarity — record).

### 8.2 Human language review
- Bengali and Hindi strings reviewed by a human reviewer (owner or hired reviewer) — machine drafts allowed **as drafts only**, sign-off recorded in delivery record. AI (Phase 7) may assist drafting but cannot self-approve.
- Terminology glossary (worker, verification, availability, contact request, demo profile) fixed before mass translation to avoid drift.
- AI reply language spot-checks: bn/hi replies reviewed in this phase (sample log).

### 8.3 Accessibility pass (beyond current AA)
- Full axe sweep **every route × every locale × 390/1440** (extend current harness with locale cookie).
- Keyboard: complete tab order per journey, visible focus everywhere, sheet/dialog focus trap + Esc, no keyboard traps in calendar/availability UI.
- Screen-reader pass (NVDA/VoiceOver manual notes): landmarks correct (incl. new demo-banner region), form errors announced (`aria-live` + `aria-describedby`), dynamic result counts announced, chat transcript readable.
- Targets ≥44px verified at 360; zoom 200% no loss of content; `prefers-reduced-motion` honoured (existing) — audit all animations.
- Contrast: re-run axe per locale (Bengali glyphs can render bolder/thinner — spot-check tinted surfaces).

### 8.4 Performance & low-bandwidth
- Budgets (measure & record before/after): first-view page weight < 300KB gzip excluding photos; LCP < 2.5s on simulated Slow-4G (Playwright throttling); zero layout shift from images (explicit width/height already — audit all); JS < 40KB gzip total.
- Actions: verify `loading=lazy` coverage; consider `fetchpriority=high` for hero only; inline critical CSS for above-fold (optional, measured); ensure no render-blocking third-party (none exist — keep).
- Slow-network UX: form submit buttons already have loading states — audit every mutation has one; AI request shows streaming-free but honest "thinking" state; retry paths visible.
- No-tracker audit: zero analytics/CDN/font requests asserted by network capture across locales.

## Technical design (planned)

- `includes/i18n.php`: locale resolution (cookie → session → default en), `__()`, `lang()` arrays; header reads it; JS strings passed via `data-locale` JSON blob (no second source of truth).
- No DB schema change. No new npm/composer dependencies. Static dictionaries only.

## Verification & testing

- Harness extended: `KB_LOCALE=bn|hi` → same58-check green per locale (status/overflow/axe/console).
- String-completeness check: script asserts no untranslated keys (missing key renders EN + logs warning — visible in test log).
- Manual: keyboard walkthrough of 6 scoped journeys ×3 locales; screen-reader notes attached.
- Performance: throttled runs with recorded numbers (before/after table in delivery record).
- Regression: existing suites unchanged green on default EN.

## Acceptance criteria

1. Scoped journeys fully switchable EN/BN/HI with human-reviewed strings (sign-off recorded); `<html lang>` correct.
2. Zero axe violations across routes × locales × viewports; keyboard/SR checklist documented.
3. Performance budgets measured and met (or honest deltas recorded with follow-ups).
4. Zero trackers/CDNs/deps added; all previous suites green.
5. Delivery record appended here.

## Out of scope

RTL locales, full legal-body translation without owner-approved text, regional dialect variants, voice UI, offline PWA (note as future option only).

## Evidence & completion

Pending execution — append delivery record here when the phase runs.
