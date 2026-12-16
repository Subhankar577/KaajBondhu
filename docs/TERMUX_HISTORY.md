# Termux tester setup and session history

**Purpose:** carry the project/testing context into a future chat, document a local Android test recipe, and log actual user-reported results. The owner has now completed a partial Termux PHP/MariaDB/search smoke test; the exact evidence and remaining gaps are in the test log below. Do not overstate this as full browser, accessibility, security, performance, or end-to-end QA.

## Current project and handoff status

- Project: KaajBondhu, an existing PHP + MySQL/MariaDB prototype. Use this repository, not a scratch site.
- Current active Arena session branch (`2026-12-16`): `arena/42d1b0bf-kaajbondhu`, branched from `01af8233f9f39f672e96359b488e6dbbacacbda6` (PR #1 merge on `main`), containing **uncommitted Phase 1 UI foundation edits** (12 files; see `docs/phases/01-ui-foundation.md`). The earlier Termux run below tested the historical baseline commit `a23298721ba1c2d9f4f7c93cb549ffda913436a0` from the prior `arena/5f96c09a-kaajbondhu` session; keep those historical facts distinct from the new Phase 1 edits.
- The project remains an early prototype, not production-ready. Use fictional/demo data only for a local test.
- Application PHP/JS/CSS/SVG changes for **Phase 1** were authorized and applied on `2026-12-16` using the available-tools-first workflow (no schema/SQL/auth/AI/GPS changes).
- Existing PHP/MySQL setup requirements and database import guidance are in the root `README.md`; the schema is `database/schema.sql`; optional fictional test fixtures are in `database/demo-data.sql`.
- The Arena workspace has Node.js 22.22.3 and Python 3.11.2, plus QA-only headless Chromium `158.0.8127.0` / Playwright Core / Axe Core in `/tmp/kb-qa`, but no native PHP CLI, MySQL/MariaDB database, Firefox, Docker, or Podman. Static HTML fixtures modeled after Phase 1 templates were verified in Chromium 158; **PHP/MySQL execution still requires Termux or another PHP-capable host**.
- The owner has tested the application locally using Termux PHP + MariaDB and a same-phone browser: schema import and PDO succeeded; `/find-worker.php` plus CSS/JS/SVG assets returned HTTP 200; six demo workers and search were reported working. Full UI, device/browser identification, other route and workflow coverage remain pending.
- Read `site-rule.md`, `site-prompt.md`, `docs/PRODUCT_AUDIT.md`, and `README.md` before continuing project work. “No code strictly” and plan-first boundaries still apply; this Termux recipe does not authorize feature implementation.

## What you need on the Android phone

1. Termux installed from a trusted, current distribution source (do not use an obsolete Play Store build).
2. An Android browser app such as Samsung Browser, Chrome, or Chromium. You do **not** need to install a desktop Chromium GUI inside Termux; the phone browser opens the local URL.
3. The current KaajBondhu project files available under `$HOME/KaajBondhu` in Termux. Do not assume a fresh `git clone` contains unpushed Arena edits. Transfer the up-to-date project snapshot to the phone, or clone a branch only after verifying that branch exists remotely.
4. A local MariaDB database with the repository's schema. Do not use real customer/worker information or production credentials.

## Termux commands

Run these in Termux. Package availability can depend on the Termux distribution/repository and Android version.

### 1. Install PHP, MariaDB, and Git

```sh
pkg update -y && pkg upgrade -y
pkg install php mariadb git -y
php -v
php -m | grep -Ei '^(PDO|pdo_mysql|mbstring|curl|fileinfo)$'
```

The app needs a working PHP `pdo_mysql` driver (and its README-listed extensions). If `pdo_mysql` is missing, stop here and use a PHP/MySQL-capable computer or hosting environment instead; do not claim the app ran just because `php -S` starts.

### 2. Make sure the exact current-branch project copy is in Termux

The commands below show how the historical `a2329872` runtime baseline was cloned at `$HOME/KaajBondhu` during the earlier `arena/5f96c09a-kaajbondhu` session. For testing the **current** `arena/42d1b0bf-kaajbondhu` Phase 1 edits (which are uncommitted locally), transfer/export the Arena workspace snapshot or commit/push first (only with owner authorization). For **historical baseline testing only**, the pinned clone commands are preserved below:

If `~/KaajBondhu` does not already contain project files, clone the repository and pin it to the verified commit:

```sh
git clone https://github.com/Subhankar577/KaajBondhu.git "$HOME/KaajBondhu"
cd "$HOME/KaajBondhu"
git checkout --detach a23298721ba1c2d9f4f7c93cb549ffda913436a0
git rev-parse HEAD
```

Verify `git rev-parse HEAD` prints exactly `a23298721ba1c2d9f4f7c93cb549ffda913436a0`, then confirm files:

```sh
test -f router.php && test -f database/schema.sql && echo 'Pinned project files found'
```

This pinned clone is suitable for testing the PHP application as it exists in the active branch because the active branch has no application-source changes. To inspect the latest uncommitted docs too, transfer/export the Arena workspace snapshot separately. Before relying on this pinned clone later, verify that remote `main` still contains the commit.

For either transfer method, confirm the project files are present:

```sh
cd "$HOME/KaajBondhu"
test -f router.php && test -f database/schema.sql && echo 'Project files found'
```

### 3. Initialize and start MariaDB (first run only)

Check which initialization helper is present, then run the available one **only for a new empty data directory**:

```sh
if command -v mariadb-install-db >/dev/null 2>&1; then
  mariadb-install-db --datadir="$PREFIX/var/lib/mysql"
elif command -v mysql_install_db >/dev/null 2>&1; then
  mysql_install_db --datadir="$PREFIX/var/lib/mysql"
else
  echo 'MariaDB initialization helper not found; stop and check the Termux package setup.'
fi
```

Start the local database daemon:

```sh
if command -v mariadbd-safe >/dev/null 2>&1; then
  mariadbd-safe --datadir="$PREFIX/var/lib/mysql" >/dev/null 2>&1 &
elif command -v mysqld_safe >/dev/null 2>&1; then
  mysqld_safe --datadir="$PREFIX/var/lib/mysql" >/dev/null 2>&1 &
else
  echo 'MariaDB safe-start command not found; stop and check the Termux package setup.'
fi
```

Wait a few seconds, then check:

```sh
mariadb-admin ping
```

If initialization, startup, or the ping fails, do not continue by guessing at database credentials. Keep the error text (remove private paths/secrets if any) for troubleshooting. Do not reinitialize a non-empty database directory; that risks deleting local test data.

### 4. Import the app schema and create a disposable local app user

The MariaDB examples below assume the initial local database administrator account can connect as the Termux Unix user. Verify the client works before importing:

```sh
mariadb -u "$(whoami)" -e 'SELECT VERSION();'
```

If that fails, Termux's MariaDB authentication setup differs; stop and troubleshoot rather than exposing the database or changing production credentials. If it works, from the project directory:

```sh
cd "$HOME/KaajBondhu"
mariadb -u "$(whoami)" < database/schema.sql
```

Generate a disposable test password in the current shell, then grant only this test database user access to the local app database:

```sh
export KB_DB_PASS="kb-local-$(date +%s)-$RANDOM"
mariadb -u "$(whoami)" -e "CREATE USER IF NOT EXISTS 'kb_local'@'127.0.0.1' IDENTIFIED BY '${KB_DB_PASS}'; ALTER USER 'kb_local'@'127.0.0.1' IDENTIFIED BY '${KB_DB_PASS}'; GRANT ALL PRIVILEGES ON kaajbondhu_db.* TO 'kb_local'@'127.0.0.1'; FLUSH PRIVILEGES;"
```

Optional fictional demo fixture, only in this disposable local database:

```sh
mariadb -u "$(whoami)" kaajbondhu_db < database/demo-data.sql
```

Do not paste a production password into Termux, shell history, chat, or this file. The generated local password is in the shell environment for the current Termux session; regenerate it and rerun the user-grant command if needed after restarting the shell.

### 5. Start the PHP app bound to the phone only

In the same Termux shell, from the repository root:

```sh
cd "$HOME/KaajBondhu"
export KB_DB_HOST=127.0.0.1
export KB_DB_NAME=kaajbondhu_db
export KB_DB_USER=kb_local
php -S 127.0.0.1:8080 router.php
```

Leave this command running. On the **same Android phone**, open Chrome/Chromium and visit:

```text
http://127.0.0.1:8080
```

Stop PHP with `Ctrl+C` in Termux when finished. The server is intentionally bound to loopback; do not change it to `0.0.0.0` or expose it to the internet for this test. Android may pause Termux in the background; keep Termux active while testing.

## Manual tester checklist

Record the phone model, Android version, browser name/version (Chrome exposes this at `chrome://version`), viewport/orientation, and the exact project revision tested. Then check:

- Home page loads; CSS/images and links work.
- Search with empty and matching terms; try manual locality/PIN filters.
- Worker details and the no-results state.
- Registration/login/logout and basic forms using fake local details only.
- Responsive behavior at narrow phone width, portrait and landscape; note horizontal overflow and clipped controls.
- Browser Console/remote debugging errors if available; capture sanitized screenshots and error text.
- Protected paths do not leak config/schema (the app router returns 403 for protected paths).
- If demo fixtures are enabled, confirm the visible demo labeling; do not present fictional profiles as real workers.

This manual smoke checklist does not replace PHP lint, automated tests, security review, load/performance tests, or testing on multiple real devices. Do not claim a check passed if it was not attempted. Note which step failed and its exact error.

## Owner setup gate before any application code

Before proposing or changing application code, the next chat must first state the required setup and record the answers/status here. Do not treat setup instructions, a test request, or a phase prompt as authorization to implement. Wait for the owner's explicit approval of a defined coding task/phase.

### Tester environment setup to confirm

- [x] App source on the phone is pinned to base commit `a23298721ba1c2d9f4f7c93cb549ffda913436a0` (same PHP/JS/CSS/SQL as active branch at time checked); current branch docs are not published with this clone.
- [x] Termux PHP 8.5.13 is installed and `pdo_mysql` is present; `PDO`, `curl`, `fileinfo`, and `mbstring` were also confirmed.
- [x] Termux MariaDB starts; `database/schema.sql` imports successfully; a disposable local DB account passed the PHP PDO connection check.
- [x] User reports localhost works and server logs show a successful request to `/find-worker.php` plus HTTP 200 for CSS, JavaScript, and hero SVG assets. Screenshots are named Samsung Browser; exact browser/device version and viewport still need recording.
- [ ] Demo data import has been attempted, but its completion/count was not included in the latest output. Confirm fictional rows locally before relying on demo search results; no real data/key should be entered.
- [ ] Record Android/browser versions and exercise form/search/result flows with pass/fail notes.

### Product and implementation decisions to reconfirm before a coding phase

- [ ] Owner approves a specific roadmap phase and its acceptance criteria; no feature work starts from this setup note alone.
- [ ] No monetization or analytics.
- [ ] English, Bengali, and Hindi support remains required.
- [ ] The site must work on desktop and phones; keep effects light and motion respectful of reduced-motion settings.
- [ ] Exact launch geography remains open; nearby search must remain optional with a manual locality fallback.
- [ ] The owner confirms data/privacy assumptions and the test fixture/data policy before any public deployment or real user data.

Before coding, the assistant must tell the owner: (1) which setup items are still missing, (2) the exact files/scope to change, (3) the test plan and what cannot be tested in the current environment, and (4) any unresolved decision. Record the owner's approval and decisions here before implementation. No production credentials should be placed in this file or shared in chat.

## Suggested next-chat update

After running tests, append a dated note below with the Android/browser versions, the tested commit or snapshot, commands that actually succeeded, page flows attempted, results, and sanitized error messages. Never add real passwords, API keys, phone numbers, or private user data.

### Test-run log

- **2026-12-16 — Termux environment setup (user-reported):** `pkg update -y && pkg upgrade -y` completed; selected mirror responded. `pkg install php mariadb git -y` installed PHP `8.5.13-1` and MariaDB `2:13.1.2-2`; Git was already installed. MariaDB initialized its system tables. PHP `8.5.13` and modules `curl`, `fileinfo`, `mbstring`, `PDO`, and `pdo_mysql` were confirmed. MariaDB was started with `mariadbd-safe`; `mariadb-admin --wait=10 ping` returned `mysqld is alive` and a local version query returned `13.1.2-MariaDB`. Do not reinitialize the data directory or start a second daemon.
- **2026-12-16 — pinned source clone (user-reported):** cloned `https://github.com/Subhankar577/KaajBondhu.git`, detached checkout succeeded at `a23298721ba1c2d9f4f7c93cb549ffda913436a0`, and `git rev-parse HEAD` matched exactly.
- **2026-12-16 — schema import attempt (user-reported, failed):** `mariadb -u "$(whoami)" < database/schema.sql` failed at schema line 7 with `ERROR 1044 (42000): Access denied for user ''@'localhost' to database 'kaajbondhu_db'`. `SHOW TABLES` with the same account also failed.
- **2026-12-16 — local root account and schema (user-reported, success):** `whoami` and `id` returned Termux user `u0_a460`; explicit `mariadb -u root -e "SELECT USER(), CURRENT_USER();"` succeeded as `root@localhost`. The schema import then completed with no error using `mariadb -u root < database/schema.sql`; `SHOW TABLES` listed 12 app tables. The schema is now installed in the local `kaajbondhu_db` database.
- **2026-12-16 — PHP database connection (user-reported, success):** created `kb_local` for `127.0.0.1`, exported local DB settings, and PHP printed `PDO connection OK` for the `kaajbondhu_db` DSN.
- **2026-12-16 — local web smoke check (user-reported, partial success):** `php -S 127.0.0.1:8080 router.php` started under PHP 8.5.13. User reported “Localhost working.” Server log showed `GET /find-worker.php` returning HTTP 200, plus HTTP 200 for `style.css`, `responsive.css`, `hero-illustration.svg`, `main.js`, and `worker-search.js`; no server errors appeared in the excerpt. The server was stopped with Ctrl+C after these requests.
- **2026-12-16 — demo data, search, and UI references (user-reported, partial success):** user confirmed demo-worker count is 6 and reports worker search works. They judge the full UI “very poor.” Six page PDFs and seven Samsung Browser screenshots have now been supplied and uploaded to the Drive folder linked in `docs/UI_REFERENCE_INVENTORY.md`. This remains a usability observation, not a measured audit; exact browser/device version, viewport, and detailed defect priorities have not yet been recorded.
- **2026-12-16 — Phase 1 implemented & static/fixture QA (Arena workspace `arena/42d1b0bf-kaajbondhu`, uncommitted):** 12 Phase 1 files updated (`assets/css/{style,responsive}.css`, `assets/js/{main,worker-search}.js`, `assets/images/hero-illustration.svg`, `includes/{header,navbar,footer,worker-card}.php`, `index.php`, `find-worker.php`, `worker-details.php`). Verified via `node --check`, Python template hygiene, contrast math, Chromium 158 + Axe Core 4.14.1 static fixtures (0 overflow across 7 viewports + 320 px Bengali/Hindi, 0 axe violations, 0 `<44 px` targets, Escape focus return, reduced-motion, 6/6 mocked JS tests), and `390×844` / `1366×768` screenshots. See `docs/phases/01-ui-foundation.md`.
- **Still pending:** copy/sync the 12 Phase 1 files to Termux and run `php -l` + live PHP 8.5 / MariaDB smoke test (`index.php`, `find-worker.php` SSR + live AJAX + `<details>` filters, `worker-details.php` + `#contact`/`#report` POST redirects); record Android/Samsung Browser version, viewport, and forced-dark-mode setting; test remaining Phase 1.5 routes once approved.
