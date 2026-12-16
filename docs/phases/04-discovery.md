# Phase 4 — Search and nearby matching

- Status: 📋 Planned; not started.
- Parts: refine manual search; optional consent-first geolocation/radius; useful and explainable result ordering; privacy/performance/accessibility checks.
- Reused: current PHP/MySQL search, worker-card patterns (**ADAPT**); browser Geolocation API (**DEPEND/platform**); distance calculation (**BUILD small**); map SDK (**REJECT for first scope**).
- Tests: denied/unavailable/timeout permission, coordinate/radius bounds, missing worker coordinates, manual locality fallback, output leakage, query performance and keyboard operation.
- Done means: all checks green; exact worker coordinates not exposed and customer GPS not persisted by default; owner-openable preview URL recorded.
- Evidence and completion: pending Phase 0.
