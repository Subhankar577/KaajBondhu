import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';
const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
const routes = ['/index.php','/find-worker.php','/worker-details.php?id=9001','/ai-assistant.php','/login.php','/become-worker.php','/contact.php','/about.php'];
const widths = [360, 430, 768, 1024];
let fails = 0;
for (const w of widths) {
  const page = await browser.newPage({ viewport:{width:w,height:900} });
  for (const r of routes) {
    try {
      await page.goto('http://127.0.0.1:8080'+r, {waitUntil:'domcontentloaded', timeout:25000});
      await page.waitForTimeout(600);
      const res = await page.evaluate(() => ({
        ov: Math.max(0, document.documentElement.scrollWidth - window.innerWidth),
        title: document.title.slice(0,30)
      }));
      const ok = res.ov === 0;
      if (!ok) fails++;
      console.log(`${ok?'OK ':'FAIL'} ${w} ${r} overflow=${res.ov}`);
    } catch(e) { fails++; console.log(`ERR ${w} ${r} ${e.message.slice(0,60)}`); }
  }
  await page.close();
}
console.log(fails===0 ? 'ALL WIDTHS CLEAN' : `FAILURES: ${fails}`);
await browser.close();
