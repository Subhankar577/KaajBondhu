# Local preview & test runbook (port 8080)

How to run the KaajBondhu site locally with a live preview on **http://127.0.0.1:8080** and reproduce the exact QA checks used for UI phases 01.6–01.10 (harness, axe, overflow, functional flows). The runnable kit lives in [`tools/preview/`](../tools/preview/); this file explains the whole pipeline.

> **Why this setup exists:** the original sandbox had **no system PHP and no MySQL** (apt mirrors blocked), so the stack runs PHP through `@php-wasm/cli` and the database through the app's **opt-in SQLite driver** (`KB_DB_DRIVER=sqlite`). Production code paths (MySQL PDO) are untouched. Browsers are provided by `@sparticuz/chromium` (Playwright browser downloads are blocked here).

## 0. Architecture at a glance

```
repo root (PHP app, router.php = PHP built-in-server router)
   │
   ├─ npx php-wasm-cli -S 0.0.0.0:8080 router.php   ← web server (supervised by serve.sh)
   │      env: KB_DB_DRIVER=sqlite, KB_DB_SQLITE_PATH=/tmp/kb-qa/kb.sqlite
   │
   └─ headless Chromium (playwright-core + @sparticuz/chromium + axe-core)
          launch needs: LD_LIBRARY_PATH=/tmp/al2023/lib  (nss/nspr system libs)
```

- Preview in the Arena UI is proxied at `https://8080-<sandboxId>.e2b.app` (bind `0.0.0.0`, which `serve.sh` does).
- All QA tooling lives **outside** the repo in `/tmp/kb-qa` (kept out of Git on purpose); the reusable scripts are mirrored in `tools/preview/`.

## 1. One-time setup

```bash
mkdir -p /tmp/kb-qa && cd /tmp/kb-qa
npm init -y
npm install @php-wasm/cli@3.1.71 playwright-core@1.66.0 @sparticuz/chromium@158.0.1 axe-core@4.14.1
# optional, for realistic font QA (site itself ships no font files):
npm install @expo-google-fonts/inter
```

**Chromium system libs:** `@sparticuz/chromium` needs `libnss3`/`libnspr4` etc. In this sandbox a compatibility set is at `/tmp/al2023/lib` and every browser command is prefixed with:

```bash
export LD_LIBRARY_PATH=/tmp/al2023/lib
```

