import { chromium } from 'playwright';
import { signIn } from './qa-env.mjs';
const base = 'http://127.0.0.1:8000';
const out = 'docs/design-screenshots/d1-redo';
const pages = [
    ['signin', '/login', 'guest'], ['signup', '/signup', 'guest'], ['landing', '/', 'guest'],
    ['today', '/', 'teacher'], ['register', '/attendance/4?date=2026-09-25', 'teacher'], ['learners', '/learners', 'teacher'],
    ['admin', '/admin', 'admin'], ['ui-kit', '/ui-kit', 'teacher'],
];
const browser = await chromium.launch();
const contexts = {};
for (const [name, path, who] of pages) {
    if (!contexts[who]) {
        contexts[who] = await browser.newContext();
        if (who !== 'guest') await signIn(contexts[who], base, who);
    }
    for (const width of [360, 1280]) {
        const page = await contexts[who].newPage();
        const errors = [];
        page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
        page.on('pageerror', (e) => errors.push(e.message));
        await page.setViewportSize({ width, height: width < 768 ? 780 : 900 });
        await page.goto(base + path, { waitUntil: 'networkidle' });
        await page.waitForTimeout(700);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        // The first screen (what a teacher sees without scrolling), and the full page
        await page.screenshot({ path: `${out}/${name}-${width}.png` });
        await page.screenshot({ path: `${out}/${name}-${width}-full.png`, fullPage: true });
        console.log(name, width, 'overflow', overflow, 'errors', errors.length, errors.join(' | ').slice(0, 200));
        await page.close();
    }
}
await browser.close();
