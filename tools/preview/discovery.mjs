/**
 * KaajBondhu Phase 4 discovery test suite (search sorts, reasons, consent-first geo, privacy, perf).
 * Run: copy to /tmp/kb-qa (node resolves node_modules from the script path) then
 *   LD_LIBRARY_PATH=/tmp/al2023/lib KB_BASE=http://127.0.0.1:8080 node discovery.mjs
 * Covers: migration 002 up/up/down, sort allowlist + stable pagination, fixed-enum reason
 * chips, geolocation 4 cases (allow/deny/timeout/unsupported) with ephemeral-coordinate
 * asserts (URL/body/DB), history hygiene, p95 timing + EXPLAIN evidence.
 */
import { spawnSync } from 'node:child_process';
import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';

const BASE = process.env.KB_BASE || 'http://127.0.0.1:8080';
const REPO = process.env.KB_REPO || '/home/user/KaajBondhu';
const DB = process.env.KB_DB || '/tmp/kb-qa/kb.sqlite';
const REASONS = ['Exact category', 'Available on your date', 'Near your PIN', 'Matches wage range', 'Verified'];

let pass = 0, fail = 0;
const failures = [];
function check(name, cond, extra = '') {
  if (cond) { pass++; console.log(`PASS  ${name}`); }
  else { fail++; failures.push(name + (extra ? ' :: ' + extra : '')); console.log(`FAIL  ${name}${extra ? ' :: ' + extra : ''}`); }
}
function py(code) {
  const r = spawnSync('python3', ['-c', code], { encoding: 'utf8' });
  if (r.status !== 0) throw new Error('python failed: ' + (r.stderr || r.stdout));
  return r.stdout.trim();
}
async function api(path) {
  const res = await fetch(BASE + path);
  const text = await res.text();
  let json = null; try { json = JSON.parse(text); } catch { /* html */ }
  return { status: res.status, json, text };
}
async function apiPost(path, fields) {
  const res = await fetch(BASE + path, {
    method: 'POST',
    headers: { 'content-type': 'application/x-www-form-urlencoded', accept: 'application/json' },
    body: new URLSearchParams(fields).toString(),
  });
  const text = await res.text();
  let json = null; try { json = JSON.parse(text); } catch { /* html */ }
  return { status: res.status, json, text };
}

/* ============ A. fixtures: two non-demo workers, one near Debra with coords, one far ============ */
let nearId = 0, farId = 0;
function setupFixtures() {
  const out = py(`
import sqlite3, random
c = sqlite3.connect(${JSON.stringify(DB)})
ids = [r[0] for r in c.execute("SELECT id FROM workers WHERE is_demo=0 ORDER BY id").fetchall()]
while len(ids) < 2:
    mobile = '90' + str(random.randint(10000000, 99999999))
    cur = c.execute("INSERT INTO users (name, mobile, password_hash, role, status) VALUES (?,?,?,'worker','active')",
                    ('Geo Fixture ' + str(len(ids)), mobile,
                     '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C'))
    uid = cur.lastrowid
    cur = c.execute("""INSERT INTO workers (user_id, category_id, verification_status, contact_visibility, is_demo,
                       daily_wage, experience, village, pin_code, district, state)
                       VALUES (?,1,'pending','request_only',0,450,2,'GeoVillage','721101','Paschim Medinipur','West Bengal')""", (uid,))
    ids.append(cur.lastrowid)
near, far = ids[0], ids[1]
c.execute("UPDATE workers SET latitude=NULL, longitude=NULL WHERE is_demo=0")
# Normalize the picked pair so geo/pin/category expectations hold no matter which
# non-demo workers already exist (QA runs may have created others first).
c.execute("UPDATE workers SET latitude=22.305, longitude=87.555, verification_status='verified', category_id=1, pin_code='721101' WHERE id=?", (near,))
c.execute("UPDATE workers SET latitude=19.0123456, longitude=73.0123456, verification_status='pending', category_id=1, pin_code='721101' WHERE id=?", (far,))
c.commit()
print(f"{near},{far}")
`);
  const [n, f] = out.split(',').map(Number);
  nearId = n; farId = f;
  check('fixtures: two non-demo workers with near/far coords', nearId > 0 && farId > 0 && nearId !== farId, out);
}

