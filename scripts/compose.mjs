// scripts/compose.mjs
// Image helpers for design reviews (uses Playwright's browser, no image library needed).
//   node scripts/compose.mjs crop <image> <outPrefix> <sliceHeight>       slice a tall image into parts
//   node scripts/compose.mjs compare <out.png> "<Title>" <label>=<image> [<label>=<image> ...]
//        places the images side by side (top-aligned) with a label over each, on white
import { chromium } from 'playwright';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

const [mode, ...rest] = process.argv.slice(2);
const tokens = JSON.parse(readFileSync('resources/design/tokens.json', 'utf8'));
const neutral = tokens.scales.neutral;
const dataUri = (path) => 'data:image/png;base64,' + readFileSync(resolve(path)).toString('base64');
const browser = await chromium.launch();
const page = await browser.newPage();

if (mode === 'crop') {
    const [image, prefix, slice = '1000'] = rest;
    await page.setContent(`<body style="margin:0"><img id="i" src="${dataUri(image)}"></body>`);
    const { width, height } = await page.$eval('#i', (img) => ({ width: img.naturalWidth, height: img.naturalHeight }));
    await page.setViewportSize({ width, height: Number(slice) });
    let index = 0;
    for (let y = 0; y < height; y += Number(slice), index++) {
        await page.evaluate((top) => window.scrollTo(0, top), y);
        await page.screenshot({ path: `${prefix}-${index}.png` });
    }
    console.log(`${index} parts (${width}x${height})`);
} else if (mode === 'compare') {
    const [out, title, ...pairs] = rest;
    const columns = pairs
        .map((pair) => {
            const [label, path] = pair.split(/=(.*)/s);
            return `<figure><figcaption>${label}</figcaption><img src="${dataUri(path)}"></figure>`;
        })
        .join('');
    await page.setViewportSize({ width: 800, height: 600 });
    await page.setContent(`<style>
        body{margin:0;padding:24px;background:${neutral['0']};font:600 18px system-ui;color:${neutral['900']}}
        h1{font-size:22px;margin:0 0 16px}
        .row{display:flex;gap:32px;align-items:flex-start}
        figure{margin:0} figcaption{margin-bottom:8px;font-size:15px;color:${neutral['500']}}
        img{display:block;border:1px solid ${neutral['100']};height:720px;width:auto}
    </style><h1>${title}</h1><div class="row">${columns}</div>`);
    await page.waitForLoadState('load');
    const size = await page.evaluate(() => ({ width: document.body.scrollWidth, height: document.body.scrollHeight }));
    await page.setViewportSize(size);
    await page.screenshot({ path: out, fullPage: true });
    console.log(`${out} ${size.width}x${size.height}`);
}

await browser.close();
