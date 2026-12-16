# Phase 1 implementation prompt — executed (`2026-12-16`)

> **Executed on `2026-12-16` under the owner's available-tools-first direction.** See [`phases/01-ui-foundation.md`](phases/01-ui-foundation.md) for the 12 changed files, exact asset/QA metrics, and remaining unverified PHP/MySQL/preview limits. The later site-wide remediation request remains planned separately in [`phases/01.5-sitewide-ui-remediation.md`](phases/01.5-sitewide-ui-remediation.md); this prompt does not authorize Phase 1.5.

```text
KaajBondhu — start Phase 1: Responsive UI foundation and core discovery screens.

This is an existing early PHP/MySQL prototype, not a new website and not a finished product. Read site-rule.md, site-prompt.md, docs/DECISIONS.md, docs/PRODUCT_AUDIT.md, docs/UI_SPEC.md, docs/UI_MOTION_PERFORMANCE.md, docs/ROADMAP.md, and docs/phases/01-ui-foundation.md first. Check the current branch, working tree, recent history, runtime and preview. Follow the approved phase only.

GOAL
Create a trustworthy, calm, clear interface that works well on desktop and low-powered phones. Apply a small, consistent visual foundation to the shared shell and the core resident discovery screens: Home, Find Worker, worker result cards, Worker Profile and the existing contact/request entry. Do not claim the product or other pages are complete. Other pages use the same design system in later phases.

BEFORE EDITING
1. Inspect the actual PHP markup/CSS/JS for every in-scope page and current behaviors; do not make fixes based on the docs alone.
2. Verify the current preview, CSS/JS asset loading, PHP syntax/runtime, database fixture, browser console and responsive baseline. If PHP or preview cannot run, report the blocker; do not fabricate success.
3. Reuse existing colors and patterns where they work; check contrast and existing global styles. Do not replace the stack or rewrite business logic.
4. List the exact files and observable changes for the phase. Do not change database schema, auth, AI prompts, location collection, external services, hosting, or production configuration.

VISUAL DIRECTION
- Clear and warm, locally grounded, practical and respectful; not a generic corporate dashboard.
- Retain KaajBondhu’s existing green/orange tokens as a starting point, but verify contrast. Use system fonts and existing lightweight SVG assets; do not add a webfont, icon package, stock-photo bundle or CSS framework.
- Establish a compact shared token/component layer for spacing, type scale, surfaces, borders, buttons, form fields, cards, status labels, focus rings and error/success states. Avoid broad one-off inline styles; extract only the in-scope styles and keep components reusable.
- Desktop: clean top navigation, readable max-width content, search controls arranged efficiently, worker cards in a restrained grid, no excessively wide text or dashboard panels.
- Phone: single-column flow, 320–390 CSS px content width, large readable text, touch targets at least 44×44 CSS px, no fixed element covering content, no horizontal page overflow, virtual keyboard must not hide the focused form field.
- Test desktop at 1366×768 and 1440×900, tablet at 768/1024, phone at 320×700 and 390×844. Include long Bengali/Hindi copy in layout checks even if translation itself is out of scope for this phase.

MOTION / TRANSITIONS — SUBTLE, OPTIONAL, FAST
- Motion must clarify a state change, never decorate the entire page.
- Button press: slight visual feedback (color/opacity or tiny scale), about 100–160 ms.
- Desktop card hover: at most a 1–2 px lift or border/color cue, only for hover-capable pointers; do not animate every card on touch.
- Mobile nav: if a transition is necessary, a short opacity/transform state change around 140–180 ms; it must work instantly with reduced motion.
- Search loading: use stable content and a concise status/skeleton; no full-page shimmer. Keep the result area reserved so it does not jump.
- Feedback toast may fade briefly; important errors must not disappear automatically before the user can read or act.
- No page-load fade that delays content. No parallax, scroll reveal, autoplay/carousel, animated gradients, background video, particle effects, large blur/backdrop-filter effects, 3D motion, or animation dependency.
- For motion, prefer only transform and opacity. Do not animate width, height, top/left, margins, padding, font size, or layout. Avoid transition: all. Do not add will-change broadly; use only if a recorded profile proves it helps.
- Respect prefers-reduced-motion: reduce with a static/instant alternative. Keyboard focus feedback remains immediate.

FUNCTIONAL AND ACCESSIBILITY RULES
- Preserve all current business behaviors in scope; visual refactoring must not silently remove filters, contact privacy, pagination, form validation or server-rendered fallback.
- Make forms label-driven, errors associated with fields, buttons named, status changes announced accessibly, and focus visible.
- Mobile nav must expose expanded state, support keyboard/Escape, and return focus appropriately.
- Search loading/results/no-results/error states must be distinct. Do not lose pagination or make stale search responses overwrite newer results; any change here must be covered by tests and stay within the approved UI phase.
- No geolocation prompt in this phase. No exact worker locations in the interface.
- Do not auto-dismiss critical/error alerts. Avoid content that assumes all users are literate in English; translations themselves are not invented.

PERFORMANCE LIMITS
- Do not add a library or third-party script for animation.
- Measure before optimizing. Record raw + compressed CSS/JS bytes and page request count before/after; keep additions limited to this phase and justify any material increase. Current source baseline from static audit: CSS ~14.6 KB raw; JS ~16.2 KB raw (not a browser/performance result).
- Avoid long main-thread work, layout shifts and oversized images. Set image dimensions, lazy-load below-fold photos, keep initial content visible without JavaScript where the current architecture permits.
- Lab goals for representative pages: LCP <=2.5s, INP <=200ms, CLS <=0.1 under the documented setup; do not claim a pass unless measured. Test throttled CPU/network as well as a desktop browser.
- No analytics/tracker, external font, map, user data collection, backend change, paid tool, or deployment to production.

DONE MEANS
- In-scope pages have a consistent responsive UI and all observed existing actions still work.
- Phone/tablet/desktop viewport checks, keyboard path, reduced-motion setting, form/result states and browser console are recorded.
- Relevant automated checks are green; PHP lint/runtime is verified in an actual PHP environment; no critical accessibility issue on the changed screens.
- Compare CSS/JS/network baseline before/after; do not attribute phone speed to “less CSS” without measurement.
- Update docs/phases/01-ui-foundation.md, docs/ROADMAP.md and site-prompt.md with exact files, tests, limitations and the real owner-openable branch preview URL. Never invent test results or a URL.
- Stop before the next phase, commit/push, PR, merge or production deploy unless separately authorized.
```
