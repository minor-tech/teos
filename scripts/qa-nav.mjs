// scripts/qa-nav.mjs
// Sidebar check with Playwright, for every signed-in page in scripts/qa-pages.json at 1280x720 and 1440x900:
// no visible scrollbar, the whole menu fits (or fades at the bottom), exactly one active place in the menu,
// and the top bar's scan badge matches the number of scans waiting on Today.
// Usage: node scripts/qa-nav.mjs [--sizes=1280x720,1440x900]
import { chromium } from 'playwright';
import { readFileSync } from 'node:fs';
import { signIn } from './qa-env.mjs';

const base = process.env.TEOS_QA_BASE || 'http://127.0.0.1:8000';
const arg = process.argv.find((value) => value.startsWith('--sizes='));
const sizes = (arg ? arg.slice(8) : '1280x720,1440x900').split(',').map((size) => size.split('x').map(Number));
const pages = Object.entries(JSON.parse(readFileSync('scripts/qa-pages.json', 'utf8'))).filter(([, page]) => page.as !== 'guest');

// Pages that are not a place in the menu (print views, the More page, the local UI kit).
const noActive = /print|keying|more$|ui-kit/;

const browser = await chromium.launch();
const problems = [];

for (const [width, height] of sizes) {
    const contexts = {};

    for (const [name, page] of pages) {
        if (!contexts[page.as]) {
            contexts[page.as] = await browser.newContext({ viewport: { width, height } });
            await signIn(contexts[page.as], base, page.as);
        }

        const tab = await contexts[page.as].newPage();
        await tab.goto(base + page.path, { waitUntil: 'networkidle' });
        const result = await tab.evaluate(() => {
            const scroll = document.querySelector('[data-teos-sidebar-scroll]');
            const sidebar = document.querySelector('[data-teos-sidebar]');

            if (!scroll || getComputedStyle(sidebar).display === 'none') {
                return null;
            }

            const active = [...sidebar.querySelectorAll('.teos-menu-link.is-active, .teos-menu-sublink.is-active')].map((link) => link.textContent.trim());

            return {
                scrollbar: scroll.offsetWidth - scroll.clientWidth,
                overflow: scroll.scrollHeight - scroll.clientHeight,
                faded: document.querySelector('[data-teos-sidebar-body]').classList.contains('has-more'),
                active,
                // Scans and reminders are places in the top bar (the scan button, the bell).
                topbar: document.querySelector('.teos-topbar [aria-current="page"]')?.getAttribute('aria-label') ?? null,
                badge: document.querySelector('[data-teos-scans-waiting]')?.getAttribute('data-teos-scans-waiting') ?? null,
                scansOnToday: document.querySelector('.teos-stat-small .teos-stat-value')?.textContent.trim() ?? null,
            };
        });
        await tab.close();

        if (!result) {
            continue;
        }

        const where = `${name} ${width}x${height}`;
        const topLevel = result.active.length;

        if (result.scrollbar > 0) {
            problems.push(`${where}: visible scrollbar (${result.scrollbar}px)`);
        }
        if (result.overflow > 0 && !result.faded) {
            problems.push(`${where}: menu is ${result.overflow}px taller than the screen with no fade`);
        }
        if (name === 'today' && result.badge !== result.scansOnToday) {
            problems.push(`${where}: scan badge ${result.badge} but Today shows ${result.scansOnToday} scans to check`);
        }
        if (!noActive.test(name) && topLevel === 0 && !result.topbar) {
            problems.push(`${where}: no active menu item`);
        }
        if (topLevel > 2) {
            problems.push(`${where}: ${topLevel} active items (${result.active.join(', ')})`);
        }

        console.log(`${where}: overflow=${result.overflow}px active=[${result.active.join(' > ') || 'top bar: ' + result.topbar}] badge=${result.badge}`);
    }

    for (const context of Object.values(contexts)) {
        await context.close();
    }
}

await browser.close();
console.log(problems.length ? `\n${problems.length} problems:\n` + problems.join('\n') : '\nNo problems.');
