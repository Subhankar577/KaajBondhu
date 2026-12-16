import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';
import fs from 'fs';
const axeSource = fs.readFileSync('/tmp/kb-qa/node_modules/axe-core/axe.min.js', 'utf8');
const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
const page = await browser.newPage({ viewport:{width:390,height:844} });
const errs = [];
page.on('console', m => { if (m.type()==='error') errs.push(m.text().slice(0,80)); });
// login admin
await page.goto('http://127.0.0.1:8080/login.php', {waitUntil:'domcontentloaded'});
await page.waitForSelector('#login_id');
await page.fill('#login_id','9000000099'); await page.fill('#login_pw','Admin@1234');
await Promise.all([page.waitForURL(u=>!u.pathname.includes('login'),{timeout:20000}), page.click('button[type=submit]')]);
await page.goto('http://127.0.0.1:8080/admin/admin-logs.php', {waitUntil:'domcontentloaded'});
await page.waitForTimeout(1000);
await page.addScriptTag({content: axeSource});
const res = await page.evaluate(async () => (await window.axe.run(document)).violations.flatMap(v=>v.nodes.map(n=>v.id+' | '+n.target.join(' ')+' | '+((n.any[0]||{}).message||'').slice(0,140))));
console.log('admin-logs axe:', res.length ? res : 'CLEAN', '| console:', errs.length ? errs : 'CLEAN');
await browser.close();
