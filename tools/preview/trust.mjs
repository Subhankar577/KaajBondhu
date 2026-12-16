import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';
import { spawnSync } from 'node:child_process';

const BASE = process.env.KB_BASE || 'http://127.0.0.1:8080';
const REPO = '/home/user/KaajBondhu';
const DB = '/tmp/kb-qa/kb.sqlite';

let pass = 0, fail = 0;
function check(name, cond, extra = '') {
  if (cond) { pass++; console.log(`PASS  ${name}`); }
  else { fail++; console.log(`FAIL  ${name} :: ${extra}`); }
}
function py(code) {
  const r = spawnSync('python3', ['-c', code], { encoding: 'utf8' });
  if (r.status !== 0) throw new Error('python failed: ' + (r.stderr || '') + ' :: ' + code.slice(0, 200));
  return (r.stdout || '').trim();
}
function sqlOne(q) { return py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(DB)}); print(c.execute(${JSON.stringify(q)}).fetchone())`); }
function sqlRun(q) { py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(DB)}); c.execute(${JSON.stringify(q)}); c.commit()`); }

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
async function loginAs(ident, pwv) {
  await nav('/logout.php');
  await nav('/login.php');
  await page.waitForSelector('#login_id', { timeout: 10000 });
  await page.fill('#login_id', ident);
  await page.fill('#login_pw', pwv);
  await Promise.all([page.waitForURL(u => !u.pathname.includes('login'), { timeout: 20000 }).catch(() => {}), page.click('button[type=submit]')]);
  await page.waitForTimeout(250);
}
// Same-origin POST with explicit form content-type (string bodies default to text/plain!).
// redirect:'follow' — 'manual' yields an opaque status-0 response in Chromium, so we
// read the FINAL url instead (login landing = denied, page landing = accepted).
async function post(path, fields, opts = {}) {
  return await page.evaluate(async ({ path, fields, skipCsrf, asText }) => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const csrf = meta ? meta.content : '';
    const headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
    if (!skipCsrf) headers['X-CSRF-Token'] = csrf;
    const fd = new URLSearchParams();
    Object.entries(fields || {}).forEach(([k, v]) => fd.set(k, v));
    if (!skipCsrf) fd.set('csrf_token', csrf);
    let r = null;
    for (let i = 0; i < 3 && !r; i++) {
      try { r = await fetch(path, { method: 'POST', headers, body: fd.toString(), redirect: 'follow' }); }
      catch (e) { await new Promise(res => setTimeout(res, 500)); }
    }
    if (!r) return { status: 0, json: null, url: '', text: '' };
    let json = null; let text = '';
    try { if (asText) text = await r.text(); else json = await r.json(); } catch (e) { /* mixed */ }
    if (!asText && !json) { try { text = await r.clone().text(); } catch (e) { /* */ } }
    return { status: r.status, json, url: r.url, text };
  }, { path, fields, skipCsrf: !!opts.skipCsrf, asText: !!opts.asText });
}
async function get(path, opts = {}) {
  return await page.evaluate(async ({ path, asText }) => {
    let r = null;
    for (let i = 0; i < 3 && !r; i++) {
      try { r = await fetch(path, { redirect: 'manual' }); } catch (e) { await new Promise(res => setTimeout(res, 500)); }
    }
    if (!r) return { status: 0, text: '' };
    const text = asText ? await r.text() : '';
    return { status: r.status, location: r.headers.get('location') || '', text };
  }, { path, asText: !!opts.asText });
}

