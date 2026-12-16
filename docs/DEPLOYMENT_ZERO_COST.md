# Zero-cost deployment plan — KaajBondhu prototype

**Checked:** 2026-12-16. This is a plan, not a deployment. No account, domain, DNS, database, or production action was taken. Free-plan limits change; re-check provider terms immediately before signup.

## Short answer

A **public demo** can plausibly be hosted at $0 using a free PHP/MySQL shared host and its free subdomain. For this existing PHP + MySQL app, **InfinityFree is the simplest candidate to test first** because its public plan currently advertises PHP 8.4, MySQL 8, a free subdomain, SSL, no site ads, no credit card and no expiry. That makes it a candidate for a fictional-data demo—not a production recommendation. [InfinityFree plan](https://www.infinityfree.com/) [1]

For a real service with real worker/customer data, uploaded images, requests or personal details, “free” hosting is not a substitute for verified backups, support, uptime, security controls and a tested recovery plan. Start with fake demo records only. Never publish real personal data until the owner has approved the data policy and the host has been reviewed.

## Why the obvious hosts are not equivalent

| Host/path | Fit for this app | Important caveat |
|---|---|---|
| **InfinityFree free shared hosting** | Closest match to current PHP + MySQL + `.htaccess` structure; free subdomain and SSL are advertised. PHP scripts on the account can access the account’s MySQL database; external direct DB connections are not allowed, which is normal for this architecture. [1][2] | It is a free community-supported tier, not a production SLA. Its forum docs say the free tier has a 50,000-request-per-day hit limit and no provider-managed backups; manually keep database/file backups. Verify current limits and extensions before relying on it. [3][4] |
| **Alwaysdata Free** | PHP and MariaDB/MySQL are offered, with an `alwaysdata.net` site address and 1 GB disk / 256 MB RAM / ¼ CPU / 3 days of backups according to its current offer. [5] | Its help docs say accounts without a payment card/payment may run in a restricted mode; it may not satisfy a strict no-card/no-payment requirement. [6] |
| **Render Free** | Good for limited previews in supported runtimes, not a straightforward deployment of the current PHP/MySQL shared-hosting app. | Official docs explicitly say free instances are not for production; web services sleep after 15 minutes, use ephemeral filesystems, and free Postgres expires after 30 days. This is unsuitable for durable worker records/uploads without migration and a paid plan. [7] |
| **GitHub Pages** | Good for a separate static project page or documentation site only. | It publishes static files; it does not execute this app’s PHP or connect it to MySQL. [8] |
| **Vercel** | Not the recommended first deployment for this repository. | PHP is shown via a community runtime, not a first-party PHP runtime; the current app would also need a supported persistent database/upload arrangement and likely routing/deployment changes. [9] |

## Recommended $0 path: demo only

### 0. Decide what “live” means

- **Public demo:** fake, non-contactable workers; no real customer/worker records; demonstrate page flows and responsive UI. $0 subdomain is reasonable for a school/project showcase, subject to host limits.
- **Real service:** real identities, contact details, requests, photos, location and worker availability. Do not use a free demo host as the default. Revisit hosting, backups, privacy, security, support and costs before collecting real data.

### 1. Prepare the repository safely

- First review `docs/PRODUCT_AUDIT.md`: `config/database.php` and `config/ai-config.php` are tracked in Git. Placeholder markers were found, but actual credential safety was not verified. Inspect privately; if a real secret ever entered Git history, rotate it before deployment.
- Do not upload `.git/`, local logs, private config copies, secrets, personal data or local scratch files.
- Keep a server-only database configuration file outside version control where the host permits; otherwise protect the config directory with verified server rules and ensure no direct request can read PHP/config source. Never assume `.htaccess` works—test the actual host.
- Use fictional demo records only, leave AI unconfigured unless an approved key and safe outbound API access have been verified, and keep the app’s honest “AI unavailable” fallback.
- Review the current README’s PHP version/extensions requirements against the provider’s actual PHP selector. Confirm `pdo_mysql`, `mbstring`, `curl`, `fileinfo` and `.htaccess`/rewrite support; do not assume them.

### 2. Create a free host and address (owner action)

- Create an account directly on the selected provider. Never share credentials in chat or put them in the repository.
- Choose a free provider subdomain; a custom domain is not free unless already owned. Do not buy a domain or change DNS as part of this plan.
- Enable the provider’s SSL/HTTPS feature and force HTTPS only after the certificate is active.
- Confirm the provider terms allow this kind of worker marketplace/demo and outbound HTTPS needed by any optional AI call.

### 3. Create and import the database

- Create a new MySQL database and database user in the host control panel; use the exact database hostname/name/user shown by the host.
- Import `database/schema.sql` using phpMyAdmin/host-supported method. Follow the repository README’s note about removing `CREATE DATABASE` / `USE` statements when the host preselects a database.
- If only demonstrating the UI, import `database/demo-data.sql` only after confirming it contains fictional, non-contactable profiles, then enable the clearly labeled demo mode. Never use demo data as evidence of real supply.
- Set strong unique database credentials outside Git. Test one connection through the deployed PHP application; external MySQL Workbench connections are not required and may be blocked by design. [2]

### 4. Upload the application

- Upload the application contents into the provider’s web root using its supported FTP/file manager. Do not upload the repository’s `.git` folder, secrets or real data.
- Keep required `.htaccess` protections and test them after upload. Do not upload `router.php` as a production entry point; it is for the PHP built-in server.
- Confirm the app base URL and PHP version/extensions; use the host’s database endpoint, not `localhost` unless the provider explicitly specifies it.
- Configure upload and log directories conservatively. Do not enable real personal-photo uploads until access control, file retention and cleanup are verified.

### 5. Smoke test before sharing

- Open the HTTPS URL in a private/incognito browser and check home, search, profiles, register/login, worker dashboard, contact flow, AI-disabled fallback, error page and logout.
- Confirm `config/`, `database/`, `includes/`, logs, SQL files and private uploads cannot be read directly over HTTP. Confirm HTTPS works and no PHP warnings or database credentials appear in page source/errors.
- Test at phone and desktop widths; verify manual search, keyboard navigation, language status, reduced motion and forms. Run the real PHP checks and browser tests in an environment where PHP and Chromium are available.
- Verify demo-mode banner and that demo profiles cannot be contacted as real providers.
- Download and store your own database/file backups in a private location. InfinityFree’s docs state backups are the account owner’s responsibility. [4]
- Share it explicitly as a **prototype/demo**, not a production service or an endorsement/guarantee of workers.

## Known risks of the $0 demo path

- The provider can change limits or suspend accounts; free tiers do not promise the support and durability needed for a real marketplace.
- InfinityFree counts asset/script requests as “hits”; unnecessary files/requests can consume its daily cap. Keep the pages light and measure. [3]
- Free shared hosting may have resource/extension/outbound-request restrictions. Test AI cURL/API calls, uploads, session behavior, `mod_rewrite`, cron/email needs and database import before depending on them.
- Provider backups may be absent or short-lived; schedule manual exports and test a restore.
- A free subdomain is not a permanent brand asset. A custom domain, paid host, paid AI usage or paid email is a separate money gate.
- No host’s free label means the owner has no security/privacy responsibility.

## Current blockers before any deployment

1. PHP is not installed in the current workspace; code lint and local app startup are unverified.
2. No PHP-capable test/branch preview or database is verified.
3. Config files are tracked; credential status must be checked privately.
4. README setup claims and extensions must be checked on the selected host.
5. The app is an early prototype; current UI, auth, AI, privacy and workflows have not passed end-to-end testing.

## Sources (provider terms checked 2026-12-16)

1. [InfinityFree plan](https://www.infinityfree.com/) — plan features and no-card/free-subdomain claims; provider marketing, verify at signup.
2. [InfinityFree: How to connect with MySQL](https://forum.infinityfree.com/docs?topic=49340) and [external DB access limits](https://forum.infinityfree.com/docs?topic=49339).
3. [InfinityFree forum: fair-use hit limit](https://forum.infinityfree.com/t/what-does-the-hits-limit-mean/49330) — support documentation; one page view can make multiple hits; limits may change.
4. [InfinityFree forum: backups](https://forum.infinityfree.com/docs?category=16&search=backup&topic=49304) — owner is responsible for regular backups.
5. [Alwaysdata offers](https://www.alwaysdata.com/en/offers/) — Free plan resources and address.
6. [Alwaysdata restricted mode](https://help.alwaysdata.com/en/docs/admin-billing/profile/restricted-mode/) — payment-card/payment status can affect free-account restrictions.
7. [Render free services](https://render.com/docs/free) — free-service limitations and explicit non-production note.
8. [GitHub Pages](https://pages.github.com/) — static site publishing model.
9. [Vercel runtimes](https://vercel.com/docs/functions/runtimes) and [Vercel PHP community runtime](https://github.com/vercel-community/php) — PHP runtime status.
