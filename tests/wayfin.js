// Stage 6 browser tests: Wayfin 1.4.2 beside Pufferfish. Run: node tests/wayfin.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const exp = (p, id) => p.getAttribute('#' + id, 'aria-expanded');
const labels = (p) => p.evaluate(() => [...document.querySelectorAll('.wayfin .wf-link .wf-text')].map((e) => e.textContent.trim()));
const go = (p, label) => p.evaluate((l) => { const a = [...document.querySelectorAll('.wayfin .wf-link')].find((x) => x.textContent.trim() === l); if (a) a.click(); return !!a; }, label);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const c = await b.newContext({ viewport: { width: 1400, height: 900 } });
  const p = await c.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  await p.goto(BASE + 'wayfin.html'); await sleep(900);
  await p.evaluate(() => {
    window.__ev = []; window.__tg = 0;
    ['open', 'close', 'tab'].forEach((n) => document.addEventListener(`pufferfish:${n}`, (e) => window.__ev.push({ n, id: e.detail.id, source: e.detail.source })));
    document.addEventListener('toggle', () => { window.__tg++; }, true);
  });

  const l = await labels(p);
  ['Intro heading', 'Alpha', 'Beta', 'Gamma', 'One', 'Two', 'Middle heading', 'The tab set', 'X1', 'X2', 'X3', 'Last heading'].forEach((x) => ok(l.includes(x), 'menu lists ' + x, l));
  ['Hidden A', 'Hidden B', 'T1', 'T2'].forEach((x) => ok(!l.includes(x), 'menu leaves out ' + x, l));
  ok(await p.evaluate(() => [...document.querySelectorAll('.wayfin .wf-sep, .wayfin [class*=sep]')].some((e) => e.textContent.includes('Group label'))), 'group label shows as a separator');

  // a menu click opens a closed panel
  ok(await exp(p, 'wa2-btn') === 'false', 'Beta starts closed');
  await go(p, 'Beta'); await sleep(900);
  ok(await exp(p, 'wa2-btn') === 'true', 'menu click opens Beta');
  const top = await p.evaluate(() => document.getElementById('wa2-btn').closest('.pf-head').getBoundingClientRect().top);
  ok(top >= 0 && top < 300, 'Beta header is near the top after the jump', top);
  ok((await p.evaluate(() => window.__ev)).some((e) => e.id === 'wa2' && e.source === 'wayfin'), 'event source is wayfin');
  ok(await p.evaluate(() => window.__tg) > 0, 'a toggle event reaches Wayfin');
  // single mode: another jump closes it
  await go(p, 'Gamma'); await sleep(900);
  ok(await exp(p, 'wa3-btn') === 'true' && await exp(p, 'wa2-btn') === 'false', 'single accordion: Gamma opens, Beta closes');
  // a grouped accordion
  await go(p, 'Two'); await sleep(900);
  ok(await exp(p, 'wg2-btn') === 'true', 'menu click opens a panel in a grouped accordion');
  // tab set: one item, scrolls to the strip, nothing breaks
  await go(p, 'The tab set'); await sleep(900);
  ok(await p.evaluate(() => { const r = document.getElementById('wt').getBoundingClientRect(); return r.top < 400 && r.bottom > 0; }), 'the tab set item scrolls to the set');
  // per-tab items
  await go(p, 'X2'); await sleep(900);
  ok(await p.getAttribute('#wx2-btn', 'aria-selected') === 'true', 'wayfin=tabs: menu click shows that tab');
  await go(p, 'X3'); await sleep(900);
  ok(await p.getAttribute('#wx3-btn', 'aria-selected') === 'true' && await p.getAttribute('#wx2-btn', 'aria-selected') === 'false', 'wayfin=tabs: another tab item switches');
  ok(errors.length === 0, 'no page errors', errors);

  // key stepping does not open panels
  await p.evaluate(() => window.scrollTo(0, 0)); await sleep(500);
  await p.evaluate(() => { document.activeElement && document.activeElement.blur(); });
  const before = await p.evaluate(() => document.querySelectorAll('#wa .pf-btn[aria-expanded=true]').length);
  await p.keyboard.press(']'); await sleep(500); await p.keyboard.press(']'); await sleep(500);
  ok(await p.evaluate(() => document.querySelectorAll('#wa .pf-btn[aria-expanded=true]').length) === before, 'stepping with ] does not open panels');
  await c.close();

  // tab order
  const c2 = await b.newContext({ viewport: { width: 1400, height: 900 } });
  const q = await c2.newPage();
  await q.goto(BASE + 'wayfin.html'); await sleep(600);
  ok(await q.evaluate(() => [...document.querySelectorAll('#wx .pf-tab')].every((t) => t.tabIndex === 0)), 'every tab button is in the tab order');
  await q.focus('#wx1-btn'); await q.keyboard.press('Tab');
  ok(await q.evaluate(() => document.activeElement.id) === 'wx2-btn', 'Tab moves to the next tab');
  await q.keyboard.press('Shift+Tab');
  ok(await q.evaluate(() => document.activeElement.id) === 'wx1-btn', 'Shift+Tab moves back');
  await q.keyboard.press('ArrowRight');
  ok(await q.getAttribute('#wx2-btn', 'aria-selected') === 'true', 'arrow keys still select');
  await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
