// 0.9.1: look and icon rules must not leak from an outer widget onto a nested one. Run: node tests/nest.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const cs = (p, sel, prop, pseudo) => p.evaluate(([s, pr, ps]) => { const c = getComputedStyle(document.querySelector(s), ps || null); return pr.startsWith('--') ? c.getPropertyValue(pr) : c[pr]; }, [sel, prop, pseudo]);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const p = await (await b.newContext({ viewport: { width: 1000, height: 800 } })).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  await p.goto(BASE + 'nest.html'); await sleep(500);
  for (const [tab, id] of [['nb', 'nbx'], ['ns', 'nsx'], ['nl', 'nlx'], ['nc', 'ncx'], ['nh', 'nhx'], ['nd', 'ndx'], ['na', 'nax']]) {
    await p.click(`#${tab}-btn, [aria-controls="${tab}"]`); await sleep(150);
    const btn = `#${id} .pf-btn`;
    ok(await cs(p, btn, 'borderTopLeftRadius') === '0px', `${id}: header is not rounded by the Pills look`, await cs(p, btn, 'borderTopLeftRadius'));
    ok(await cs(p, btn, 'borderTopWidth') === '0px', `${id}: header has no border from the Pills look`, await cs(p, btn, 'borderTopWidth'));
    const ico = await cs(p, `${btn} .pf-icon`, 'maskImage', '::before');
    ok(!/url\(/.test(ico || ''), `${id}: the outer fish icon does not leak`, ico);
  }
  // the outer Pills tabs keep their own shape
  ok(await cs(p, '#nest > .pf-nav > .pf-tab', 'borderTopLeftRadius') !== '0px', 'outer pills tabs are still pills');
  // Chaos: first nested item gets teal, second orange, even inside tabs
  await p.click('[aria-controls="nh"]'); await sleep(150);
  const a1 = await cs(p, '#nhx > .pf-item:nth-child(1)', '--pf-accent'), a2 = await cs(p, '#nhx > .pf-item:nth-child(2)', '--pf-accent');
  ok(a1.trim() !== a2.trim(), 'chaos rotates accents inside tabs', [a1, a2]);
  // header fills across: chaos open header background is not transparent
  ok(await cs(p, '#nhx .pf-btn', 'backgroundColor') !== 'rgba(0, 0, 0, 0)', 'chaos header is filled');
  ok(errors.length === 0, 'no page errors', errors);
  console.log(`nest: ${pass} passed, ${fail} failed`);
  await b.close(); process.exit(fail ? 1 : 0);
})();
