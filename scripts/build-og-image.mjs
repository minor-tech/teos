// scripts/build-og-image.mjs
// Builds public/og-image.jpg (1200 x 630), the picture shown when a TEOS link is shared on WhatsApp,
// Facebook or X. Colours from resources/design/tokens.json, the font from @fontsource-variable/dm-sans.
// Run: node scripts/build-og-image.mjs

import { chromium } from 'playwright';
import { readFileSync } from 'node:fs';

const tokens = JSON.parse(readFileSync('resources/design/tokens.json', 'utf8'));
const t = tokens.themes.light;
const s = tokens.scales;
const font = readFileSync('node_modules/@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2').toString('base64');

const html = `<!doctype html><html><head><style>
@font-face { font-family: 'DM Sans'; src: url(data:font/woff2;base64,${font}) format('woff2'); font-weight: 100 1000; }
* { box-sizing: border-box; margin: 0; }
body { width: 1200px; height: 630px; font-family: 'DM Sans'; overflow: hidden;
  background: radial-gradient(60% 80% at 85% 20%, ${t.secondary}8C 0%, transparent 60%), linear-gradient(160deg, ${t.primary} 0%, ${t['primary-strong']} 100%); color: ${t['on-primary']}; }
.ring { position: absolute; right: -140px; top: -120px; width: 620px; height: 620px; border-radius: 50%; border: 70px solid ${s.neutral['0']}14; }
.wrap { position: absolute; inset: 0; padding: 80px 90px; display: flex; flex-direction: column; justify-content: space-between; }
.brand { display: flex; align-items: center; gap: 18px; font-size: 40px; font-weight: 700; letter-spacing: 0.04em; }
.mark { width: 64px; height: 64px; }
h1 { font-size: 84px; font-weight: 700; line-height: 1.05; letter-spacing: -0.035em; max-width: 900px; }
h1 span { position: relative; display: inline-block; }
h1 span::after { content: ''; position: absolute; left: -6px; right: -6px; bottom: -10px; height: 20px; border-bottom: 7px solid ${s.secondary['200']}; border-radius: 0 0 50% 50% / 0 0 100% 100%; }
p { font-size: 30px; opacity: 0.92; }
</style></head><body><div class="ring"></div><div class="wrap">
<div class="brand"><svg class="mark" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="${t['on-primary']}"/><path d="M20 14h17l9 9v25a2 2 0 0 1-2 2H20a2 2 0 0 1-2-2V16a2 2 0 0 1 2-2z" fill="${t.primary}"/><path d="M37 14v7a2 2 0 0 0 2 2h7z" fill="${t.secondary}"/><path d="m25 36 5 5 10-11" fill="none" stroke="${t['on-primary']}" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>TEOS</div>
<h1>TEOS does <span>90%</span> of your paperwork</h1>
<p>Registers, mark lists and SBA, done on your phone. For Kenyan Junior School teachers.</p>
</div></body></html>`;

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
await page.setContent(html);
await page.waitForTimeout(300);
await page.screenshot({ path: 'public/og-image.jpg', type: 'jpeg', quality: 86 });
await browser.close();
console.log('public/og-image.jpg written');
