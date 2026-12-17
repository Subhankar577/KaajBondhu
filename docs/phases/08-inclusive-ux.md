# Phase 8 — English/Bengali/Hindi, accessibility and performance

- **Status:** ✅ Delivered 2026-12-16 (commit `7177d7f`, PR #3) — delivery record below.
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

**Status: DELIVERED 2026-12-16 (committed in PR #3) — §8.2 human sign-off PENDING (blocking any launch claim).**

### What shipped

- **Mechanism:** `lang/{en,bn,hi}.php` static arrays (**646 keys each**, full parity) loaded by `includes/i18n.php`; `__($key, $vars)` with `{token}` replacement, EN fallback + `[i18n] missing` log on absence; `kb_locale()` handles `?set_lang=en|bn|hi` (session + `kb_locale` cookie, 302 strip-param); `<html lang>` dynamic; header switcher **EN | বাংলা | हिन्दी** (`.lang-switch` CSS, keyboard-focusable links, `aria-current`); JS strings via single `#kb-i18n` JSON blob from `KB_I18N_JS_KEYS` (84 keys) — no second source of truth; `kb_format_date`/`kb_format_datetime` render locale short month names (`months.short`), Western digits + `₹` kept (clarity decision).
- **Converted (scoped journeys):** homepage, find-worker + filters/results (server + `worker-search.js`), worker profile (`worker-details.php`,131 keys), AI assistant page + `ai-assistant.js` (incl. 7 prompts + safety disclaimer), login, register, become-worker, `user/dashboard`, `user/requests`, `worker/dashboard`, contact, terms + privacy **headings/TOC only** (legal body stays English — documented scope decision), navbar/footer, `availability.js` end-time alert, category display overlay (`cat.*`/`catdesc.*`, EN keeps DB text exactly), flash `i18n:` translation pass.
- **Out of scope kept EN (documented):** `about.php`, 404 page, legal body paragraphs, admin area.

### §8.2 human language review (GATE — not yet cleared)

- `lang/bn.php`, `lang/hi.php` are **machine drafts only**, generated against `docs/i18n-glossary.md` (glossary FIXED first, per §8.2).
- **Human reviewer sign-off: PENDING** — recorded here when a human reviewer signs off. AI cannot self-approve. Until then, no "human-reviewed" or launch claim may be made for bn/hi.
- **Defect list for the human reviewer (independent PR #3 review, 2026-12-16)** — objective items fixed in the review-response pass: Hindi word removed from bn `ai.describe_label`, `cat.electrician`/`cat.painter` bn glossary spacing, `card.per_day` `/day`→`/ day` + cross-script `দিন`→pure bn `দিন`, invented `home.fact*` statistics reverted to qualitative bullets in all three locales. **Still open for the reviewer:**
  - ~68 bn lines contain Devanagari consonants and ~231 contain Devanagari marks (e.g. Devanagari `ि` U+093F inside `cat.carpenter`) — systematic cross-script sweep needed.
  - ~14 hi lines contain Bengali characters (e.g. `lang/hi.php:134` conjunct inside `उपलब्ध`).
  - Remaining bn keys using Bengali digits (glossary rule 3: ₹ + Western digits) — radius chips (`lang/bn.php:343-345`), auth messages, and other `home.*`/`dash.*` values; `home.fact*` digit violations removed with the stats revert above.
- **AI reply bn/hi spot-check sample log (2026-12-16, fixture server :8081):**
  | # | Input | Provider | Reply observed | Verdict |
  |---|---|---|---|---|
  | 1 | `আমার বাথরুমের ট্যাপ লিক করছে` (bn) | Gemini stub fixture | canned EN fixture reply, HTTP success | pipeline OK; **language passthrough unverified live** |
  | 2 | `मेरे बाथरूम का नल लीक कर रहा है` (hi) | Gemini stub fixture | canned EN fixture reply, HTTP success | pipeline OK; **language passthrough unverified live** |
  - Live bn/hi reply spot-check requires owner `GEMINI_API_KEY` (host `generativelanguage.googleapis.com` blocked in sandbox) — pending, same gate as phase-7 live smoke.

### Accessibility (§8.3)

- **axe:** `shoot.mjs` with `KB_LOCALE` cookie — **68 routes × {en,bn,hi} × {390,1440} = 204 shots → 0 axe violations, 0 overflow, 0 console errors, 0 unexpected statuses** (2×404 routes expected). Reports: `/tmp/kb-qa/shots/phase8-{en,bn,hi}/report.json`.
- Skip link (`a11y.skip_to_content`) present on every page; dynamic `lang` attribute; switcher exposes `aria-current` + `hreflang`; `#kb-i18n` blob is the single JS string source.

**Keyboard / screen-reader checklist (documented, per acceptance #2):**

| Journey / element | Keyboard | SR note |
|---|---|---|
| Header skip link | First Tab lands on "Skip to main content"; Enter jumps past nav | announced as link, visible on focus |
| Locale switcher | Tab to group → Enter on EN/বাংলা/हिन्दी links; current locale `aria-current="true"` | `role="group"` labelled `Language`; `hreflang`/`lang` per item |
| Mobile menu | Toggle reachable by Tab; Enter/Space opens; links focusable inside; Esc closes | `aria-expanded`/`aria-controls` retained from phase 01.9 |
| Find-worker filters | All selects/inputs Tab-orderable; chips are buttons/links; sort select keyboard-operable (auto-submit + `#sortNote` update) | filter panel `aria-label` with active count; result count announced via `search.found_*` text |
| Result cards | Every card: photo alt (`card.photo_alt`), "View profile"/"Contact" real links (Tab reaches both) | availability pill text `card.avail_*` is text, not colour-only; badges have text labels |
| AI assistant | Input focusable; Send button Enter/submit; photo button + remove button keyboard-operable; `thinking` state announced via `aria-label` on typing indicator | greeting/bubble text readable in DOM order; safety box is text+strong, not icon-only |
| Worker profile tabs | Anchor links focusable; report form labels associated (`label for`); select keyboard-operable | tabs `aria-label`; status badges carry text (verified/demo/pending) |
| Dashboards | Sidebar links, filter chips, table (horizontal scroll region labelled `dash.scroll_table`), progress element | `aria-label` on progress; status chips are text |
| Focus visibility | `:focus-visible` rings on links/buttons/inputs incl. `.lang-switch` | theme focus token (`--focus-ring`) |

### Performance (§8.4) — measured 2026-12-16

| Budget | Target | Measured | Verdict |
|---|---|---|---|
| First-view transfer (index, throttled) | < 300 KB gzip-equivalent | **277,934 B (~271 KB)** | ✅ |
| LCP (Playwright Slow-4G, 1440px) | < 2.5 s | **1,564 ms** | ✅ |
| JS total gzip | < 40 KB | **12.5 KB** (all shipped JS, gzip -9) | ✅ |
| Layout-shift (index CLS) | 0 image shifts | **CLS 0.0000** | ✅ |
| Third-party requests | 0 | **0** (7/7 requests same-origin) | ✅ |
| Loading states | every mutation + AI thinking | `search.updating`/`search.searching`, `ai.thinking`, button disabled states retained | ✅ |

No DB schema change; no npm/composer dependencies; no trackers/CDNs/frameworks added.

### Regression (all green, 2026-12-16)

`roles.mjs` **101/101** · `functional.mjs` **63/63** · `discovery.mjs` **56/56** · `supply.mjs` **39/39** · `trust.mjs` **53/53** · `aifixtures.mjs` **43/43** · `ctacheck.mjs` **3/3** · `shoot.mjs` ×3 locales (above) · **`i18ncheck.mjs` PASS — 646 keys × 3 locales, parity + manifest + call-site + `{token}` checks, 0 warnings** · `php -l` ×50 files clean · `node --check` ×3 JS clean.

### Known follow-ups

1. **§8.2 human sign-off** for bn/hi (blocks launch claim) + live Gemini bn/hi reply spot-check when `GEMINI_API_KEY` is available.
2. `about.php`, 404, and the `worker/availability.php` screen (calendar day labels, scheduled-entries table/status words, headings — review nit 8) remain EN (deliberate scope cuts — add keys if owner extends scope).
3. Admin area, history/contact sub-screens beyond main dashboards remain EN until a later phase.
