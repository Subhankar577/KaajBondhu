# Phase 1 — Responsive UI foundation and core discovery screens

- Status: 📋 Planned; not approved/started.
- Scope: shared shell plus Home, Find Worker, result cards, Worker Profile and contact/request entry only. Other roles/pages use the system in later phases.
- Parts: (1) inspect current markup/styles and freeze minimal shared tokens/components; (2) apply to the in-scope screens; (3) complete loading/empty/error/success and accessible navigation states; (4) verify responsive layout, reduced motion and performance.
- Reused: existing CSS tokens/components **ADAPT**; system fonts and existing SVGs **DEPEND**; animation libraries, external fonts/icons, CSS framework **REJECT** for this phase.
- Evidence before implementation: `docs/PRODUCT_AUDIT.md`, `docs/UI_SPEC.md`, `docs/UI_MOTION_PERFORMANCE.md`; current code must be re-inspected. Static baseline at audit: CSS ~14,581 raw bytes, JS ~16,214 raw bytes, 252 inline style attributes; no browser performance result.
- Acceptance: desktop, tablet and 320–390 px phone sizes; actions/filters/contact privacy preserved; visible keyboard focus; reduced-motion support; no global horizontal overflow; no critical accessibility issue; documented CSS/JS/network baseline before/after; browser console clean.
- Done means: in-scope screens show consistent behavior and responsive design; automated checks green; an owner-openable PHP-capable branch preview shows the increment; real URL and all test evidence recorded here. No URL is currently verified.
- Preview URL: not yet available/verified.
- Completion evidence: pending.
- Non-goals: new location permissions, database changes, auth changes, AI changes, translation content, new libraries, production deploy.
