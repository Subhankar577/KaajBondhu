# Phase 0 — Existing-project baseline, docs and safe preview

- Status: 🟡 Baseline complete under **available-tools-first** workflow (2026-12-16); live PHP/DB preview host remains unavailable and accepted as a documented limit.
- Branch / commit checked: `arena/42d1b0bf-kaajbondhu`, branched from `01af8233f9f39f672e96359b488e6dbbacacbda6` (PR #1 merge on `main`).
- Parts completed:
  1. Plan, governance rules, and Phase 1 scope reviewed and updated for available-tools-first execution.
  2. Current discovery PHP/CSS/JS/SVG/SQL baseline inspected (`includes/{header,navbar,footer,worker-card,functions}.php`, `index.php`, `find-worker.php`, `worker-details.php`, `api/{search-workers,contact-worker}.php`, `config/{app,auth,security,database.example,ai-config.example}.php`, `database/{schema,demo-data}.sql`, `router.php`, `.htaccess`, `.gitignore`), plus Google Drive folder `1dwYs3GquLTGCAlMpgXplNPem3ct23Viw` (0 comments, 6 PDFs read via `read_file_text`, 7 Samsung Browser JPEGs metadata-only).
  3. Tooling inventory recorded:
     - **Available:** `node` 22.22.3 (`node:test`), `npm` 10.9.8, `python3` 3.11.2, `git` 2.39.5, `gh` 2.23.0, `curl`/`gzip`/`jq`/`gcc`, outbound npm/GitHub/PyPI access, Google Drive connector text extraction. QA-only headless stack in `/tmp/kb-qa`: `@sparticuz/chromium` 158.0.1 (`Chromium 158.0.8127.0`), `playwright-core` 1.66.0, `axe-core` 4.14.1.
     - **Unavailable (accepted):** `php`, `composer`, `mysql`/`mariadb`/`sqlite3`/`psql`, `docker`/`podman`, system browsers, CLI HTML/CSS linters, hosted PHP/DB preview (`gh` environments: `0`, no `.github/` workflows), Drive JPEG pixel rendering, Linux Bengali/Hindi/color-emoji fonts.
- Baseline findings:
  - Demo fixtures: `5 request_only`, `1 hidden`, `0 public` (6 fictional demo workers total).
  - `config/database.php` and `config/ai-config.php` are tracked in Git despite `.gitignore` (use `getenv()` / empty secrets; inspect privately — no secret values printed).
  - Pre-Phase-1 assets: CSS `14,581 B` raw / `4,545 B` gzip; JS `16,214 B` raw / `5,571 B` gzip; SVG `2,165 B` raw / `924 B` gzip; `252` inline `style=` attributes repo-wide (`57` in Phase 1 files). Zero external fonts/CDNs/trackers/geolocation calls/`prefers-reduced-motion` rules.
  - Pre-Phase-1 Chromium 158 static-fixture defects: horizontal overflow (`index@320` +45 px, `@360` +5 px; `find-worker@320` +45 px, `@360` +5 px, `@1024` +22 px; 320 px Bengali/Hindi +61 px), `axe` serious `color-contrast` violations on `.avail-ok`, desktop navbar `Register` button low contrast (`#172B26` on `#176B55`), SVG pill text overflow, `<44 px` touch targets (`#navToggle`, `.btn-sm`), Escape key failing to close mobile nav, and missing `prefers-reduced-motion` support.
- Reuse: current PHP/MySQL app **DEPEND**; AppFlow docs discipline **STUDY/adapt**; GitHub Pages **REJECT** for PHP/DB runtime; hosted branch preview **OPEN (unverified)**.
- Preview URL: not yet available/verified in this sandbox (owner's local Termux PHP 8.5.13 + MariaDB 13.1.2 run at `a2329872` is logged in `docs/TERMUX_HISTORY.md`).
- Completion evidence: static baseline + `/tmp/kb-qa/shots-before/` captured on `2026-12-16` prior to Phase 1 edits.