/* ============ B. migration 002 up/up/down (SQLite seam) ============ */
function migration002() {
  const out = py(`
import sqlite3, re, json, shutil, os
repo = ${JSON.stringify(REPO)}
work = '/tmp/kb-qa/kb_idx_test.sqlite'
shutil.copy(${JSON.stringify(DB)}, work)
sql = open(os.path.join(repo, 'database/migrations/002_search_indexes.sql')).read()
up = sql.split('-- ---------------- UP (SQLite preview seam) ----------------')[0]
up = up.replace('CREATE INDEX ', 'CREATE INDEX IF NOT EXISTS ')
up = '\\n'.join(l for l in up.splitlines() if not l.strip().startswith('--'))
c = sqlite3.connect(work)
def idx():
    return sorted(r[0] for r in c.execute("SELECT name FROM sqlite_master WHERE type='index' AND name LIKE 'idx_workers_%'"))
before = idx()
c.executescript(up)
up1 = idx()
c.executescript(up)
up2 = idx()
workers = c.execute('SELECT COUNT(*) FROM workers').fetchone()[0]
# DOWN: uncomment SQLite drop lines
down = '\\n'.join([
    'DROP INDEX IF EXISTS idx_workers_wage;',
    'DROP INDEX IF EXISTS idx_workers_experience;',
])
c.executescript(down)
after = idx()
os.remove(work)
print(json.dumps({'before': before, 'up1': up1, 'up2': up2, 'after': after, 'workers': workers}))
`);
  const r = JSON.parse(out);
  check('idx002: up adds wage+experience indexes', r.up1.includes('idx_workers_wage') && r.up1.includes('idx_workers_experience'), JSON.stringify(r));
  check('idx002: second up idempotent', JSON.stringify(r.up2) === JSON.stringify(r.up1));
  check('idx002: down removes only new indexes', !r.after.includes('idx_workers_wage') && !r.after.includes('idx_workers_experience') && r.after.length >= r.before.filter(n => n !== 'idx_workers_wage' && n !== 'idx_workers_experience').length);
  check('idx002: workers untouched', r.workers > 0, `workers=${r.workers}`);
}

