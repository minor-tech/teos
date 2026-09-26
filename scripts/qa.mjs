// scripts/qa.mjs
// Design QA sweep with Playwright: for each page, screenshots at 360 / 768 / 1280px in light and dark,
// console errors, horizontal page scroll, and an axe accessibility check (serious and critical issues).
//
// Usage:
//   npm run qa -- --pages=ui-kit,login            (names from scripts/qa-pages.json, or paths like /login)
//   npm run qa -- --all --out=docs/design-screenshots
//   Signed-in pages: set TEOS_QA_PHONE and TEOS_QA_PASSWORD (a demo teacher from teos:demo-data),
//   and TEOS_QA_ADMIN_PHONE / TEOS_QA_ADMIN_PASSWORD for super admin pages.
//   --base=http://127.0.0.1:8000  --widths=360,1280  --themes=light  --no-axe  --throttle (slow 4G timing)

import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import { mkdirSync, readFileSync, writeFileSync, existsSync } from 'node:fs';

const args = Object.fromEntries(
    process.argv.slice(2).map((arg) => {
        const [key, ...rest] = arg.replace(/^--/, '').split('=');
        return [key, rest.length ? rest.join('=') : true];
    }),
);

const base = args.base || 'http://127.0.0.1:8000';
const out = args.out || 'storage/app/qa';
const widths = String(args.widths || '360,768,1280').split(',').map(Number);
const themes = String(args.themes || 'light,dark').split(',');
const catalogue = existsSync('scripts/qa-pages.json') ? JSON.parse(readFileSync('scripts/qa-pages.json', 'utf8')) : {};
const names = args.all ? Object.keys(catalogue) : String(args.pages || 'ui-kit').split(',');
const pages = names.map((name) => (name.startsWith('/') ? { name: name.replace(/\W+/g, '-').replace(/^-|-$/g, '') || 'root', path: name, as: 'guest' } : { name, ...catalogue[name] }));

mkdirSync(out, { recursive: true });

const browser = await chromium.launch();
const report = [];

async function signIn(context, who) {
    const phone = who === 'admin' ? process.env.TEOS_QA_ADMIN_PHONE : process.env.TEOS_QA_PHONE;
    const password = who === 'admin' ? process.env.TEOS_QA_ADMIN_PASSWORD : process.env.TEOS_QA_PASSWORD;

    if (!phone || !password) {
        return false;
    }

    const page = await context.newPage();
    await page.goto(base + '/login');
    await page.fill('input[name="login"], input[name="phone"]', phone);
    await page.fill('input[name="password"]', password);
    await Promise.all([page.waitForLoadState('networkidle'), page.click('button[type="submit"]')]);
    await page.close();

    return true;
}

for (const theme of themes) {
    const contexts = {};

    for (const target of pages) {
        const who = target.as || 'guest';

        if (!contexts[who]) {
            contexts[who] = await browser.newContext({ deviceScaleFactor: 1 });
            await contexts[who].addCookies([{ name: 'teos_theme', value: theme, url: base }]);

            if (who !== 'guest' && !(await signIn(contexts[who], who))) {
                console.log(`skip ${target.name}: no ${who} login in the environment`);
                continue;
            }
        }

        for (const width of widths) {
            const page = await contexts[who].newPage();
            await page.setViewportSize({ width, height: width < 768 ? 780 : 900 });
            const errors = [];
            page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
            page.on('pageerror', (error) => errors.push(error.message));

            if (args.throttle) {
                const cdp = await page.context().newCDPSession(page);
                await cdp.send('Network.enable');
                // Chrome DevTools "Slow 4G": 150ms latency, ~1.6 Mbps down, ~0.75 Mbps up
                await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 93750 });
            }

            const started = Date.now();
            const response = await page.goto(base + target.path, { waitUntil: 'networkidle' });
            const loadMs = Date.now() - started;
            const timing = await page.evaluate(() => {
                const nav = performance.getEntriesByType('navigation')[0];
                const paint = performance.getEntriesByName('first-contentful-paint')[0];
                return { domContentLoaded: Math.round(nav.domContentLoadedEventEnd), fcp: paint ? Math.round(paint.startTime) : null, transferKb: Math.round(performance.getEntriesByType('resource').reduce((sum, r) => sum + (r.transferSize || 0), nav.transferSize || 0) / 1024) };
            });
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            const file = `${out}/${target.name}-${width}-${theme}.png`;
            await page.screenshot({ path: file, fullPage: true });

            let axe = null;
            if (!args['no-axe'] && width === widths[0]) {
                const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
                axe = results.violations
                    .filter((violation) => ['serious', 'critical'].includes(violation.impact))
                    .map((violation) => ({ id: violation.id, impact: violation.impact, nodes: violation.nodes.slice(0, 5).map((node) => node.target.join(' ')) }));
            }

            const row = { page: target.name, path: target.path, width, theme, status: response?.status(), loadMs, ...timing, overflowPx: overflow, errors, axe };
            report.push(row);
            console.log(`${target.name} ${width} ${theme}: ${row.status} ${loadMs}ms fcp=${timing.fcp} ${timing.transferKb}KB overflow=${overflow}px errors=${errors.length}${axe ? ' axe=' + axe.length : ''}`);
            for (const violation of axe || []) {
                console.log(`   axe ${violation.impact} ${violation.id}: ${violation.nodes.join(' | ')}`);
            }
            for (const error of errors) {
                console.log(`   console: ${error}`);
            }
            await page.close();
        }
    }

    for (const context of Object.values(contexts)) {
        await context.close();
    }
}

writeFileSync(`${out}/report.json`, JSON.stringify(report, null, 2));
await browser.close();
