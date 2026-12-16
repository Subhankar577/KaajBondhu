// KaajBondhu visual QA harness: screenshots + overflow + console + axe at phone/desktop.
import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';
import fs from 'fs';
import path from 'path';

const BASE = process.env.KB_BASE || 'http://127.0.0.1:8080';
const OUT = process.argv[2] || '/tmp/kb-qa/shots/before';
const ONLY = process.env.KB_ROUTES ? process.env.KB_ROUTES.split(',') : null;
const LOCALE = process.env.KB_LOCALE || ''; // phase 8: en (default) | bn | hi — sets kb_locale cookie for axe × locale
const LOGINS = { user: ['9000000001', 'Demo@1234'], worker: ['9000000002', 'Demo@1234'], admin: ['9000000099', 'Admin@1234'] };

const ROUTES = [
  ['home', '/index.php'],
  ['find', '/find-worker.php'],
  ['worker-details', '/worker-details.php?id=9001'],
  ['ai', '/ai-assistant.php'],
  ['about', '/about.php'],
  ['login', '/login.php'],
  ['register', '/register.php'],
  ['become', '/become-worker.php'],
  ['contact', '/contact.php'],
  ['privacy', '/privacy-policy.php'],
  ['terms', '/terms.php'],
  ['notfound', '/no-such-page'],
  ['user-dashboard', '/user/dashboard.php', 'user'],
  ['user-saved', '/user/saved-workers.php', 'user'],
  ['user-history', '/user/history.php', 'user'],
  ['user-profile', '/user/profile.php', 'user'],
  ['user-contacts', '/user/contact-history.php', 'user'],
  ['user-requests', '/user/requests.php', 'user'],
  ['user-req-detail', '/user/request-detail.php?id=9001', 'user'],
  ['worker-dashboard', '/worker/dashboard.php', 'worker'],
  ['worker-requests', '/worker/requests.php', 'worker'],
  ['worker-req-detail', '/worker/request-detail.php?id=9001', 'worker'],
  ['worker-services', '/worker/my-services.php', 'worker'],
  ['worker-avail', '/worker/availability.php', 'worker'],
  ['worker-contacts', '/worker/contact-requests.php', 'worker'],
  ['worker-profile', '/worker/profile.php', 'worker'],
  ['admin-dashboard', '/admin/dashboard.php', 'admin'],
  ['admin-workers', '/admin/workers.php', 'admin'],
  ['admin-users', '/admin/users.php', 'admin'],
  ['admin-reports', '/admin/reports.php', 'admin'],
  ['admin-settings', '/admin/settings.php', 'admin'],
  ['admin-cats', '/admin/categories.php', 'admin'],
  ['admin-logs', '/admin/admin-logs.php', 'admin'],
  ['admin-requests', '/admin/requests.php', 'admin'],
];

const axeSource = fs.readFileSync('/tmp/kb-qa/node_modules/axe-core/axe.min.js', 'utf8');
fs.mkdirSync(OUT, { recursive: true });

const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
const report = [];

async function loginPage(ctx, role) {
  const [ident, pass] = LOGINS[role];
  for (let attempt = 0; attempt < 3; attempt++) {
    const p = await ctx.newPage();
    try {
      await p.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
      await p.waitForSelector('#login_id', { state: 'visible', timeout: 15000 });
      await p.fill('#login_id', ident);
      await p.fill('#login_pw', pass);
      await Promise.all([
        p.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => {}),
        p.click('button[type="submit"]'),
      ]);
      const ok = !p.url().includes('login');
      const u = p.url();
      await p.close();
      if (ok) return;
      console.log('LOGIN attempt', attempt, 'failed, url=', u);
    } catch (e) {
      console.log('LOGIN attempt', attempt, 'error:', String(e).slice(0, 120));
      await p.close().catch(() => {});
    }
    await new Promise(r => setTimeout(r, 2500));
  }
  console.log('LOGIN FAILED for role', role);
}

for (const [name, route, role] of ROUTES) {
  if (ONLY && !ONLY.includes(name)) continue;
  for (const [vp, w, h] of [['mobile', 390, 844], ['desktop', 1440, 900]]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 2, ignoreHTTPSErrors: true });
    if (LOCALE) await ctx.addCookies([{ name: 'kb_locale', value: LOCALE, url: BASE }]);
    if (role) { try { await loginPage(ctx, role); } catch (e) { console.log('loginPage threw:', String(e).slice(0, 120)); } }
    const page = await ctx.newPage();
    const consoleErrs = [];
    page.on('console', m => { if (m.type() === 'error') consoleErrs.push(m.text().slice(0, 200)); });
    page.on('pageerror', e => consoleErrs.push('PAGEERROR: ' + String(e).slice(0, 200)));
    let status = 0;
    for (let attempt = 0; attempt < 4 && status === 0; attempt++) {
      try {
        const resp = await page.goto(BASE + route, { waitUntil: 'networkidle', timeout: 30000 });
        status = resp ? resp.status() : 0;
      } catch (e) {
        consoleErrs.push('NAV attempt ' + attempt + ': ' + String(e).slice(0, 120));
        await page.waitForTimeout(2000);
      }
    }
    if (status === 0) consoleErrs.push('NAV failed after retries');
    await page.waitForTimeout(250);
    const metrics = await page.evaluate(() => ({
      overflow: Math.max(0, document.documentElement.scrollWidth - document.documentElement.clientWidth),
      title: document.title,
      h1: (document.querySelector('h1') || {}).textContent?.trim().slice(0, 80) || '',
    }));
    await page.addScriptTag({ content: axeSource });
    let axe = { violations: [] };
    try {
      axe = await page.evaluate(async () => {
        const r = await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] });
        return { violations: r.violations.map(v => ({ id: v.id, impact: v.impact, n: v.nodes.length })) };
      });
    } catch (e) { axe = { violations: [{ id: 'axe-failed', impact: 'critical', n: 1 }] }; }
    await page.screenshot({ path: path.join(OUT, `${name}-${vp}.png`), fullPage: true });
    report.push({ name, vp, status, ...metrics, overflow: metrics.overflow, consoleErrs, axe: axe.violations });
    await ctx.close();
  }
}

// touch-target + a11y spot checks on home mobile
await browser.close();
fs.writeFileSync(path.join(OUT, 'report.json'), JSON.stringify(report, null, 1));
const bad = report.filter(r => r.status >= 400 || r.overflow > 0 || r.consoleErrs.length || r.axe.length);
console.log(`routes screenshotted: ${report.length}, problem entries: ${bad.length}`);
for (const b of bad) console.log(JSON.stringify(b));
console.log('report ->', path.join(OUT, 'report.json'));