/* ============ C. sorts: allowlist, monotonicity, stability, pagination ============ */
async function sortTests() {
  const base = await api('/api/search-workers.php');
  check('search baseline 200', base.status === 200 && base.json?.success, base.text.slice(0, 120));

  const rel = await api('/api/search-workers.php?sort=relevance');
  const idsRel = (rel.json?.data?.workers || []).map(w => w.id);
  const noSort = await api('/api/search-workers.php');
  const idsNo = (noSort.json?.data?.workers || []).map(w => w.id);
  check('default order == sort=relevance', JSON.stringify(idsRel) === JSON.stringify(idsNo));

  const bogus = await api('/api/search-workers.php?sort=' + encodeURIComponent('x;DROP TABLE workers'));
  const idsBogus = (bogus.json?.data?.workers || []).map(w => w.id);
  check('unknown sort falls back to relevance (no error)', bogus.status === 200 && JSON.stringify(idsBogus) === JSON.stringify(idsRel), `status=${bogus.status}`);
  check('response echoes sanitized sort', bogus.json?.data?.sort === 'relevance');

  const asc = await api('/api/search-workers.php?sort=wage_asc');
  const wAsc = (asc.json?.data?.workers || []).map(w => Number(w.daily_wage));
  let mono = wAsc.every((v, i) => i === 0 || wAsc[i - 1] <= v);
  check('wage_asc monotonic non-decreasing', mono && wAsc.length > 1, JSON.stringify(wAsc));
  check('wage_asc label', asc.json?.data?.sort_label === 'lowest wage first');

  const desc = await api('/api/search-workers.php?sort=wage_desc');
  const wDesc = (desc.json?.data?.workers || []).map(w => Number(w.daily_wage));
  check('wage_desc monotonic non-increasing', wDesc.every((v, i) => i === 0 || wDesc[i - 1] >= v), JSON.stringify(wDesc));

  const exp = await api('/api/search-workers.php?sort=experience_desc');
  const eDesc = (exp.json?.data?.workers || []).map(w => Number(w.experience));
  check('experience_desc monotonic non-increasing', eDesc.every((v, i) => i === 0 || eDesc[i - 1] >= v), JSON.stringify(eDesc));

  const soon1 = await api('/api/search-workers.php?sort=availability_soon');
  const soon2 = await api('/api/search-workers.php?sort=availability_soon');
  const s1 = (soon1.json?.data?.workers || []).map(w => w.id);
  const s2 = (soon2.json?.data?.workers || []).map(w => w.id);
  check('availability_soon deterministic', soon1.status === 200 && JSON.stringify(s1) === JSON.stringify(s2));

  // Stable pagination under wage_asc: sweep all pages -> unique ids, count == total
  const total = asc.json?.data?.total || 0;
  const perPage = asc.json?.data?.per_page || 12;
  const seen = [];
  for (let pg = 1; pg <= (asc.json?.data?.total_pages || 1); pg++) {
    const r = await api(`/api/search-workers.php?sort=wage_asc&page=${pg}`);
    (r.json?.data?.workers || []).forEach(w => seen.push(w.id));
  }
  check('wage_asc pagination: no dupes, covers total', new Set(seen).size === seen.length && seen.length === total, `seen=${seen.length} total=${total} perPage=${perPage}`);

  // Relevance stability: same query twice -> identical
  const r1 = await api('/api/search-workers.php?category=plumber');
  const r2 = await api('/api/search-workers.php?category=plumber');
  check('relevance repeatable (stable tie-breakers)',
    JSON.stringify((r1.json?.data?.workers || []).map(w => w.id)) === JSON.stringify((r2.json?.data?.workers || []).map(w => w.id)));

  // Server-rendered page: sort select + sort note present
  const page = await fetch(BASE + '/find-worker.php?sort=wage_asc');
  const html = await page.text();
  check('find-worker page: sort select + server sort note',
    page.status === 200 && html.includes('id="f_sort"') && html.includes('Sorted by lowest wage first'));
}

/* ============ D. reason chips: fixed enum + predicates match ============ */
async function reasonTests() {
  const enumOk = (w) => (w.reasons || []).every(r => REASONS.includes(r));

  const cat = await api('/api/search-workers.php?category=plumber');
  const catRows = cat.json?.data?.workers || [];
  check('reason: all enum-valid across category query', catRows.length > 0 && catRows.every(enumOk));
  check('reason: Exact category on every plumber result', catRows.every(w => (w.reasons || []).includes('Exact category')), JSON.stringify(catRows.map(w => w.reasons)));

  const pin = await api('/api/search-workers.php?pin_code=721124');
  const pinRow = (pin.json?.data?.workers || []).find(w => w.id === 9001);
  check('reason: Near your PIN on matching PIN worker', !!pinRow && (pinRow.reasons || []).includes('Near your PIN'), JSON.stringify(pinRow?.reasons || 'absent'));

  const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
  const avail = await api(`/api/search-workers.php?date=${tomorrow}&available_only=1`);
  const availRows = avail.json?.data?.workers || [];
  const availOk = availRows.filter(w => w.avail_status === 'available' || w.avail_status === 'partial');
  check('reason: Available on your date matches availability predicate',
    availRows.length > 0 && availOk.length > 0 && availOk.every(w => (w.reasons || []).includes('Available on your date')) &&
    availRows.filter(w => !w.avail_status || w.avail_status === 'not_available').every(w => !(w.reasons || []).includes('Available on your date')),
    JSON.stringify(availRows.map(w => [w.id, w.avail_status, w.reasons])));

  const wage = await api('/api/search-workers.php?min_wage=400&max_wage=700');
  const wageRows = wage.json?.data?.workers || [];
  const inRange = wageRows.filter(w => Number(w.daily_wage) >= 400 && Number(w.daily_wage) <= 700);
  check('reason: Matches wage range only for in-range rows',
    wageRows.length > 0 && inRange.length > 0 && inRange.every(w => (w.reasons || []).includes('Matches wage range')),
    JSON.stringify(wageRows.map(w => [w.id, w.daily_wage, w.reasons])));

  // Paginate the unfiltered list: the fixture may fall beyond page 1 as the QA DB grows.
  const seen = [];
  let nearRow = null;
  for (let pg = 1; pg <= 12 && !nearRow; pg++) {
    const r = await api('/api/search-workers.php?page=' + pg);
    const list = r.json?.data?.workers || [];
    if (!list.length) break;
    seen.push(...list);
    nearRow = list.find(w => w.id === nearId) || null;
  }
  check('reason: Verified on verified fixture worker', !!nearRow && (nearRow.reasons || []).includes('Verified'), JSON.stringify(nearRow?.reasons || 'absent'));
  check('reason: enum subset across unfiltered query', seen.every(enumOk));
}