/* ============ A. migration 004 up/down/parity (SQLite seam) ============ */
{
  const out = py(`
import sqlite3, json, shutil, os, subprocess
work = '/tmp/kb-qa/kb_trust_test.sqlite'
shutil.copy('/tmp/kb-qa/kb_pre6.sqlite', work)
mig = os.path.join(${JSON.stringify(REPO)}, 'database/migrations/004_trust_safety.sql')
conv = '/tmp/kb-qa/trust004.sqlite.sql'
subprocess.run(['python3', os.path.join(${JSON.stringify(REPO)}, 'tools/preview/convert.py'), mig, conv],
               check=True, capture_output=True)
sql = open(conv).read()
c = sqlite3.connect(work)
def cols(t):
    return [r[1] for r in c.execute(f'PRAGMA table_info({t})')]
W = ['verified_by', 'verified_at', 'verification_note', 'recheck_flag', 'is_suspended']
R = ['reason_enum', 'first_actioned_at']
L = ['before_json', 'after_json', 'session_ref']
before_w = cols('workers'); before_r = cols('reports'); before_l = cols('admin_logs')
c.executescript(sql)
up_w = cols('workers'); up_r = cols('reports'); up_l = cols('admin_logs')
# parity vs the fresh schema.sql build
fresh = sqlite3.connect('/tmp/kb-qa/kb.sqlite')
par = (up_w == [r[1] for r in fresh.execute('PRAGMA table_info(workers)')]
       and up_r == [r[1] for r in fresh.execute('PRAGMA table_info(reports)')]
       and up_l == [r[1] for r in fresh.execute('PRAGMA table_info(admin_logs)')])
# DOWN: uncomment DROP COLUMN lines from the original migration
orig = open(mig).read()
down = '\\n'.join(l.replace('-- ', '', 1) for l in orig.splitlines() if l.strip().startswith('-- ALTER TABLE'))
c.executescript(down)
after_w = cols('workers'); after_r = cols('reports'); after_l = cols('admin_logs')
# re-UP after DOWN must work (cycle)
c.executescript(sql)
reup_ok = all(x in cols('workers') for x in W)
users = c.execute('SELECT COUNT(*) FROM users').fetchone()[0]
workers = c.execute('SELECT COUNT(*) FROM workers').fetchone()[0]
os.remove(work)
print(json.dumps({
  'added': all(x in up_w for x in W) and all(x in up_r for x in R) and all(x in up_l for x in L),
  'before_clean': not any(x in before_w for x in W),
  'par': par,
  'down_clean': not any(x in after_w for x in W) and not any(x in after_r for x in R) and not any(x in after_l for x in L),
  'reup_ok': reup_ok, 'users': users, 'workers': workers,
}))
`);
  const r = JSON.parse(out);
  check('mig004: up adds all phase-6 columns', r.added, JSON.stringify(r));
  check('mig004: pre-state had none of them', r.before_clean, JSON.stringify(r));
  check('mig004: schema parity with fresh schema.sql build', r.par, JSON.stringify(r));
  check('mig004: down removes only new columns, rows intact', r.down_clean && r.users > 0 && r.workers > 0, JSON.stringify(r));
  check('mig004: re-up after down works', r.reup_ok, JSON.stringify(r));
}

/* ============ B. fixtures: two workers + one reporter via real APIs ============ */
const rand = () => '6' + String(Math.floor(100000000 + Math.random() * 899999999)); // Indian mobiles start 6-9
const W1_MOBILE = rand(), W2_MOBILE = rand(), REP_MOBILE = rand();
const PASS = 'QaTest123!';
async function registerWorker(name, mobile) {
  await nav('/logout.php');
  await nav('/login.php');
  const r = await post('/api/register-worker.php', {
    name, mobile, password: PASS, password_confirm: PASS, category_id: '1',
    village: 'Trust Village', pin_code: '721101', district: 'Paschim Medinipur',
    state: 'West Bengal', experience: '3', daily_wage: '480',
    skills: 'trust testing', description: 'Phase 6 trust & safety fixture worker.',
  });
  return { r, mobile };
}
const w1reg = await registerWorker('Trust Verify Worker', W1_MOBILE);
check('fixture: worker 1 registers', w1reg.r.status === 201 && w1reg.r.json?.success, JSON.stringify(w1reg.r.json || {}).slice(0, 140));
const W1_ID = w1reg.r.json?.data?.worker_id || 0;
const w2reg = await registerWorker('Trust Hidden Worker', W2_MOBILE);
check('fixture: worker 2 registers', w2reg.r.status === 201 && w2reg.r.json?.success, JSON.stringify(w2reg.r.json || {}).slice(0, 140));
const W2_ID = w2reg.r.json?.data?.worker_id || 0;
await nav('/logout.php');
await nav('/login.php');
const repReg = await post('/api/register-user.php', { name: 'Privacy Probe Resident', mobile: REP_MOBILE, password: PASS, password_confirm: PASS });
check('fixture: reporter registers', repReg.status === 201 && repReg.json?.success, JSON.stringify(repReg.json || {}).slice(0, 140));

