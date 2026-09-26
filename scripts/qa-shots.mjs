// scripts/qa-shots.mjs
// Screen-sized screenshots down one page (for looking closely at a phone layout).
// Usage: node scripts/qa-shots.mjs /ui-kit 360 light [out-prefix]
import { chromium } from 'playwright';

const [path = '/', width = '360', theme = 'light', prefix = 'storage/app/qa/shot'] = process.argv.slice(2);
const base = process.env.TEOS_QA_BASE || 'http://127.0.0.1:8000';
const height = Number(width) < 768 ? 780 : 900;
const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: Number(width), height }, deviceScaleFactor: 1 });
await context.addCookies([{ name: 'teos_theme', value: theme, url: base }]);

if (process.env.TEOS_QA_PHONE) {
    const login = await context.newPage();
    await login.goto(base + '/login');
    await login.fill('input[name="login"]', process.env.TEOS_QA_PHONE);
    await login.fill('input[name="password"]', process.env.TEOS_QA_PASSWORD);
    await Promise.all([login.waitForLoadState('networkidle'), login.click('button[type="submit"]')]);
    await login.close();
}

const page = await context.newPage();
await page.goto(base + path, { waitUntil: 'networkidle' });
const total = await page.evaluate(() => document.documentElement.scrollHeight);
let index = 0;
for (let y = 0; y < total && index < 12; y += height - 60, index++) {
    await page.evaluate((top) => window.scrollTo(0, top), y);
    await page.waitForTimeout(150);
    await page.screenshot({ path: `${prefix}-${index}.png` });
}
console.log(`${index} shots, page height ${total}px`);
await browser.close();