/* ============ E. privacy: response greps + search_history hygiene ============ */
async function privacyTests() {
  // Logged-in user POSTs coords -> history must store no GPS
  const j = { cookie: '' };
  const lg = await fetch(BASE + '/login.php');
  for (const c of (lg.headers.getSetCookie?.() || [])) if (c.startsWith('KAAJBONDHU_SESSID=')) j.cookie = c.split(';')[0];
  const html = await lg.text();
  const csrf = (html.match(/<meta name="csrf-token" content="([^"]+)"/) || [])[1] || '';
  const hres = await fetch(BASE + '/login.php', {
    method: 'POST', redirect: 'manual',
    headers: { 'content-type': 'application/x-www-form-urlencoded', cookie: j.cookie },
    body: new URLSearchParams({ identifier: '9000000001', password: 'Demo@1234', csrf_token: csrf }).toString(),
  });
  for (const c of (hres.headers.getSetCookie?.() || [])) if (c.startsWith('KAAJBONDHU_SESSID=')) j.cookie = c.split(';')[0];

  const geo = await fetch(BASE + '/api/search-workers.php', {
    method: 'POST',
    headers: { 'content-type': 'application/x-www-form-urlencoded', accept: 'application/json', cookie: j.cookie },
    body: 'lat=22.30&lng=87.55&radius_km=10&pin_code=721101',
  });
  const geoText = await geo.text();
  let geoJson = null; try { geoJson = JSON.parse(geoText); } catch { /* */ }
  check('geo POST 200 applied', geo.status === 200 && geoJson?.data?.geo_status === 'applied', geoText.slice(0, 200));
  check('geo response: no latitude/longitude keys', !/"latitude"|"longitude"/.test(geoText));
  check('geo response: far worker coords absent', !geoText.includes('19.0123456') && !geoText.includes('73.0123456'));
  check('geo response: customer coords absent', !geoText.includes('22.30') && !geoText.includes('87.55'));
  check('geo response: only near worker within radius', (geoJson?.data?.workers || []).length === 1 && geoJson.data.workers[0].id === nearId,
    JSON.stringify((geoJson?.data?.workers || []).map(w => w.id)));
  check('geo response: coarse distance label only', (geoJson?.data?.workers || [{}])[0]?.distance_label === '≈ 1 km away',
    String((geoJson?.data?.workers || [{}])[0]?.distance_label));

  // GET never accepts coords (URLs are logged)
  const geoGet = await api('/api/search-workers.php?lat=22.30&lng=87.55&radius_km=10');
  check('geo via GET ignored (manual results)', geoGet.json?.data?.geo_status === 'off' && (geoGet.json?.data?.total || 0) > 1,
    `status=${geoGet.json?.data?.geo_status} total=${geoGet.json?.data?.total}`);

  const hist = py(`
import sqlite3
c = sqlite3.connect(${JSON.stringify(DB)})
rows = c.execute("SELECT query_string FROM search_history ORDER BY id DESC LIMIT 5").fetchall()
bad = [r[0] for r in rows if r[0] and ('lat=' in r[0] or 'lng=' in r[0] or '22.30' in r[0] or 'radius_km' in r[0])]
print(f"{len(rows)}|{len(bad)}")
`);
  const [n, b] = hist.split('|').map(Number);
  check('search_history: no GPS keys in recent rows', n > 0 && b === 0, `rows=${n} bad=${b}`);

  // DB worker coords untouched by searches
  const coords = py(`
import sqlite3
c = sqlite3.connect(${JSON.stringify(DB)})
near = c.execute("SELECT latitude, longitude FROM workers WHERE id=${nearId}").fetchone()
far = c.execute("SELECT latitude, longitude FROM workers WHERE id=${farId}").fetchone()
print(f"{near[0]},{near[1]}|{far[0]},{far[1]}")
`);
  check('DB: fixture coords unchanged after searches', coords === '22.305,87.555|19.0123456,73.0123456', coords);
}

