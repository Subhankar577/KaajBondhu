/**
 * KaajBondhu Phase 3 supply test suite (worker services, service areas, availability).
 * Run: copy to /tmp/kb-qa (node resolves node_modules from the script path) then
 *   KB_BASE=http://127.0.0.1:8080 node supply.mjs
 * Covers: migration up/up/down idempotency + demo safety (SQLite seam), API CRUD
 * round-trips, permission/CSRF denials, primary sync, public display chips,
 * privacy grep (no lat/long), stale-schedule banner and empty-availability state.
 */
import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const BASE = process.env.KB_BASE || 'http://127.0.0.1:8080';
const REPO = process.env.KB_REPO || '/home/user/KaajBondhu';
const OLD_DB = process.env.KB_OLD_DB || '/tmp/kb-qa/kb_old.sqlite';
const NEW_DB = process.env.KB_NEW_DB || '/tmp/kb-qa/kb.sqlite';

let pass = 0, fail = 0;
const failures = [];
function check(name, cond, extra = '') {
  if (cond) { pass++; console.log(`PASS  ${name}`); }
  else { fail++; failures.push(name + (extra ? ` :: ${extra}` : '')); console.log(`FAIL  ${name}${extra ? ' :: ' + extra : ''}`); }
}

/* ---------------- helpers ---------------- */
function py(code) {
  const r = spawnSync('python3', ['-c', code], { encoding: 'utf8' });
  if (r.status !== 0) throw new Error('python failed: ' + (r.stderr || r.stdout));
  return r.stdout.trim();
}

function jar() { return { cookie: '' }; }
function absorb(res, j) {
  const list = typeof res.headers.getSetCookie === 'function' ? res.headers.getSetCookie() : [];
  for (const c of list) {
    const kv = c.split(';')[0];
    if (kv.startsWith('KAAJBONDHU_SESSID=')) j.cookie = kv;
  }
}
async function get(path, j) {
  const res = await fetch(BASE + path, { headers: j && j.cookie ? { cookie: j.cookie } : {}, redirect: 'manual' });
  absorb(res, j);
  const body = await res.text();
  return { status: res.status, body, headers: res.headers };
}
async function postForm(path, fields, j, csrf) {
  const headers = { 'content-type': 'application/x-www-form-urlencoded', accept: 'application/json' };
  if (j && j.cookie) headers.cookie = j.cookie;
  if (csrf) headers['X-CSRF-Token'] = csrf;
  const body = new URLSearchParams(fields).toString();
  const res = await fetch(BASE + path, { method: 'POST', headers, body, redirect: 'manual' });
  absorb(res, j);
  const text = await res.text();
  let json = null;
  try { json = JSON.parse(text); } catch { /* html */ }
  return { status: res.status, body: text, json };
}
function csrfOf(html) {
  const m = html.match(/<meta name="csrf-token" content="([^"]+)"/);
  return m ? m[1] : '';
}
async function login(identifier, password) {
  const j = jar();
  const page = await get('/login.php', j);
  const token = csrfOf(page.body);
  const r = await postForm('/login.php', { identifier, password, csrf_token: token }, j);
  return { j, token: r, page };
}
async function freshWorkerSession() {
  const mobile = '90' + Date.now().toString().slice(-8);
  const j0 = jar();
  const pg = await get('/login.php', j0);
  const csrf = csrfOf(pg.body);
  const reg = await postForm('/api/register-worker.php', {
    name: 'Supply Tester', mobile, password: 'QaTest123!', category_id: '1',
    village: 'Testvillage', post_office: 'Test PO', pin_code: '721101',
    block: 'Debra', district: 'Paschim Medinipur', state: 'West Bengal',
    experience: '3', daily_wage: '500', skills: 'testing, checks',
    description: 'Fixture worker for phase 3 supply tests.', contact_visibility: 'request_only',
  }, j0, csrf);
  if (!reg.json || !reg.json.success) throw new Error('register failed: ' + reg.body.slice(0, 300));
  const workerId = reg.json.data.worker_id;
  // session already logged in from registration (kb_login_user)
  const sess = { j: j0, workerId, mobile };
  const dash = await get('/worker/my-services.php', sess.j);
  sess.csrf = csrfOf(dash.body);
  return sess;
}