(If missing on a new machine, install your distro's `libnss3`/`libnspr4` equivalents instead — the rest of the runbook is identical.)

**Optional Inter fonts for QA rendering** (sandbox lacks them by default; without them Chromium falls back to wide DejaVu and label measurements skew):

```bash
sudo mkdir -p /usr/share/fonts/truetype/inter
sudo cp /tmp/kb-qa/node_modules/@expo-google-fonts/inter/{400Regular,500Medium,600SemiBold,700Bold,800ExtraBold}/*.ttf /usr/share/fonts/truetype/inter/
```

## 2. Build the SQLite dev database

```bash
cd /home/user/KaajBondhu
python3 /tmp/kb-qa/convert.py database/schema.sql       /tmp/kb-qa/schema.sqlite.sql
python3 /tmp/kb-qa/convert.py database/demo-data.sql    /tmp/kb-qa/demo.sqlite.sql
# Execute both into /tmp/kb-qa/kb.sqlite (strip "--" comment lines per chunk;
# sqlite3 executescript skips CREATE TABLE when comments precede them).
# Admin seed: database/create-admin.php  → admin id 9100.
```

`convert.py` rewrites MySQL-only syntax (AUTO_INCREMENT, ENUM, ENGINE, `ON DUPLICATE KEY UPDATE`, `CURDATE()` …) to SQLite equivalents. Extra MySQL functions used by queries are shimmed at runtime in `config/database.php` (`CURDATE`, `NOW`, `DATE_ADD`, `FIELD`) — **only** when `KB_DB_DRIVER=sqlite`.

## 3. Start the preview (supervised)

```bash
bash /tmp/kb-qa/serve.sh          # or: bash tools/preview/serve.sh (same script)
# → http://127.0.0.1:8080   (server log: /tmp/kb-qa/server.log)
```

`serve.sh` is a supervisor loop that:
1. refuses to start if another instance already runs (single instance on `:8080`);
2. starts `npx php-wasm-cli -S 0.0.0.0:8080 router.php` with `KB_DB_DRIVER=sqlite`;
3. **health-checks `/index.php` every 6s** and kills+restarts a wedged server after 2 failed checks;
4. writes server output to `server.log` (never to stdout — a full pipe backpressure once froze the watchdog).

**Operational tips learned the hard way:**
- php-wasm occasionally drops a connection under rapid parallel loads (`ERR_EMPTY_RESPONSE`) — it self-recovers; harnesses retry navigations. If the whole server wedges, the watchdog restarts it within ~15s.
- Do **not** `pkill -f serve.sh` from a shell whose own command line contains that string — you will kill your own shell. Kill by explicit PID.
- The login form field names are `identifier`, `password`, `csrf_token` (not `login_id`/`login_pw` — those are element *ids*).

## 4. Test accounts (seeded dev DB)

| Role   | Login (mobile) | Password     | Notes                    |
|--------|----------------|--------------|--------------------------|
| User   | `9000000001`   | `Demo@1234`  | user id 9001             |
| Worker | `9000000002`   | `Demo@1234`  | worker row id 9001       |
| Admin  | `9000000099`   | `Admin@1234` | admin id 9100            |

## 5. QA harnesses (`tools/preview/`)

All commands run from the QA dir (`cd /tmp/kb-qa`, scripts mirrored in `tools/preview/`) with:

```bash
export LD_LIBRARY_PATH=/tmp/al2023/lib
export KB_BASE=http://127.0.0.1:8080
```

| Script | What it does | Usage |
|---|---|---|
| `shoot.mjs` | **Full regression harness**: 34 routes (incl. phase-5 request pages) × mobile 390 + desktop 1440 → 68 report entries → per check: HTTP status, horizontal overflow, console errors, page title/h1, **full axe-core WCAG 2.1 AA**, role logins (hardened 3-attempt), full-page PNGs | `node shoot.mjs /tmp/kb-qa/shots/<out>` → `report.json` |
| `functional.mjs` | **63 end-to-end flows**: 25 core (3-role login, wrong password, wrong-role denials, search + filters + mobile bottom sheet, AI honest-reply, user + worker registration, availability write, profile save, save/unsave, `request_only` privacy, demo labels, admin approve → verified, report transition) **+ 38 phase-5 lifecycle** (create/dedupe/validation/CSRF/guest/role denials, accept with availability-override + logged override event, one-reply 409, start → completion confirm → resident confirm, decline enum + privacy, ownership 404, lazy expiry + system event, draft flow, timeline UI, phone-hides, admin read-only) | `node functional.mjs` → `PASS/FAIL` list, exit 0 = all green |
| `widths.mjs` | Overflow sweep: 8 public pages × **360/430/768/1024** | `node widths.mjs` → `ALL WIDTHS CLEAN` |
| `ctacheck.mjs` | Homepage detail metrics at 360/390/430: hero CTA same-row, bottom-tab label overflow, category label word-break, page overflow | `node ctacheck.mjs` |
| `one.mjs` | Single-page screenshot + status/overflow/console JSON | `node one.mjs /index.php out.png 390 844` |
| `axe-final.mjs` | Focused axe re-check of the admin shell (logs in as admin first) | `node axe-final.mjs` |
| `roles.mjs` | **Phase-02 permission matrix**: every admin/user/worker route × guest/user/worker/admin (server-side, real HTTP) + redirect-back behaviors (`next` carry-through, role-guard fallback, open-redirect rejection) → 101 checks (incl. phase-5 request pages) | `node roles.mjs` → `101/101 PASS, FAILS: 0` |
| `supply.mjs` | **Phase-3 supply suite**: migration up/up/down idempotency + demo safety (SQLite seam), services/areas API CRUD round-trips, permission/CSRF denials (401/403/419/422), primary sync, public chips + "Serves" labels, privacy greps (no lat/long), stale-schedule banner, empty-availability state → 39 checks | `node supply.mjs` → `39/39 PASS, FAILS: 0` |
| `discovery.mjs` | **Phase-4 search suite**: migration 002 up/up/down, sort allowlist + monotonicity + full-pagination sweep, fixed-enum reason predicates, geo 4 browser cases (allow/deny/timeout/unsupported) with URL/body/DB/history privacy greps, p95 timing + EXPLAIN + **migration 003 up/up/down + schema parity** → 56 checks (needs `LD_LIBRARY_PATH`) | `node discovery.mjs` → `56/56 PASS, FAILS: 0` |
| `trust.mjs` | **Phase-6 trust suite**: migration 004 up/down/parity (SQLite seam), report lifecycle (enum/receipt/legacy/guest/CSRF/daily-limit 429), reporter-privacy greps, verification who/when/note + recheck queue, moderation warn/reject/hide/dismiss with audit snapshots + demo guard, permission sweep (admin mutations by non-admins → 403/login, zero audit rows), settings re-auth, demo default-hide toggle → 53 checks (needs `LD_LIBRARY_PATH`) | `node trust.mjs` → `53/53 PASS, FAILS: 0` |
| `aifixtures.mjs` | **Phase-7 Gemini fixture suite** (fully offline): starts its own :9099 stub mimicking `generateContent`; needs main preview :8080 (no key) **plus** fixture preview :8081 (`GEMINI_API_KEY=fixture-key-123 KB_AI_PROVIDER=gemini KB_AI_ENDPOINT='http://127.0.0.1:9099/v1beta/models/{model}:generateContent' KB_AI_TIMEOUT=3 KB_AI_RATE_DAY=3`, `session.save_path=/tmp/kb-qa/sess-ai`, log → `/tmp/kb-qa/server-ai.log`) → 43 checks: success/bad-JSON/blocked/hallucinated-slug/schema-violation/oversized/429/500/timeout/no-key/day-cap/injection/privacy | `node aifixtures.mjs` → `43/43 PASS, FAILS: 0` |
| `convert.py` | MySQL → SQLite SQL converter (see §2) | `python3 convert.py in.sql out.sql` |

**Green-bar definition (used for phase sign-off):**
- `shoot.mjs`: 0 bad statuses (404 page only where intended), 0 unexpected login redirects, **0 overflow, 0 axe violations**, 0 console errors (except the expected 404 asset on the notfound route),
- `functional.mjs`: `TOTAL: 63, FAILS: 0`,
- `widths.mjs`: `ALL WIDTHS CLEAN`,
- `ctacheck.mjs`: `sameRow:true`, `brokenLabels:[]`, `tabOverflow:[]`, `overflow:0` at every width.

**Targeted runs:** `KB_ROUTES=home,find,ai node shoot.mjs …` restricts the route set.

## 6. Where results live

- Reports + screenshots: `/tmp/kb-qa/shots/<run-name>/report.json` + `*.png` (final green run: `shots/final2/`).
- Phase evidence and interpretation: delivery records at the bottom of each `docs/phases/01.*.md`.
- Server log: `/tmp/kb-qa/server.log`.

## 7. Not covered by this runbook

- **Real MySQL/production hosting** — untested here (accepted sandbox limitation; MySQL path unchanged and lint-clean).
- **Live Gemini answers** — needs `GEMINI_API_KEY` (or `KB_AI_API_KEY`) in `config/ai-config.php`; without it the app honestly shows its config notice and uses the deterministic safety fallback (tested). Offline verification runs via `aifixtures.mjs` against a local :9099 stub (see kit table) — the sandbox cannot reach `generativelanguage.googleapis.com`, so the owner's live smoke runs on staging.
- Playwright's own browser download (blocked) — always use `@sparticuz/chromium.executablePath()`.
