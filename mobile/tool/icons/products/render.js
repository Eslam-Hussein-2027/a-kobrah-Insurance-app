// Renders the product line icons (*.svg here) to the app's tinted PNG masks:
// assets/images/products/<name>.png at 1x plus 2.0x/, 3.0x/ and 4.0x/ variants.
// The app colours them (Image.color), so the stroke colour in the SVG does not matter.
//
//   node mobile/tool/icons/products/render.js      (needs Node and Playwright with Chromium)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const SIZE = 36; // logical pixels, as drawn on the home cards
const here = __dirname;
const out = path.join(here, '..', '..', '..', 'assets', 'images', 'products');

(async () => {
  const browser = await chromium.launch();
  for (const file of fs.readdirSync(here).filter((f) => f.endsWith('.svg'))) {
    const svg = fs.readFileSync(path.join(here, file), 'utf8');
    for (const scale of [1, 2, 3, 4]) {
      const px = SIZE * scale;
      const page = await browser.newPage({ viewport: { width: px, height: px } });
      await page.setContent(
        `<body style="margin:0">${svg.replace('<svg', `<svg style="width:${px}px;height:${px}px;display:block"`)}</body>`,
      );
      const dir = scale === 1 ? out : path.join(out, `${scale}.0x`);
      fs.mkdirSync(dir, { recursive: true });
      await page.locator('svg').screenshot({ path: path.join(dir, file.replace('.svg', '.png')), omitBackground: true });
      await page.close();
    }
  }
  await browser.close();
})();