/* ================= A. Migration up / up / down (SQLite seam) ================= */
function migrationTest() {
  const script = `
import sqlite3, re, json, shutil, os
repo = ${JSON.stringify(REPO)}
old = ${JSON.stringify(OLD_DB)}
work = '/tmp/kb-qa/kb_mig_test.sqlite'
shutil.copy(old, work)
sql = open(os.path.join(repo, 'database/migrations/001_worker_services_and_areas.sql')).read()
up = sql.split('-- ---------------- DOWN ----------------')[0]
up = up.replace('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', 'id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT')
up = re.sub(r'^\\s*PRIMARY KEY \\(id\\),?\\s*$', '', up, flags=re.M)
up = re.sub(r'UNIQUE KEY \\w+ \\(([^)]*)\\)', r'UNIQUE (\\1)', up)
up = re.sub(r'^\\s*KEY \\w+ \\([^)]*\\),?\\s*$', '', up, flags=re.M)
up = re.sub(r'ENUM\\([^)]*\\)', 'TEXT', up)
up = re.sub(r'\\) ENGINE=InnoDB[^;]*;', ');', up)
c = sqlite3.connect(work)
def counts():
    t = [r[0] for r in c.execute("SELECT name FROM sqlite_master WHERE type='table'")]
    return {
      'workers': c.execute('SELECT COUNT(*) FROM workers').fetchone()[0],
      'demo': c.execute('SELECT COUNT(*) FROM workers WHERE is_demo=1').fetchone()[0],
      'avail': c.execute('SELECT COUNT(*) FROM availability').fetchone()[0],
      'users': c.execute('SELECT COUNT(*) FROM users').fetchone()[0],
      'has_svc': 'worker_services' in t,
      'has_area': 'worker_service_areas' in t,
    }
before = counts()
c.executescript(up)
up1 = counts()
c.executescript(up)   # idempotent second run
up2 = counts()
expected_primary = c.execute('SELECT COUNT(*) FROM workers WHERE category_id IS NOT NULL').fetchone()[0]
actual_primary = c.execute('SELECT COUNT(*) FROM worker_services WHERE is_primary=1').fetchone()[0]
# DOWN section: uncomment the DROP lines
down_lines = []
in_down = False
for line in open(os.path.join(repo, 'database/migrations/001_worker_services_and_areas.sql')):
    if '-- ---------------- DOWN ----------------' in line: in_down = True; continue
    if in_down and line.strip().startswith('-- DROP'):
        down_lines.append(line.strip()[2:].strip())
c.executescript('\\n'.join(down_lines))
after = counts()
os.remove(work)
print(json.dumps({'before': before, 'up1': up1, 'up2': up2, 'after': after,
                  'expected_primary': expected_primary, 'actual_primary': actual_primary}))
`;
  const out = py(script);
  const r = JSON.parse(out);
  check('migration: old DB has no new tables', !r.before.has_svc && !r.before.has_area);
  check('migration: up creates both tables', r.up1.has_svc && r.up1.has_area);
  check('migration: up preserves workers/users/availability counts',
    r.up1.workers === r.before.workers && r.up1.users === r.before.users && r.up1.avail === r.before.avail,
    JSON.stringify(r));
  check('migration: up preserves demo flags', r.up1.demo === r.before.demo && r.up1.demo > 0);
  check('migration: backfill one primary per categorised worker',
    r.actual_primary === r.expected_primary && r.actual_primary > 0, `actual=${r.actual_primary} expected=${r.expected_primary}`);
  check('migration: second up is idempotent',
    r.up2.workers === r.up1.workers && r.up2.demo === r.up1.demo && r.up2.avail === r.up1.avail);
  check('migration: down drops ONLY new tables',
    !r.after.has_svc && !r.after.has_area && r.after.workers === r.before.workers &&
    r.after.demo === r.before.demo && r.after.avail === r.before.avail && r.after.users === r.before.users,
    JSON.stringify(r));
}

