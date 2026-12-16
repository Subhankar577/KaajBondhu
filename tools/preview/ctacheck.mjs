import { chromium as pw } from 'playwright-core';
import chromium from '@sparticuz/chromium';
const browser = await pw.launch({ executablePath: await chromium.executablePath(), args: chromium.args, headless: true });
for (const w of [360, 390, 430]) {
  const page = await browser.newPage({ viewport:{width:w,height:844} });
  await page.goto('http://127.0.0.1:8080/index.php', {waitUntil:'networkidle'});
  const r = await page.evaluate(() => {
    const btns = [...document.querySelectorAll('.hero-ctas .btn')].map(b=>{const r=b.getBoundingClientRect();return {y:Math.round(r.y),w:Math.round(r.width),h:Math.round(r.height)};});
    const labels = [...document.querySelectorAll('.cat-card-name')].map(el=>({t:el.textContent.trim().slice(0,14), sw:el.scrollWidth, cw:el.clientWidth}));
    const broken = labels.filter(x=>x.sw>x.cw+1);
    const tabs = [...document.querySelectorAll('.bottom-tab-label')].map(l=>({t:l.textContent, sw:l.scrollWidth, cw:l.clientWidth}));
    return {btns, sameRow: btns[0].y===btns[1].y, brokenLabels: broken, tabOverflow: tabs.filter(x=>x.sw>x.cw+1), overflow: Math.max(0, document.documentElement.scrollWidth - document.documentElement.clientWidth)};
  });
  console.log(w, JSON.stringify(r));
  await page.close();
}
await browser.close();