/* ============ C. report lifecycle (enum, receipt, limits, privacy) ============ */
// C1: page form report (progressive no-JS path) -> receipt
await nav('/worker-details.php?id=' + W1_ID);
const pageReport = await post('/worker-details.php?id=' + W1_ID, {
  form_action: 'report_worker', reason_enum: 'fake_profile',
  description: 'Fixture report via the page form for enum + receipt testing.',
}, { asText: true });
check('report: page form accepted (lands on profile)', pageReport.status === 200 && pageReport.url.includes('/worker-details.php') && !pageReport.url.includes('login'), `status=${pageReport.status} url=${pageReport.url}`);
check('report: reporter sees honest receipt with reference', /Report received — reference #\d+/.test(pageReport.text || ''), (pageReport.text || '').slice(0, 200));
check('report: row stored with enum', sqlOne(`SELECT reason_enum FROM reports WHERE worker_id=${W1_ID} ORDER BY id DESC LIMIT 1`) === "('fake_profile',)", sqlOne(`SELECT reason_enum FROM reports WHERE worker_id=${W1_ID} ORDER BY id DESC LIMIT 1`));

// C2: API legacy free-text -> classified as 'other' (backward compatible)
const legacy = await post('/api/report-worker.php', { worker_id: String(W1_ID), reason: 'Suspicious behaviour text from a legacy client' });
check('report: API legacy free-text accepted -> other', legacy.status === 201 && legacy.json?.data?.reason_enum === 'other', JSON.stringify(legacy.json || {}).slice(0, 160));
check('report: legacy row keeps text + enum other', (() => {
  const row = sqlOne(`SELECT reason, reason_enum FROM reports WHERE worker_id=${W1_ID} ORDER BY id DESC LIMIT 1`);
  return row.includes('Suspicious behaviour text') && row.includes('other');
})(), sqlOne(`SELECT reason, reason_enum FROM reports WHERE worker_id=${W1_ID} ORDER BY id DESC LIMIT 1`));

// C3: validation + auth denials
const emptyReason = await post('/api/report-worker.php', { worker_id: String(W1_ID), reason: '' });
check('report: empty reason -> 422', emptyReason.status === 422, `status=${emptyReason.status}`);
const noCsrf = await post('/api/report-worker.php', { worker_id: String(W1_ID), reason: 'other' }, { skipCsrf: true });
check('report: no CSRF -> 419', noCsrf.status === 419, `status=${noCsrf.status}`);
await nav('/logout.php');
await nav('/login.php');
const guestApi = await post('/api/report-worker.php', { worker_id: String(W1_ID), reason: 'fake_profile' });
check('report: guest API -> 401', guestApi.status === 401, `status=${guestApi.status}`);
await nav('/worker-details.php?id=' + W1_ID);
const guestPage = await post('/worker-details.php?id=' + W1_ID, { form_action: 'report_worker', reason_enum: 'fake_profile' });
check('report: guest page form -> sign-in gate', guestPage.url.includes('login.php'), `status=${guestPage.status} url=${guestPage.url}`);

// C4: invalid enum on page form -> error, no row
await loginAs(REP_MOBILE, PASS);
const rowsBefore = Number(sqlOne(`SELECT COUNT(*) FROM reports WHERE reporter_id=(SELECT id FROM users WHERE mobile='${REP_MOBILE}')`).replace(/[^\d]/g, ''));
const badEnum = await post('/worker-details.php?id=' + W1_ID, { form_action: 'report_worker', reason_enum: 'not_a_reason' });
const rowsAfterBad = Number(sqlOne(`SELECT COUNT(*) FROM reports WHERE reporter_id=(SELECT id FROM users WHERE mobile='${REP_MOBILE}')`).replace(/[^\d]/g, ''));
check('report: invalid enum rejected, no row', rowsAfterBad === rowsBefore && badEnum.url.includes('/worker-details.php'), `rows ${rowsBefore} -> ${rowsAfterBad} url=${badEnum.url}`);

// C5: daily limit — fresh reporter already has 2 rows (page + legacy) -> 3 more OK, 6th -> 429
let limitHit = null, okCount = 0;
for (let i = 0; i < 5; i++) {
  const r = await post('/api/report-worker.php', { worker_id: String(W1_ID), reason: 'wrong_trade' });
  if (r.status === 201) okCount++;
  else { limitHit = r; break; }
}
check('report: daily limit returns honest 429', limitHit?.status === 429 && /limit/i.test(limitHit?.json?.message || ''), JSON.stringify(limitHit || {}).slice(0, 180));
check('report: exactly the daily allowance stored (5)', Number(sqlOne(`SELECT COUNT(*) FROM reports WHERE reporter_id=(SELECT id FROM users WHERE mobile='${REP_MOBILE}')`).replace(/[^\d]/g, '')) === 5, sqlOne(`SELECT COUNT(*) FROM reports WHERE reporter_id=(SELECT id FROM users WHERE mobile='${REP_MOBILE}')`));

/* ============ D. admin sees enum; reporter identity never worker-visible ============ */
await loginAs('9000000099', 'Admin@1234');
await nav('/admin/reports.php');
const adminTxt = await page.locator('body').innerText();
check('admin: enum labels rendered', adminTxt.includes('Fake or misleading profile') && adminTxt.includes('Wrong trade'), 'missing enum labels');
check('admin: reporter shown with privacy note', adminTxt.includes('Privacy Probe Resident') && adminTxt.includes('Never shown to the worker'), 'missing reporter/privacy note');

// privacy: worker-facing pages never contain the reporter's identity
await loginAs(W1_MOBILE, PASS);
const privPages = ['/worker/dashboard.php', '/worker/contact-requests.php', '/worker-details.php?id=' + W1_ID];
let leaked = [];
for (const p of privPages) {
  await nav(p);
  const t = await page.locator('body').innerText();
  if (t.includes('Privacy Probe Resident') || t.includes(REP_MOBILE)) leaked.push(p);
}
check('privacy: reporter identity absent from worker-visible pages', leaked.length === 0, leaked.join(','));

/* ============ E. evidence-based verification ============ */
// E1: admin verifies fixture worker 1 with an internal note
await loginAs('9000000099', 'Admin@1234');
await nav('/admin/workers.php');
const verifyPost = await post('/admin/workers.php', { worker_id: String(W1_ID), op: 'verify', verify_note: 'Basics checked: mobile reachable, trade plausible, locality consistent.' });
check('verify: admin verify accepted', verifyPost.url.includes('/admin/workers.php') && !verifyPost.url.includes('login'), `status=${verifyPost.status} url=${verifyPost.url}`);
const adminId = Number((sqlOne(`SELECT id FROM users WHERE role='admin' LIMIT 1`).match(/\d+/) || [0])[0]);
check('verify: who/when/note recorded', (() => {
  const row = sqlOne(`SELECT verification_status, verified_by, verification_note, recheck_flag FROM workers WHERE id=${W1_ID}`);
  const atSet = sqlOne(`SELECT verified_at IS NULL FROM workers WHERE id=${W1_ID}`) === '(0,)';
  return row.includes("'verified'") && row.includes(String(adminId)) && row.includes('Basics checked') && row.endsWith('0)') && atSet;
})(), sqlOne(`SELECT verification_status, verified_by, verification_note, recheck_flag FROM workers WHERE id=${W1_ID}`) + ` adminId=${adminId}`);
check('verify: audit row has before/after/session', (() => {
  const row = sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Verified worker #${W1_ID}%' AND before_json IS NOT NULL AND after_json IS NOT NULL AND session_ref IS NOT NULL`);
  return Number((row.match(/\d+/) || [0])[0]) >= 1;
})(), sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Verified worker #${W1_ID}%'`));

// E2: honest microcopy on the public profile
await nav('/logout.php');
await nav('/worker-details.php?id=' + W1_ID);
const micro = await page.locator('body').innerText();
check('verify: honest microcopy on public profile', micro.includes('checked the basics') && micro.includes('not a guarantee of work quality'), micro.slice(0, 140));

// E3: worker edits locality after verification -> recheck flag, status stays verified
await loginAs(W1_MOBILE, PASS);
await nav('/worker/profile.php');
const editPost = await post('/worker/profile.php', {
  name: 'Trust Verify Worker', mobile: W1_MOBILE, email: '',
  category_id: '1', village: 'Trust Village Renamed', town: '',
  district: 'Paschim Medinipur', state: 'West Bengal', pin_code: '721101',
  block: '', post_office: '', experience: '3', daily_wage: '480',
  skills: 'trust testing', description: 'Phase 6 trust & safety fixture worker.',
  contact_visibility: 'request_only', other_category: '',
});
check('recheck: profile edit accepted', editPost.url.includes('/worker/profile.php') && !editPost.url.includes('login'), `status=${editPost.status} url=${editPost.url}`);
check('recheck: flag set, status stays verified', sqlOne(`SELECT verification_status, recheck_flag FROM workers WHERE id=${W1_ID}`) === "('verified', 1)", sqlOne(`SELECT verification_status, recheck_flag FROM workers WHERE id=${W1_ID}`));

// E4: admin recheck queue shows the worker; re-verify clears the flag
await loginAs('9000000099', 'Admin@1234');
await nav('/admin/workers.php?recheck=1');
const queueTxt = await page.locator('body').innerText();
check('recheck: admin queue lists the flagged worker', queueTxt.includes('Trust Verify Worker'), 'not in queue');
const reverPost = await post('/admin/workers.php', { worker_id: String(W1_ID), op: 'verify', verify_note: 'Locality recheck done.' });
check('recheck: re-verify clears flag', reverPost.url.includes('/admin/workers.php') && sqlOne(`SELECT recheck_flag FROM workers WHERE id=${W1_ID}`) === '(0,)', `url=${reverPost.url} ${sqlOne(`SELECT recheck_flag FROM workers WHERE id=${W1_ID}`)}`);

/* ============ F. moderation actions with audit + demo guard ============ */
// F1: warn on an open report (internal note) -> reviewed + first_actioned + audit
const openRep = Number((sqlOne(`SELECT id FROM reports WHERE worker_id=${W1_ID} AND status='open' ORDER BY id LIMIT 1`).match(/\d+/) || [0])[0]);
const warnPost = await post('/admin/reports.php', { report_id: String(openRep), mod_action: 'warn', mod_note: 'Asked worker to fix the trade label.' });
check('moderation: warn accepted', warnPost.url.includes('/admin/reports.php'), `status=${warnPost.status} url=${warnPost.url}`);
check('moderation: warn -> reviewed + first_actioned', sqlOne(`SELECT status, first_actioned_at IS NULL FROM reports WHERE id=${openRep}`) === "('reviewed', 0)", sqlOne(`SELECT status, first_actioned_at IS NULL FROM reports WHERE id=${openRep}`));
check('moderation: warn audit carries note + snapshot', (() => {
  const row = sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Warned worker #${W1_ID}%' AND before_json IS NOT NULL AND after_json LIKE '%Asked worker%' AND session_ref IS NOT NULL`);
  return Number((row.match(/\d+/) || [0])[0]) >= 1;
})(), sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Warned worker #${W1_ID}%'`));

// F2: reject profile -> verification rejected + public 404 + report resolved + audit
const rejRep = Number((sqlOne(`SELECT id FROM reports WHERE worker_id=${W1_ID} AND status='open' ORDER BY id LIMIT 1`).match(/\d+/) || [0])[0]);
const rejPost = await post('/admin/reports.php', { report_id: String(rejRep), mod_action: 'reject_profile', mod_note: 'Fake identity signals.' });
check('moderation: reject_profile accepted', rejPost.url.includes('/admin/reports.php'), `status=${rejPost.status} url=${rejPost.url}`);
check('moderation: worker rejected + report resolved', sqlOne(`SELECT verification_status FROM workers WHERE id=${W1_ID}`) === "('rejected',)" && sqlOne(`SELECT status FROM reports WHERE id=${rejRep}`) === "('resolved',)", sqlOne(`SELECT verification_status FROM workers WHERE id=${W1_ID}`) + ' / ' + sqlOne(`SELECT status FROM reports WHERE id=${rejRep}`));
const pub404 = await get('/worker-details.php?id=' + W1_ID);
check('moderation: rejected profile is publicly 404', pub404.status === 404, `status=${pub404.status}`);

// F3: hide visibility (suspend) -> 404 + excluded from search; restore works
sqlRun(`INSERT INTO reports (reporter_id, worker_id, reason, reason_enum, status) VALUES (NULL, ${W2_ID}, 'Other', 'other', 'open')`);
const hideRep = Number((sqlOne(`SELECT id FROM reports WHERE worker_id=${W2_ID} AND status='open' ORDER BY id LIMIT 1`).match(/\d+/) || [0])[0]);
const hidePost = await post('/admin/reports.php', { report_id: String(hideRep), mod_action: 'suspend_visibility', mod_note: 'Temporary hide while checking.' });
check('moderation: hide visibility accepted', hidePost.url.includes('/admin/reports.php'), `status=${hidePost.status} url=${hidePost.url}`);
check('moderation: is_suspended set + report resolved', sqlOne(`SELECT is_suspended FROM workers WHERE id=${W2_ID}`) === '(1,)' && sqlOne(`SELECT status FROM reports WHERE id=${hideRep}`) === "('resolved',)", sqlOne(`SELECT is_suspended FROM workers WHERE id=${W2_ID}`));
const hidden404 = await get('/worker-details.php?id=' + W2_ID);
check('moderation: hidden profile is publicly 404', hidden404.status === 404, `status=${hidden404.status}`);
const searchHidden = await get('/api/search-workers.php?q=' + encodeURIComponent('Trust Hidden Worker'), { asText: true });
check('moderation: hidden profile excluded from search', !searchHidden.text.includes('"id\":' + W2_ID) && !searchHidden.text.includes('"id":' + W2_ID), searchHidden.text.slice(0, 160));
const showPost = await post('/admin/workers.php', { worker_id: String(W2_ID), op: 'unsuspend_visibility' });
const shownAgain = await get('/worker-details.php?id=' + W2_ID);
check('moderation: restore brings profile back', showPost.url.includes('/admin/workers.php') && shownAgain.status === 200, `post=${showPost.status} url=${showPost.url} get=${shownAgain.status}`);

// F4: demo targets are never moderated as real reports
const demoRep = Number((sqlOne(`SELECT id FROM reports WHERE worker_id=9001 ORDER BY id LIMIT 1`).match(/\d+/) || [0])[0]);
const demoBefore = sqlOne(`SELECT verification_status FROM workers WHERE id=9001`);
const demoPost = await post('/admin/reports.php', { report_id: String(demoRep), mod_action: 'reject_profile' });
await nav('/admin/reports.php');
const demoTxt = await page.locator('body').innerText();
check('demo: reject on demo target refused', sqlOne(`SELECT verification_status FROM workers WHERE id=9001`) === demoBefore && demoTxt.includes('never moderated as real'), `before=${demoBefore} after=${sqlOne(`SELECT verification_status FROM workers WHERE id=9001`)}`);

/* ============ G. permission sweep (server-side, never mutating) ============ */
const logsBefore = Number((sqlOne('SELECT COUNT(*) FROM admin_logs').match(/\d+/) || [0])[0]);
const attempts = [];
// guest (no csrf -> still role-blocked first)
await nav('/logout.php');
await nav('/login.php');
attempts.push(await post('/admin/workers.php', { worker_id: String(W2_ID), op: 'verify' }));
// user session
await loginAs(REP_MOBILE, PASS);
attempts.push(await post('/admin/workers.php', { worker_id: String(W2_ID), op: 'verify' }));
attempts.push(await post('/admin/reports.php', { report_id: '1', mod_action: 'dismiss' }));
attempts.push(await post('/admin/settings.php', { app_name: 'Hacked', current_password: 'nope' }));
// worker session
await loginAs(W2_MOBILE, PASS);
attempts.push(await post('/admin/workers.php', { worker_id: String(W2_ID), op: 'reject' }));
const landedLogin = attempts.every(a => a.status === 403 || a.url.includes('login.php'));
check('permissions: all admin mutations by non-admins denied (403 or login)', landedLogin, JSON.stringify(attempts.map(a => [a.status, a.url])));
const logsAfter = Number((sqlOne('SELECT COUNT(*) FROM admin_logs').match(/\d+/) || [0])[0]);
check('permissions: no audit rows written by denied attempts', logsAfter === logsBefore, `${logsBefore} -> ${logsAfter}`);
check('permissions: targets unchanged by denied attempts', sqlOne(`SELECT verification_status FROM workers WHERE id=${W2_ID}`) === "('pending',)", sqlOne(`SELECT verification_status FROM workers WHERE id=${W2_ID}`));

/* ============ H. settings re-auth + audit ============ */
await loginAs('9000000099', 'Admin@1234');
await nav('/admin/settings.php');
const wrongPw = await post('/admin/settings.php', { app_name: 'KaajBondhu', pilot_location: 'Debra', pilot_district: 'Paschim Medinipur', pilot_state: 'West Bengal', contact_email: 'support@kaajbondhu.example', demo_mode: '1', current_password: 'WrongPassword1!' }, { asText: true });
check('settings: wrong password refuses save', wrongPw.url.includes('/admin/settings.php') && (wrongPw.text || '').includes('NOT saved'), `url=${wrongPw.url} text=${(wrongPw.text || '').slice(0, 240)}`);
const oldLoc = sqlOne(`SELECT setting_value FROM settings WHERE setting_key='pilot_location'`);
const rightPw = await post('/admin/settings.php', { app_name: 'KaajBondhu', pilot_location: 'Debra Phase6', pilot_district: 'Paschim Medinipur', pilot_state: 'West Bengal', contact_email: 'support@kaajbondhu.example', demo_mode: '1', current_password: 'Admin@1234' });
check('settings: correct password saves', rightPw.url.includes('/admin/settings.php') && sqlOne(`SELECT setting_value FROM settings WHERE setting_key='pilot_location'`) === "('Debra Phase6',)", `url=${rightPw.url} ${sqlOne(`SELECT setting_value FROM settings WHERE setting_key='pilot_location'`)}`);
check('settings: save audited with before/after', (() => {
  const row = sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Updated application settings%' AND before_json IS NOT NULL AND after_json IS NOT NULL AND session_ref IS NOT NULL`);
  return Number((row.match(/\d+/) || [0])[0]) >= 1;
})(), sqlOne(`SELECT COUNT(*) FROM admin_logs WHERE action LIKE 'Updated application settings%'`));
// restore
await post('/admin/settings.php', { app_name: 'KaajBondhu', pilot_location: 'Debra', pilot_district: 'Paschim Medinipur', pilot_state: 'West Bengal', contact_email: 'support@kaajbondhu.example', demo_mode: '1', current_password: 'Admin@1234' });

/* ============ I. demo safeguards + config ============ */
await nav('/admin/workers.php');
const defaultList = await page.locator('body').innerText();
check('demo: admin list hides demo by default', !defaultList.includes('Fictional Demo'), 'demo rows visible by default');
await nav('/admin/workers.php?demo=1');
const demoList = await page.locator('body').innerText();
check('demo: explicit toggle shows demo rows', demoList.includes('Fictional Demo'), 'demo rows missing with toggle on');

const cfg = py(`print(open('/home/user/KaajBondhu/config/app.php').read())`);
check('config: idle timeouts + report limit defined', /KB_SESSION_IDLE_TIMEOUT', 1800/.test(cfg) && /KB_ADMIN_IDLE_TIMEOUT', 900/.test(cfg) && /KB_REPORT_DAILY_LIMIT', 5/.test(cfg), 'missing defines');
check('config: admin idle is shorter than member idle', Number((cfg.match(/KB_ADMIN_IDLE_TIMEOUT', (\d+)/) || [])[1]) < Number((cfg.match(/KB_SESSION_IDLE_TIMEOUT', (\d+)/) || [])[1]), 'not shorter');

await browser.close();
console.log(`\nTRUST RESULT: ${pass}/${pass + fail} PASS, FAILS: ${fail}`);
process.exit(fail === 0 ? 0 : 1);