/* ================= B. HTTP behaviour ================= */
async function httpTests() {
  // B1 guest denied on both APIs (CSRF is checked first, so send a scraped public token)
  {
    const gj = jar();
    const gpage = await get('/login.php', gj);
    const gtoken = csrfOf(gpage.body);
    const r = await postForm('/api/update-services.php', { services: '[]' }, gj, gtoken);
    check('guest POST services -> 401', r.status === 401, `status=${r.status}`);
    const r2 = await postForm('/api/update-service-areas.php', { areas: '[]' }, gj, gtoken);
    check('guest POST areas -> 401', r2.status === 401, `status=${r2.status}`);
  }

  // B2 fresh worker: registration mirrors primary row
  const w = await freshWorkerSession();
  {
    const n = py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
print(c.execute("SELECT COUNT(*) FROM worker_services WHERE worker_id=? AND is_primary=1", (${w.workerId},)).fetchone()[0])`);
    check('registration creates primary service row', n.trim() === '1', `got=${n}`);
    const page = await get('/worker/my-services.php', w.j);
    check('my-services page 200 with new cards', page.status === 200 && page.body.includes('Additional Services') && page.body.includes('Service Areas'), `status=${page.status}`);
    check('my-services shows current primary', page.body.includes('Currently:'));
  }

  // B3 add additional services (round-trip)
  {
    const payload = JSON.stringify([
      { category_id: '3', other_label: '' },                       // carpentry (primary is plumbing=1)
      { category_id: '10', other_label: 'Test extra service' },    // other slug
    ]);
    const r = await postForm('/api/update-services.php', { services: payload }, w.j, w.csrf);
    check('worker adds 2 services -> success', !!(r.json && r.json.success), r.body.slice(0, 200));
    const n = py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
print(c.execute("SELECT COUNT(*) FROM worker_services WHERE worker_id=? AND is_primary=0", (${w.workerId},)).fetchone()[0])`);
    check('DB has 2 additional rows', n.trim() === '2', `got=${n}`);
    const det = await get(`/worker-details.php?id=${w.workerId}`, w.j);
    check('public profile shows service chips', det.body.includes('Carpentry') && det.body.includes('Test extra service'), `status=${det.status}`);
    check('public profile keeps primary chip first', det.body.indexOf('<strong>Plumbing</strong>') !== -1);
  }

  // B4 validation & denials
  {
    const bad = await postForm('/api/update-services.php', { services: JSON.stringify([{ category_id: '999999', other_label: '' }]) }, w.j, w.csrf);
    check('invalid category -> 422', bad.status === 422, `status=${bad.status}`);
    const dup = await postForm('/api/update-services.php', { services: JSON.stringify([{ category_id: '1', other_label: '' }]) }, w.j, w.csrf);
    check('primary category as additional -> 422', dup.status === 422 && dup.body.includes('primary'), `status=${dup.status} ${dup.body.slice(0, 120)}`);
    const nocsrf = await postForm('/api/update-services.php', { services: '[]' }, w.j, '');
    check('missing CSRF -> 419', nocsrf.status === 419, `status=${nocsrf.status}`);
    // non-worker session denied
    const uj = jar();
    const upg = await get('/login.php', uj);
    await postForm('/login.php', { identifier: '9000000001', password: 'Demo@1234', csrf_token: csrfOf(upg.body) }, uj);
    const u = await postForm('/api/update-services.php', { services: '[]' }, uj, csrfOf((await get('/user/dashboard.php', uj)).body));
    check('plain user POST services -> 403', u.status === 403, `status=${u.status}`);
    const u2 = await postForm('/api/update-service-areas.php', { areas: JSON.stringify([{ area_type: 'block', value: 'X' }]) }, uj, csrfOf((await get('/user/dashboard.php', uj)).body));
    check('plain user POST areas -> 403', u2.status === 403, `status=${u2.status}`);
  }

  // B5 service areas round-trip + labels + privacy grep
  {
    const payload = JSON.stringify([
      { area_type: 'block', value: 'Debra', radius_km: null },
      { area_type: 'pin', value: '721101', radius_km: 5 },
    ]);
    const r = await postForm('/api/update-service-areas.php', { areas: payload }, w.j, w.csrf);
    check('worker saves 2 areas -> success', !!(r.json && r.json.success), r.body.slice(0, 200));
    const labels = (r.json && r.json.data && r.json.data.labels) || [];
    check('aggregated labels correct', labels.includes('Debra block') && labels.includes('PIN 721101 + 5 km'), JSON.stringify(labels));
    const det = await get(`/worker-details.php?id=${w.workerId}`, w.j);
    check('public profile shows Serves labels', det.body.includes('Serves:') && det.body.includes('Debra block') && det.body.includes('PIN 721101 + 5 km'));
    const leak = /latitude|longitude|\b\d{1,2}\.\d{5,}\b/i.test(det.body);
    check('privacy grep: no lat/long/coords in public HTML', !leak);
    const badPin = await postForm('/api/update-service-areas.php', { areas: JSON.stringify([{ area_type: 'pin', value: '12345' }]) }, w.j, w.csrf);
    check('invalid pin -> 422', badPin.status === 422, `status=${badPin.status}`);
    const badType = await postForm('/api/update-service-areas.php', { areas: JSON.stringify([{ area_type: 'street', value: 'Main Road' }]) }, w.j, w.csrf);
    check('non-whitelisted area type -> 422', badType.status === 422, `status=${badType.status}`);
  }

  // B6 availability states: empty then stale
  {
    const det0 = await get(`/worker-details.php?id=${w.workerId}`, w.j);
    check('empty schedule -> "No upcoming dates published"', det0.body.includes('No upcoming dates published'));
    py(`import sqlite3, datetime, time; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
old = (datetime.datetime.now() - datetime.timedelta(days=30)).strftime('%Y-%m-%d %H:%M:%S')
tom = (datetime.date.today() + datetime.timedelta(days=1)).isoformat()
c.execute("INSERT INTO availability (worker_id, available_date, status, start_time, end_time, daily_wage, note, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)",
          (${w.workerId}, tom, 'available', '09:00:00', '17:00:00', 500, 'stale fixture', old, old))
c.commit()`);
    const det1 = await get(`/worker-details.php?id=${w.workerId}`, w.j);
    check('stale schedule banner (30 days)', det1.body.includes('Schedule last updated') && det1.body.includes('30 days ago'), det1.body.match(/Schedule last updated[^<]*/)?.[0] || 'not found');
    py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
c.execute("DELETE FROM availability WHERE worker_id=?", (${w.workerId},)); c.commit()`);
  }

  // B7 primary sync via my-services form (search keeps using workers.category_id)
  {
    const page = await get('/worker/my-services.php', w.j);
    const token = csrfOf(page.body);
    const r = await postForm('/worker/my-services.php', {
      category_id: '4', other_category: '', daily_wage: '550', experience: '3',
      contact_visibility: 'request_only', skills: 'testing, checks',
      description: 'Fixture worker for phase 3 supply tests.', csrf_token: token,
    }, w.j);
    // follow: expect redirect or reload; verify DB state
    const row = py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
p = c.execute("SELECT category_id FROM worker_services WHERE worker_id=? AND is_primary=1", (${w.workerId},)).fetchone()
cnt = c.execute("SELECT COUNT(*) FROM worker_services WHERE worker_id=? AND is_primary=1", (${w.workerId},)).fetchone()[0]
leg = c.execute("SELECT category_id FROM workers WHERE id=?", (${w.workerId},)).fetchone()[0]
print(f"{p[0] if p else 'None'}|{cnt}|{leg}")`);
    const [pCat, cnt, legacy] = row.split('|');
    check('form primary change syncs row + legacy', pCat === '4' && cnt === '1' && legacy === '4', `row=${row}`);
    const add = py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
