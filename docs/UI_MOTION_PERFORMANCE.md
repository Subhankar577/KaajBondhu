# UI motion and performance direction

**Goal:** make KaajBondhu feel clear, responsive and human on desktop and phones without adding heavy CSS/JS or motion that makes a low-powered phone struggle. This is a design/acceptance brief, not an implementation.

## What the repository tells us today

- At the 2026-12-16 source audit, CSS was about 14.6 KB raw and JavaScript about 16.2 KB raw. These sizes are not by themselves alarming; there is no measured browser performance baseline, and PHP/DB response time, image requests, device CPU and network also affect responsiveness.
- The code already uses a few short transitions and small loading/typing animations; no reduced-motion media query was found. Many page templates use inline style attributes, which creates inconsistent layout and makes responsive behavior harder to maintain.
- PHP is not installed in the audit workspace; no live browser, PHP server, DB, Lighthouse run, CPU profile or real phone test was available. The target metrics below are goals, not current results.

## Visual behavior: simple, consistent, cheap

### Desktop/tablet

- Use existing green/orange identity tokens as a base, generous readable spacing, clear hierarchy, straightforward navigation and predictable cards/forms.
- At wide desktop widths, use restrained multi-column layouts for search filters, worker cards and dashboards; keep text and form widths readable rather than stretching full screen.
- Hover/focus effects only clarify action. Hover-only enhancements must be inside a hover-capable pointer media query so touch devices do not get stuck states.
- Keyboard focus is immediate and clearly visible; do not delay focus feedback with animation.

### Phone

- Make primary journeys one-column and thumb-friendly; target controls at least 44×44 CSS px, with enough separation to prevent mis-taps.
- Avoid fixed hover transforms, sticky layers that cover content, full-screen motion, complex parallax, large blurred backgrounds and nested scrolling panels.
- Keep the primary search form and result cards readable at 320–390 CSS px. Test long Bengali/Hindi strings and enlarged text; do not solve overflow by shrinking text.
- Keep interactions usable when GPS is denied, network is slow, or JavaScript fails; manual locality search and server-rendered fallback remain.

## Motion specification

| Interaction | Recommended motion | Timing / limit | Reduced-motion behavior |
|---|---|---|---|
| Button press | Subtle color/opacity and tiny scale feedback; no movement that changes layout | ~100–160 ms | Instant visual color/outline feedback |
| Desktop card hover | Optional 1–2 px translate and modest shadow change; only for hover-capable pointer | ~140–180 ms | Remove transform; retain color/border feedback |
| Mobile navigation | Short opacity/transform state change if it helps spatial understanding; menu is accessible without it | ~140–180 ms | Open/close immediately |
| Result loading | Prefer stable text/status or static skeleton; avoid full-page animated skeleton shimmer | No continuous animation required | Static “Searching…” with accessible status |
| Toast/success | Brief opacity transition; keep important errors persistent | ~150 ms; error lifetime not auto-hidden | Instant show/hide |
| AI typing | Existing indicator may remain short and restrained; provide static text alternative | Only while waiting; never a decorative loop | Static “Preparing a response” |
| Page navigation | No global page-load fade or blocking transition; content should appear immediately | None required | No animation |

### Motion rules

- Prefer animating **transform and opacity** for the few non-essential transitions. Avoid animating width, height, top/left, margins, padding, font size or other layout-affecting properties.
- Do not add an animation library, scroll-reveal library, parallax, autoplay carousel/video, animated gradient, marquee or decorative particle effect.
- No infinite decorative animations. Keep spinners only when there is a genuine wait, and always pair with a readable status.
- Do not put `will-change` on every card or large page region; use it only after measured evidence of a real hitch.
- Respect `prefers-reduced-motion: reduce`; provide a static equivalent, not just a faster motion. CSS transitions should name only the properties they need, not `all`.
- Motion is an enhancement; every state change must remain understandable with motion disabled and keyboard/touch input.

Web.dev explains that transitions communicate state changes and notes accessibility/performance considerations; MDN documents `prefers-reduced-motion` for users who request less motion. [web.dev Transitions](https://web.dev/learn/css/transitions) · [MDN reduced motion](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/%40media/prefers-reduced-motion), checked 2026-12-16.

## Performance budgets and how to evaluate

These are acceptance targets, not current measurements:

- Use the Core Web Vitals “good” targets as a direction: LCP ≤2.5 s, INP ≤200 ms, CLS ≤0.1, measured at the 75th percentile and separately by mobile/desktop where field data exists. [web.dev Web Vitals](https://web.dev/articles/vitals), checked 2026-12-16.
- Before tuning, record a baseline for the home page, worker search, worker profile, login, worker dashboard and AI page. Separate PHP/server response and SQL query time from browser rendering.
- Lab-test representative pages at a phone viewport (320, 360, 390 CSS px), tablet (768/1024) and desktop (1366/1440); use CPU/network throttling and note tool/version/config.
- Track raw and compressed CSS/JS bytes by page, number of requests, image dimensions/bytes, long tasks and console errors. Do not grow global CSS just to add decoration; a component’s CSS should ship only where needed where practical.
- Use image dimensions to reserve layout space; lazy-load below-the-fold worker photos; keep the first-screen hero asset small and avoid loading a large image only as a CSS background.
- Keep page interactions small: debounce typeahead, cancel stale requests, show a response immediately, render only the visible page of results, and preserve pagination/keyboard access.
- No new third-party fonts, animation code or analytics scripts. Prefer existing system fonts, SVG/optimized assets and CSS-only feedback.
- Do not claim a Core Web Vital pass without running the test. With no tracker by owner choice, use privacy-respecting lab tests and consented usability sessions; do not silently add real-user analytics.

## Visual quality tests

For each screen/state in `UI_SPEC.md`:

- Phone: 320×700 and 390×844; no accidental page-level horizontal scrolling; form controls remain visible with virtual keyboard; tap targets work.
- Desktop: 1366×768 and 1440×900; navigation, sidebar and card grids do not feel stretched or crowded.
- Keyboard: logical Tab order, visible focus, Escape closes modal/menu where appropriate, focus returns to trigger, no keyboard trap.
- Motion: normal and reduced-motion system setting; no content hidden until an animation runs.
- Network/CPU: slow network and CPU-throttled browser; no long blank screen; manual search still works; errors are not lost.
- Languages: English, Bengali and Hindi; long text and labels do not overlap or clip.
