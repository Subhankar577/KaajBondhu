import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';

const BASE = process.env.KB_BASE || 'http://127.0.0.1:8080';
const ROUTES = {
  admin: ['/admin/dashboard.php', '/admin/workers.php', '/admin/users.php', '/admin/reports.php', '/admin/settings.php', '/admin/categories.php', '/admin/admin-logs.php', '/admin/requests.php'],
  user: ['/user/dashboard.php', '/user/saved-workers.php', '/user/history.php', '/user/profile.php', '/user/contact-history.php', '/user/requests.php', '/user/request-detail.php?id=9001'],
  worker: ['/worker/dashboard.php', '/worker/availability.php', '/worker/profile.php', '/worker/my-services.php', '/worker/contact-requests.php', '/worker/requests.php', '/worker/request-detail.php?id=9001'],
};
const CREDS = { user: ['9000000001', 'Demo@1234'], worker: ['9000000002', 'Demo@1234'], admin: ['9000000099', 'Admin@1234'] };
const PUBLIC = ['/index.php', '/find-worker.php', '/about.php', '/contact.php', '/login.php', '/register.php', '/become-worker.php', '/ai-assistant.php'];

const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await ctx.newPage();

async function nav(url) {
  let last;
  for (let i = 0; i < 4; i++) {
    try { await page.goto(BASE + url, { waitUntil: 'domcontentloaded', timeout: 20000 }); return; }
    catch (e) { last = e; await page.waitForTimeout(700 * (i + 1)); }
  }
  throw last;
}
async function loginAs(role) {
  await nav('/logout.php');
  await nav('/login.php');
  await page.waitForSelector('#login_id', { timeout: 10000 });
  await page.fill('#login_id', CREDS[role][0]);
  await page.fill('#login_pw', CREDS[role][1]);
  await Promise.all([page.waitForURL(u => !u.pathname.includes('login'), { timeout: 20000 }).catch(() => {}), page.click('button[type=submit]')]);
  await page.waitForTimeout(300);
}
async function classify() {
  const title = await page.title();
  const url = page.url();
  if (/Unauthorized Access/i.test(title)) return 'deny-403';
  if (/login\.php/.test(url) || /Log In to KaajBondhu/i.test(title)) return 'deny-login';
  return 'allow';
}

let fails = 0, total = 0;
function expect(label, got, want) {
  total++;
  const okk = got === want;
  if (!okk) fails++;
  console.log(`${okk ? 'PASS' : 'FAIL'} | ${label} | got=${got} want=${want}`);
}

// --- guest ---
for (const r of [...ROUTES.admin, ...ROUTES.user, ...ROUTES.worker]) {
  await nav(r);
  expect(`guest ${r}`, await classify(), 'deny-login');
}
for (const r of PUBLIC) {
  await nav(r);
  if (r === '/login.php') {
    // the login page itself is public when visited directly (no redirect ?next=)
    const direct = /login\.php/.test(page.url()) && !/login\.php\?next=/.test(page.url());
    expect(`guest ${r}`, direct ? 'allow' : await classify(), 'allow');
  } else {
    expect(`guest ${r}`, await classify(), 'allow');
  }
}

// --- each logged-in role ---
for (const role of ['user', 'worker', 'admin']) {
  await loginAs(role);
  for (const [area, routes] of Object.entries(ROUTES)) {
    const want = area === role ? 'allow' : 'deny-403';
    for (const r of routes) {
      await nav(r);
      expect(`${role} ${r}`, await classify(), want);
    }
  }
}

// --- next-redirect behaviour ---
await loginAs('user');
await nav('/user/dashboard.php');
expect('user stays on user dashboard', /user\/dashboard/.test(page.url()) ? 'allow' : 'deny', 'allow');
// guest visiting protected page gets ?next=, login carries it through
await ctx.clearCookies();
await nav('/user/history.php');
const loginUrl = page.url();
expect('guest redirect carries next', /login\.php\?next=/.test(loginUrl) ? 'allow' : 'deny', 'allow');
await page.waitForSelector('#login_id');
await page.fill('#login_id', CREDS.user[0]);
await page.fill('#login_pw', CREDS.user[1]);
await Promise.all([page.waitForURL(u => !u.pathname.includes('login'), { timeout: 20000 }).catch(() => {}), page.click('button[type=submit]')]);
await page.waitForTimeout(400);
expect('after login returns to requested page', /user\/history/.test(page.url()) ? 'allow' : 'deny:' + page.url(), 'allow');
// role guard: user cannot use next to reach /admin/
await ctx.clearCookies();
await nav('/admin/dashboard.php');
await page.waitForSelector('#login_id');
await page.fill('#login_id', CREDS.user[0]);
await page.fill('#login_pw', CREDS.user[1]);
await Promise.all([page.waitForURL(u => !u.pathname.includes('login'), { timeout: 20000 }).catch(() => {}), page.click('button[type=submit]')]);
await page.waitForTimeout(500);
const afterRole = await classify();
expect('user next=/admin/ falls back or403s', afterRole === 'allow' && /admin\/dashboard/.test(page.url()) ? 'bounced' : 'safe', 'safe');
// open-redirect rejection: external next ignored
await ctx.clearCookies();
await nav('/login.php?next=https://evil.example.com/x.php');
await page.waitForSelector('#login_id');
await page.fill('#login_id', CREDS.user[0]);
await page.fill('#login_pw', CREDS.user[1]);
await Promise.all([page.waitForURL(u => !u.pathname.includes('login'), { timeout: 20000 }).catch(() => {}), page.click('button[type=submit]')]);
await page.waitForTimeout(500);
expect('external next rejected (no open redirect)', /evil\.example/.test(page.url()) ? 'leak' : 'safe', 'safe');

console.log(`\nTOTAL: ${total}, FAILS: ${fails}`);
await browser.close();
process.exit(fails === 0 ? 0 : 1);