print(c.execute("SELECT COUNT(*) FROM worker_services WHERE worker_id=? AND is_primary=0", (${w.workerId},)).fetchone()[0])`);
    check('additional rows survive primary change', add.trim() === '2', `got=${add}`);
  }

  // B8 search still filters on primary (dual-read no regression)
  {
    const r = await get('/api/search-workers.php?category=plumber', jar());
    let ok = false;
    try { const j = JSON.parse(r.body); ok = r.status === 200 && (j.success ?? true) && Array.isArray(j.data?.workers ?? j.data ?? []); } catch { ok = false; }
    // shape-tolerant: at least 200 + JSON with plumber results
    let count = 0;
    try { const j = JSON.parse(r.body); const arr = j.data?.workers || j.data || j.workers || []; count = Array.isArray(arr) ? arr.length : -1; } catch { count = -1; }
    check('search category=plumber returns results', r.status === 200 && count > 0, `status=${r.status} count=${count}`);
  }

  // B9 demo profile showcase (seeds) + privacy
  {
    const det = await get('/worker-details.php?id=9001', jar());
    check('demo profile shows seeded extra service chip', det.body.includes('Bathroom fittings installation'), `status=${det.status}`);
    check('demo profile shows seeded service areas', det.body.includes('Serves:') && det.body.includes('PIN 721124 + 5 km'));
    check('demo profile labelled fictional', /Fictional Demo Profile/i.test(det.body));
    const leak = /latitude|longitude|\b\d{1,2}\.\d{5,}\b/i.test(det.body);
    check('demo profile privacy grep clean', !leak);
  }

  // B10 delete services round-trip (clear list)
  {
    const r = await postForm('/api/update-services.php', { services: '[]' }, w.j, w.csrf);
    check('clearing services -> success', !!(r.json && r.json.success), r.body.slice(0, 150));
    const n = py(`import sqlite3; c=sqlite3.connect(${JSON.stringify(NEW_DB)});
print(c.execute("SELECT COUNT(*) FROM worker_services WHERE worker_id=? AND is_primary=0", (${w.workerId},)).fetchone()[0])`);
    check('DB additional rows = 0 after clear', n.trim() === '0', `got=${n}`);
    const det = await get(`/worker-details.php?id=${w.workerId}`, w.j);
    check('profile without extras still shows primary chip', det.body.includes('<strong>Painting</strong>'), det.body.includes('<strong>Plumbing</strong>') ? 'primary-not-synced?' : '');
  }
}

/* ================= run ================= */
try {
  migrationTest();
} catch (e) {
  check('migration suite runs', false, e.message);
}
try {
  await httpTests();
} catch (e) {
  check('http suite runs', false, e.message);
}

console.log(`\nSUPPLY RESULT: ${pass}/${pass + fail} PASS, FAILS: ${fail}`);
if (failures.length) console.log('FAILED:\n- ' + failures.join('\n- '));
process.exit(fail ? 1 : 0);
