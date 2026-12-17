// Stage 8 browser tests: icon sets, position, rotation, custom images, scroll offset. Run: node tests/icons.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const pseudo = (p, sel, prop) => p.evaluate(([s, pr]) => getComputedStyle(document.querySelector(s), '::before')[pr], [sel, prop]);
const x = (p, sel) => p.evaluate((s) => document.querySelector(s).getBoundingClientRect().left, sel);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const p = await (await b.newContext({ viewport: { width: 1000, height: 800 } })).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  await p.goto(BASE + 'icons.html'); await sleep(500);

  // fish: a mask, turns when open
  const m = await pseudo(p, '#ic1 .pf-icon', 'maskImage');
  ok(/url\(/.test(m || ''), 'fish icon is drawn with a mask', m);
  const closedT = await pseudo(p, '#ic1 .pf-icon', 'transform');
  await p.click('#f1-btn'); await sleep(400);
  const openT = await pseudo(p, '#f1-btn .pf-icon', 'transform');
  ok(closedT !== openT, 'fish turns when its panel opens', [closedT, openT]);

  // position: start puts the icon before the title
  ok(await x(p, '#ic2 .pf-icon') < await x(p, '#ic2 .pf-title') + 1, 'icon position start: the icon sits left of the title');
  ok(await x(p, '#ic1 .pf-icon') > await x(p, '#ic1 .pf-title'), 'icon at the end by default');
  // the copy-link button stays on the right when the icon is at the start
  const linkRight = await p.evaluate(() => { const l = document.querySelector('#ic2 .pf-link'); const h = document.querySelector('#ic2 .pf-head'); return h.getBoundingClientRect().right - l.getBoundingClientRect().right; });
  ok(linkRight >= 0 && linkRight < 60, 'copy-link stays at the right edge with the icon at the start', linkRight);

  // rotate off: the caret does not turn; rotate on: it does
  const still0 = await pseudo(p, '#n1-btn .pf-icon', 'transform');
  await p.click('#n1-btn'); await sleep(400);
  ok(await pseudo(p, '#n1-btn .pf-icon', 'transform') === still0, 'norotate: the caret stays put when opened');
  const turn0 = await pseudo(p, '#r1-btn .pf-icon', 'transform');
  await p.click('#r1-btn'); await sleep(400);
  ok(await pseudo(p, '#r1-btn .pf-icon', 'transform') !== turn0, 'the caret turns when opened by default');

  // images: mask for svg, open image swaps
  const imgClosed = await pseudo(p, '#i1-btn .pf-icon', 'maskImage');
  ok(/images\/a\.svg/.test(imgClosed || ''), 'custom svg is the closed mask', imgClosed);
  await p.click('#i1-btn'); await sleep(400);
  ok(/images\/b\.svg/.test(await pseudo(p, '#i1-btn .pf-icon', 'maskImage') || ''), 'the open image replaces the closed one');

  // FontAwesome markup: one set rotates, two sets swap
  ok(await p.evaluate(() => document.querySelectorAll('#ic6 .pf-icon i').length) === 1, 'one FontAwesome class set: one element');
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('#ic7 .pf-ic-o')).display) === 'none', 'open twin hidden while closed');
  await p.click('#a2-btn'); await sleep(300);
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('#ic7 .pf-ic-o')).display) !== 'none' && await p.evaluate(() => getComputedStyle(document.querySelector('#ic7 .pf-ic-c')).display) === 'none', 'open twin shows when open, closed one hides');

  // offset: scroll margin from the tag, and a jump lands below it
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('#o1-btn')).scrollMarginTop) === '120px', 'offset reaches scroll-margin-top');
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('#f1-btn')).scrollMarginTop) === '0px', 'no offset means no margin');

  // tabs take the icon on the phone accordion
  const ph = await (await b.newContext({ viewport: { width: 400, height: 800 } })).newPage();
  await ph.goto(BASE + 'icons.html'); await sleep(500);
  ok(await ph.evaluate(() => !!document.querySelector('#ic10.pf-ico-fish') && getComputedStyle(document.querySelector('#ic10 .pf-icon')).display !== 'none'), 'tabs on a phone show the icon after turning into an accordion');

  ok(errors.length === 0, 'no page errors', errors);
  await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