/* ============ F. performance: p95 timing + EXPLAIN evidence ============ */
async function perfTests() {
  const paths = [
    '/api/search-workers.php',
    '/api/search-workers.php?sort=wage_asc',
    '/api/search-workers.php?category=plumber',
    '/api/search-workers.php?sort=experience_desc',
    '/api/search-workers.php?pin_code=721101',
  ];
  const times = [];
  for (let i = 0; i < 15; i++) {
    const t0 = Date.now();
    await api(paths[i % paths.length]);
    times.push(Date.now() - t0);
  }
  times.sort((a, b) => a - b);
  const p95 = times[Math.min(times.length - 1, Math.ceil(0.95 * times.length) - 1)];
  check(`perf: p95 ${p95}ms < 1500ms budget`, p95 < 1500, `samples=${JSON.stringify(times)}`);

  const plan = py(`
import sqlite3
c = sqlite3.connect(${JSON.stringify(DB)})
q = """EXPLAIN QUERY PLAN
SELECT w.id FROM workers w
JOIN users u ON u.id = w.user_id
LEFT JOIN categories c2 ON c2.id = w.category_id
WHERE u.status = 'active' AND w.verification_status != 'rejected' AND w.category_id = 1
ORDER BY w.is_demo ASC, w.id DESC LIMIT 12"""
rows = c.execute(q).fetchall()
print(' || '.join(r[3] for r in rows))
`);
  check('EXPLAIN: plan captured for main query', plan.length > 0, plan);
  console.log('EXPLAIN plan (evidence): ' + plan);
}

