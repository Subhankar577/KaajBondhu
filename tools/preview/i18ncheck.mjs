#!/usr/bin/env node
/**
 * KaajBondhu Phase 8 — i18n string-completeness check (docs/phases/08-inclusive-ux.md).
 *
 * Verifies, offline (no server needed):
 *  1. lang/{en,bn,hi}.php exist and parse to arrays with identical key sets.
 *  2. Every key in includes/i18n.php KB_I18N_JS_KEYS is defined in all locales.
 *  3. Every static __('key') literal in PHP sources is defined in all locales.
 *  4. No empty values; {token} sets match EN in bn/hi.
 *  5. bn/hi values are actually translated (differ from EN) — warnings only,
 *     with a whitelist for brand/loan words that stay identical by design.
 *  6. Missing keys at runtime fall back to EN + log — this script is the
 *     pre-flight gate so the fallback never has to fire in review.
 *
 * Run: node i18ncheck.mjs            (from a copy next to node_modules, e.g. /tmp/kb-qa)
 * Exit: 0 = pass (warnings allowed), 1 = hard failure (missing/empty/parity).
 */
import { readFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = process.argv[2] || process.env.KB_ROOT || '/home/user/KaajBondhu';
const LOCALES = ['en', 'bn', 'hi'];

// Loan words / brand names that legitimately equal EN in bn & hi.
const SAME_OK = new Set([
  'lang.en', 'lang.bn', 'lang.hi',
  'card.demo', 'card.per_day', 'avail.ok',
  'wd.po', 'common.india', 'wd.photo_alt', 'fchip.yrs', 'wd.year', 'wd.years',
  'sort.relevance', 'jr.in_progress',
]);

function phpArrayKeysAndValues(file) {
  const src = readFileSync(file, 'utf8');
  // Strip comments (line) — dict files only have block/line headers.
  const body = src.replace(/\/\*[\s\S]*?\*\//g, '').replace(/^\s*\/\/.*$/gm, '');
  const out = new Map();
  // 'key' => 'value'  |  'key' => ['a', 'b', ...]
  const re = /'((?:[^'\\]|\\.)*)'\s*=>\s*(\[[^\]]*\]|'(?:[^'\\]|\\.)*')/g;
  let m;
  while ((m = re.exec(body))) {
    const key = m[1].replace(/\\'/g, "'").replace(/\\\\/g, '\\');
    let val = m[2];
    if (val.startsWith('[')) {
      val = [...val.matchAll(/'((?:[^'\\]|\\.)*)'/g)].map((x) =>
        x[1].replace(/\\'/g, "'").replace(/\\\\/g, '\\')
      );
    } else {
      val = val.slice(1, -1).replace(/\\'/g, "'").replace(/\\\\/g, '\\');
    }
    out.set(key, val);
  }
  return out;
}

function scanPhpCallSites(dir, acc = new Set()) {
  for (const name of readdirSync(dir)) {
    if (['node_modules', '.git', 'lang', 'tools'].includes(name)) continue;
    const p = join(dir, name);
    const st = statSync(p);
    if (st.isDirectory()) scanPhpCallSites(p, acc);
    else if (name.endsWith('.php')) {
      let src = readFileSync(p, 'utf8');
      src = src.replace(/\/\*[\s\S]*?\*\//g, '').replace(/^\s*\/\/.*$/gm, '');
      for (const m of src.matchAll(/__\(\s*'([a-zA-Z0-9_.]+)'/g)) {
        if (!m[1].endsWith('.')) acc.add(m[1]); // skip dynamic prefixes ('sort.' . $x)
      }
    }
  }
  return acc;
}

function jsManifestKeys(i18nSrc) {
  const start = i18nSrc.indexOf('KB_I18N_JS_KEYS');
  if (start < 0) return new Set();
  const seg = i18nSrc.slice(start, i18nSrc.indexOf('];', start));
  return new Set([...seg.matchAll(/'([a-zA-Z0-9_.]+)'/g)].map((m) => m[1]));
}

function tokens(v) {
  if (typeof v !== 'string') return new Set();
  return new Set([...v.matchAll(/\{(\w+)\}/g)].map((m) => m[1]));
}

let failures = 0;
let warnings = 0;
const fail = (msg) => { failures++; console.log('FAIL  ' + msg); };
const warn = (msg) => { warnings++; console.log('warn  ' + msg); };
const ok = (msg) => console.log('ok    ' + msg);

// 1. load dicts
const dicts = {};
for (const lc of LOCALES) {
  const f = join(ROOT, 'lang', lc + '.php');
  if (!existsSync(f)) { fail(`lang/${lc}.php missing`); continue; }
  dicts[lc] = phpArrayKeysAndValues(f);
  ok(`lang/${lc}.php parsed: ${dicts[lc].size} keys`);
}
if (Object.keys(dicts).length !== LOCALES.length) {
  console.log(`\nRESULT: FAIL (${failures} failures, ${warnings} warnings)`);
  process.exit(1);
}

// 2. parity
const enKeys = [...dicts.en.keys()].sort();
for (const lc of ['bn', 'hi']) {
  const miss = enKeys.filter((k) => !dicts[lc].has(k));
  const extra = [...dicts[lc].keys()].filter((k) => !dicts.en.has(k));
  if (miss.length) fail(`${lc}: missing ${miss.length} keys: ${miss.slice(0, 8).join(', ')}${miss.length > 8 ? '…' : ''}`);
  else ok(`${lc}: full key parity with en (${enKeys.length})`);
  if (extra.length) fail(`${lc}: extra keys not in en: ${extra.slice(0, 8).join(', ')}`);
}

// 3. JS manifest coverage
const i18nSrc = readFileSync(join(ROOT, 'includes', 'i18n.php'), 'utf8');
const jsKeys = jsManifestKeys(i18nSrc);
const missJs = [...jsKeys].filter((k) => k !== 'months.short' && !dicts.en.has(k));
if (missJs.length) fail(`KB_I18N_JS_KEYS not in dict: ${missJs.join(', ')}`);
else ok(`KB_I18N_JS_KEYS covered (${jsKeys.size} keys)`);

// 4. PHP call-site coverage
const callSites = scanPhpCallSites(ROOT);
const missCall = [...callSites].filter((k) => !dicts.en.has(k));
if (missCall.length) fail(`__() call sites not in dict: ${missCall.join(', ')}`);
else ok(`__() call sites covered (${callSites.size} static keys)`);

// 5. empties + token parity
for (const lc of LOCALES) {
  for (const [k, v] of dicts[lc]) {
    if (Array.isArray(v)) { if (v.length !== 12) fail(`${lc}:${k} month array len ${v.length}`); continue; }
    if (!v || !v.trim()) fail(`${lc}:${k} empty value`);
  }
}
for (const k of enKeys) {
  const en = dicts.en.get(k);
  if (Array.isArray(en)) continue;
  const tEn = tokens(en);
  for (const lc of ['bn', 'hi']) {
    const v = dicts[lc].get(k);
    if (Array.isArray(v)) continue;
    const tL = tokens(v);
    const miss = [...tEn].filter((t) => !tL.has(t));
    const extra = [...tL].filter((t) => !tEn.has(t));
    if (miss.length || extra.length)
      fail(`${lc}:${k} token mismatch en=[${[...tEn]}] ${lc}=[${[...tL]}]`);
  }
}
ok('empty-value + {token} parity checked');

// 6. untranslated detection (warning only)
for (const lc of ['bn', 'hi']) {
  const same = enKeys.filter((k) => {
    if (SAME_OK.has(k)) return false;
    const a = dicts.en.get(k), b = dicts[lc].get(k);
    if (Array.isArray(a) || Array.isArray(b)) return false;
    return a === b;
  });
  if (same.length) warn(`${lc}: ${same.length} values identical to EN (verify intentional): ${same.slice(0, 10).join(', ')}${same.length > 10 ? '…' : ''}`);
  else ok(`${lc}: all values differ from EN`);
}

console.log(`\nRESULT: ${failures ? 'FAIL' : 'PASS'} (${failures} failures, ${warnings} warnings) — ${enKeys.length} keys × ${LOCALES.length} locales`);
process.exit(failures ? 1 : 0);
