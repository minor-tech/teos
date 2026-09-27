// scripts/qa-viewport.mjs
// One screenshot at an exact viewport, plus the sidebar's scroll size and any console errors.
// Usage: node scripts/qa-viewport.mjs <path> <width> <height> <out.png> [guest|teacher|admin] [cookie=value]
import { chromium } from 'playwright';
import { signIn } from './qa-env.mjs';
const [path, w, h, out, who = 'teacher', extra] = process.argv.slice(2);
const base = process.env.TEOS_QA_BASE || 'http://127.0.0.1:8000';
const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: +w, height: +h } });
if (who !== 'guest') await signIn(context, base, who);
if (extra) { const [n, v] = extra.split('='); await context.addCookies([{ name: n, value: v, url: base }]); }
const page = await context.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push(e.message));
page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
await page.goto(base + path, { waitUntil: 'networkidle' });
await page.waitForTimeout(300);
const info = await page.evaluate(() => {
  const s = document.querySelector('[data-teos-sidebar-scroll]');
  return s ? { scrollH: s.scrollHeight, clientH: s.clientHeight, sbW: s.offsetWidth - s.clientWidth } : null;
});
await page.screenshot({ path: out });
console.log(JSON.stringify({ info, errors }));
await browser.close();