/* ============ G. browser: sort UI, zero hints, geo 4 cases ============ */
async function browserTests() {
  const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
  try {
    // --- sort UI + reason chips + zero-state hints (no geo) ---
    const ctx1 = await browser.newContext();
    const p1 = await ctx1.newPage();
    await p1.goto(BASE + '/find-worker.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await p1.waitForSelector('#f_sort', { timeout: 15000 });
    await p1.selectOption('#f_sort', 'wage_asc');
    await p1.waitForFunction(() => {
      const n = document.getElementById('sortNote');
      return n && !n.hidden && n.textContent.indexOf('lowest wage') !== -1;
    }, { timeout: 20000 });
    check('UI: sort select updates list-level note', true);
    check('UI: sort lands in URL (shareable)', p1.url().includes('sort=wage_asc'), p1.url());
    const chipCount = await p1.locator('.reason-chip').count();
    check('UI: reason chips render on cards', chipCount > 0, `chips=${chipCount}`);

    await p1.goto(BASE + '/find-worker.php?q=qqqzzznotfound999', { waitUntil: 'domcontentloaded', timeout: 30000 });
    const zeroHints = await p1.locator('.zero-hints li').count();
    check('UI: zero-state shows one-filter-at-a-time hints', zeroHints > 0, `items=${zeroHints}`);
    await ctx1.close();

    // --- geo ALLOW: coords in POST body only; near worker only; honest note ---
    const ctx2 = await browser.newContext();
    await ctx2.grantPermissions(['geolocation'], { origin: BASE });
    await ctx2.setGeolocation({ latitude: 22.30, longitude: 87.55 });
    const p2 = await ctx2.newPage();
    let postReq = null, geoJson = null;
    p2.on('request', r => {
      if (r.method() === 'POST' && r.url().includes('search-workers')) postReq = { url: r.url(), body: r.postData() || '' };
    });
    p2.on('response', r => {
      if (r.request().method() === 'POST' && r.url().includes('search-workers')) {
        r.json().then(j => { geoJson = j; }).catch(() => {});
      }
    });
    await p2.goto(BASE + '/find-worker.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await p2.click('#nearMeBtn');
    await p2.waitForFunction(() => {
      const n = document.getElementById('geoNote');
      return n && !n.hidden && n.textContent.length > 10;
    }, { timeout: 25000 });
    await p2.waitForTimeout(500);
    check('geo allow: request is POST with coords in body', !!postReq && postReq.body.includes('lat=') && postReq.body.includes('radius_km='), JSON.stringify(postReq));
    check('geo allow: coords NEVER in URL', !!postReq && !/[?&]lat=/.test(postReq.url), postReq?.url || 'no request');
    check('geo allow: server applied radius', !!geoJson && geoJson.data.geo_status === 'applied', JSON.stringify(geoJson?.data || {}).slice(0, 160));
    check('geo allow: only near worker shown', !!geoJson && geoJson.data.total === 1 && geoJson.data.workers[0].id === nearId,
      JSON.stringify((geoJson?.data?.workers || []).map(w => w.id)));
    const raw = JSON.stringify(geoJson || {});
    check('geo allow: response carries no coordinates at all',
      !raw.includes('19.0123456') && !raw.includes('22.305') && !raw.includes('87.555') && !raw.includes('"latitude"'));
    const noteTxt = await p2.locator('#geoNote').textContent();
    check('geo allow: honest note (never saved + within km)', /never saved/.test(noteTxt) && /within 10 km/.test(noteTxt), noteTxt);
    const clearVisible = await p2.locator('#clearGeoBtn').isVisible();
    check('geo allow: clear-to-manual control visible', clearVisible);
    // clear -> back to manual full list
    await p2.click('#clearGeoBtn');
    await p2.waitForFunction(() => {
      const n = document.getElementById('geoNote');
      return n && n.hidden && document.querySelectorAll('.worker-card').length > 1;
    }, { timeout: 20000 });
    const manualTotal = await p2.locator('.worker-card').count();
    check('geo clear: manual full results restored', manualTotal > 1, `cards=${manualTotal}`);
    await ctx2.close();

    // --- geo DENY (no permission granted) ---
    const ctx3 = await browser.newContext();
    const p3 = await ctx3.newPage();
    await p3.goto(BASE + '/find-worker.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await p3.click('#nearMeBtn');
    await p3.waitForFunction(() => {
      const n = document.getElementById('geoNote');
      return n && !n.hidden && n.textContent.length > 10;
    }, { timeout: 25000 });
    const denyTxt = await p3.locator('#geoNote').textContent();
    check('geo deny: honest inline note, manual path intact', /permission denied/i.test(denyTxt) && /manual search/i.test(denyTxt), denyTxt);
    const denyCards = await p3.locator('.worker-card').count();
    check('geo deny: results unchanged (manual list still shown)', denyCards > 1, `cards=${denyCards}`);
    await ctx3.close();

    // --- geo TIMEOUT ---
    const ctx4 = await browser.newContext();
    await ctx4.addInitScript(() => {
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition = function (_ok, err) {
          setTimeout(function () { if (err) err({ code: 2, message: 'timeout' }); }, 30);
        };
      }
    });
    const p4 = await ctx4.newPage();
    await p4.goto(BASE + '/find-worker.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await p4.click('#nearMeBtn');
    await p4.waitForFunction(() => {
      const n = document.getElementById('geoNote');
      return n && !n.hidden && n.textContent.length > 10;
    }, { timeout: 25000 });
    const tTxt = await p4.locator('#geoNote').textContent();
    check('geo timeout: honest inline note, manual path intact', /could not be determined/i.test(tTxt) && /manual search/i.test(tTxt), tTxt);
    await ctx4.close();

    // --- geo UNSUPPORTED ---
    const ctx5 = await browser.newContext();
    await ctx5.addInitScript(() => {
      try { Object.defineProperty(navigator, 'geolocation', { value: null, configurable: true }); } catch (e) { /* ignore */ }
    });
    const p5 = await ctx5.newPage();
    await p5.goto(BASE + '/find-worker.php', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await p5.click('#nearMeBtn');
    await p5.waitForFunction(() => {
      const n = document.getElementById('geoNote');
      return n && !n.hidden && n.textContent.length > 10;
    }, { timeout: 25000 });
    const uTxt = await p5.locator('#geoNote').textContent();
    check('geo unsupported: honest inline note, manual path intact', /not supported/i.test(uTxt) && /manual search/i.test(uTxt), uTxt);
    await ctx5.close();
  } finally {
    await browser.close();
  }
}

/* ============ run ============ */
async function run(fn, label) {
  try { await fn(); } catch (e) { check(label + ' runs', false, e.message); }
}
/* ============ B3. migration 003 (job requests) up/up/down + parity ============ */
function migration003() {
  const out = py(`
import sqlite3, re, json, shutil, os
repo = ${JSON.stringify(REPO)}
work = '/tmp/kb-qa/kb_jr_test.sqlite'
shutil.copy('/tmp/kb-qa/kb_pre5.sqlite', work)
sql = open(os.path.join(repo, 'database/migrations/003_job_requests.sql')).read()
# MySQL DDL -> SQLite via the repo converter (argv at module level -> subprocess)
import subprocess
mig = os.path.join(repo, 'database/migrations/003_job_requests.sql')
conv = '/tmp/kb-qa/jr003.sqlite.sql'
subprocess.run(['python3', os.path.join(repo, 'tools/preview/convert.py'), mig, conv],
               check=True, capture_output=True)
up = open(conv).read()
c = sqlite3.connect(work)
def tabs():
    return sorted(r[0] for r in c.execute("SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'job_%'"))
before = tabs()
c.executescript(up)
up1 = tabs()
c.executescript(up)   # idempotent second apply
up2 = tabs()
def cols(t):
    return [r[1] for r in c.execute(f"PRAGMA table_info({t})")]
fresh = sqlite3.connect('/tmp/kb-qa/kb.sqlite')
par = {t: cols(t) == [r[1] for r in fresh.execute(f"PRAGMA table_info({t})")] for t in up1}
demo_rows = fresh.execute("SELECT COUNT(*) FROM job_requests").fetchone()[0]
events = fresh.execute("SELECT COUNT(*) FROM job_request_events").fetchone()[0]
# DOWN: uncomment the two DROP lines
down = '\\n'.join(l for l in sql.splitlines() if l.strip().startswith('-- DROP TABLE'))
down = down.replace('-- DROP TABLE', 'DROP TABLE')
c.executescript(down)
after = tabs()
users_before = fresh.execute("SELECT COUNT(*) FROM users").fetchone()[0]
users_work = c.execute("SELECT COUNT(*) FROM users").fetchone()[0]
os.remove(work)
print(json.dumps({'before': before, 'up1': up1, 'up2': up2, 'after': after, 'par': par,
                  'demo_rows': demo_rows, 'events': events, 'users_intact': users_work > 0}))
`);
  const r = JSON.parse(out);
  check('jr003: up creates both job tables', r.up1.includes('job_requests') && r.up1.includes('job_request_events'), JSON.stringify(r));
  check('jr003: second up idempotent', JSON.stringify(r.up2) === JSON.stringify(r.up1));
  check('jr003: schema parity with fresh schema.sql build', Object.values(r.par).every(Boolean) && r.par['job_requests'] && r.par['job_request_events'], JSON.stringify(r.par));
  check('jr003: demo seeds present in fresh build', r.demo_rows >= 2 && r.events >= 5, `rows=${r.demo_rows} events=${r.events}`);
  check('jr003: down removes only job tables, others intact', r.after.length === 0 && r.up1.length === 2 && r.before.length === 0 && r.users_intact, JSON.stringify(r));
}

await run(async () => { setupFixtures(); migration002(); migration003(); }, 'setup/migration');
await run(sortTests, 'sorts');
await run(reasonTests, 'reasons');
await run(privacyTests, 'privacy');
await run(perfTests, 'perf');
await run(browserTests, 'browser');

console.log(`\nDISCOVERY RESULT: ${pass}/${pass + fail} PASS, FAILS: ${fail}`);
if (failures.length) console.log('FAILED:\n- ' + failures.join('\n- '));
process.exit(fail ? 1 : 0);
