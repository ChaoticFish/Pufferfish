// 0.9.1 browser tests for tips. Run: node tests/tips.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const box = (p, sel) => p.evaluate((s) => { const r = document.querySelector(s).getBoundingClientRect(); return { l: r.left, t: r.top, r: r.right, b: r.bottom }; }, sel);
const word = (t) => `[data-t="${t}"]`;
const tag = (p) => p.evaluate(() => document.querySelectorAll('.pf-tipw').forEach((w) => { w.dataset.t = w.querySelector('.pf-tipt').textContent; }));
const vis = (p, sel) => p.evaluate((s) => { const e = document.querySelector(s); return !!e && !e.hidden && getComputedStyle(e).display !== 'none'; }, sel);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const ctx = await b.newContext({ viewport: { width: 900, height: 700 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  await p.goto(BASE + 'tips.html'); await sleep(400); await tag(p);

  // --- Tooltip: hover opens, leaving closes, the pointer can move onto the bubble
  const g = `${word('glossary')} > .pf-tipt`, gb = `${word('glossary')} > .pf-tip`;
  ok(!await vis(p, gb), 'bubble starts closed');
  await p.hover(g); await sleep(250);
  ok(await vis(p, gb), 'hover opens a tooltip');
  const tb = await box(p, g), bb = await box(p, gb);
  ok(bb.b <= tb.t + 1, 'tooltip opens above the word by default', [bb, tb]);
  ok(bb.l >= 0 && bb.r <= 900, 'bubble stays inside the window', bb);
  const bx = (bb.l + bb.r) / 2, by = (bb.t + bb.b) / 2;
  await p.mouse.move(bx, by + 2, { steps: 6 }); await sleep(300);
  ok(await vis(p, gb), 'the pointer can move onto the bubble without it closing (WCAG 1.4.13 hoverable)');
  await p.mouse.move(5, 650, { steps: 4 }); await sleep(400);
  ok(!await vis(p, gb), 'moving away closes it');

  // --- Keyboard: focus opens, Esc closes without moving focus
  await p.focus(g); await p.keyboard.press('Shift+Tab'); await p.keyboard.press('Tab'); await sleep(200);
  ok(await vis(p, gb), 'keyboard focus opens a tooltip');
  ok(await p.evaluate((s) => document.querySelector(s).getAttribute('aria-describedby') === document.querySelector(s.replace('.pf-tipt', '.pf-tip')).id, g), 'aria-describedby points at the bubble');
  await p.keyboard.press('Escape'); await sleep(100);
  ok(!await vis(p, gb), 'Esc closes it');
  ok(await p.evaluate((s) => document.activeElement === document.querySelector(s), g), 'focus stays on the word after Esc');
  await p.keyboard.press('Tab'); await p.keyboard.press('Shift+Tab'); await sleep(150);
  ok(await vis(p, gb), 'tabbing away and back opens it again');
  await p.keyboard.press('Tab'); await sleep(100);
  ok(!await vis(p, gb), 'leaving the word closes the tooltip');

  // --- Persistent on keyboard focus even when the mouse passes by
  await p.focus(g); await p.keyboard.press('Shift+Tab'); await p.keyboard.press('Tab'); await sleep(150);
  await p.hover(g); await p.mouse.move(5, 650, { steps: 3 }); await sleep(400);
  ok(await vis(p, gb), 'a tip opened by keyboard stays while focus is on it');
  await p.keyboard.press('Escape');

  // --- Sides
  for (const [w, side] of [['below', 'bottom'], ['left', 'start'], ['right', 'end']]) {
    const t = `${word(w)} > .pf-tipt`, bu = `${word(w)} > .pf-tip`;
    await p.hover(t); await sleep(250);
    const a = await box(p, t), c = await box(p, bu);
    const good = side === 'bottom' ? c.t >= a.b - 1 : side === 'start' ? c.r <= a.l + 1 : c.l >= a.r - 1;
    ok(good, `pos=${side} puts the bubble on that side`, [a, c]);
    await p.mouse.move(5, 650); await sleep(300);
  }

  // --- Flip at the top edge (a top tip with no room above opens below)
  const rto = `${word('RTO')} > .pf-tipt`, rtob = `${word('RTO')} > .pf-tip`;
  await p.evaluate(() => window.scrollTo(0, 0));
  await p.hover(rto); await sleep(250);
  { const a = await box(p, rto), c = await box(p, rtob); ok(c.t >= a.b - 1 || c.b <= a.t + 1, 'bubble does not sit on top of the word', [a, c]); ok(c.t >= 0, 'bubble is not cut off at the top', c); }
  await p.mouse.move(5, 650); await sleep(300);

  // --- Nudged back inside at the right edge
  const edge = `${word('edge')} > .pf-tipt`, edgeb = `${word('edge')} > .pf-tip`;
  await p.hover(edge); await sleep(250);
  { const c = await box(p, edgeb); ok(c.r <= 900 - 7 && c.l >= 7, 'a bubble near the edge is nudged back inside', c); ok(c.r - c.l <= 900 * 0.9 + 1, 'max width is 90% of the window', c); }
  await p.mouse.move(5, 650); await sleep(300);

  // --- Toggletip
  const pol = `${word('policy')} > .pf-tipt`, polb = `${word('policy')} > .pf-tip`, poll = `${word('policy')} > .pf-live`;
  ok(await p.evaluate((s) => document.querySelector(s).tagName === 'BUTTON', pol), 'a toggletip word is a real button');
  await p.hover(pol); await sleep(300);
  ok(!await vis(p, polb), 'hover does not open a toggletip');
  await p.click(pol); await sleep(250);
  ok(await vis(p, polb), 'click opens a toggletip');
  ok(await p.evaluate((s) => document.querySelector(s).getAttribute('aria-expanded') === 'true', pol), 'aria-expanded is true');
  ok(/policy/.test(await p.evaluate((s) => document.querySelector(s).textContent, poll)), 'the live region is filled so it is announced', await p.evaluate((s) => document.querySelector(s).textContent, poll));
  await p.keyboard.press('Tab'); await sleep(100);
  ok(await p.evaluate(() => document.activeElement.tagName === 'A' && !!document.activeElement.closest('.pf-tip')), 'Tab reaches the link in the toggletip');
  ok(await vis(p, polb), 'the toggletip stays open while focus is inside it');
  await p.keyboard.press('Escape'); await sleep(100);
  ok(!await vis(p, polb), 'Esc closes the toggletip');
  ok(await p.evaluate((s) => document.activeElement === document.querySelector(s), pol), 'Esc returns focus to the toggletip button');
  ok(await p.evaluate((s) => document.querySelector(s).getAttribute('aria-expanded') === 'false', pol), 'aria-expanded is false again');
  ok(await p.evaluate((s) => document.querySelector(s).textContent === '', poll), 'the live region is cleared');
  await p.keyboard.press('Enter'); await sleep(150);
  ok(await vis(p, polb), 'Enter opens it');
  await p.keyboard.press('Enter'); await sleep(100);
  ok(!await vis(p, polb), 'Enter again closes it');
  await p.keyboard.press('Space'); await sleep(150);
  ok(await vis(p, polb), 'Space opens it');
  await p.keyboard.press('Tab'); await p.keyboard.press('Tab'); await sleep(150);
  ok(!await vis(p, polb), 'tabbing past the link closes it');
  await p.click(pol); await sleep(150);
  await p.mouse.click(5, 650); await sleep(150);
  ok(!await vis(p, polb), 'clicking elsewhere closes it');
  const clk = `${word('clicky')} > .pf-tipt`, clkb = `${word('clicky')} > .pf-tip`;
  await p.click(clk); await sleep(150);
  ok(await vis(p, clkb), 'click= makes a plain-text tip a toggletip');
  await p.click(pol); await sleep(150);
  ok(!await vis(p, clkb) && await vis(p, polb), 'only one tip is open at a time');
  await p.keyboard.press('Escape');

  // --- Looks differ
  const bg = {};
  for (const w of ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8']) {
    const t = `${word(w)} > .pf-tipt`, bu = `${word(w)} > .pf-tip`;
    await p.hover(t); await sleep(220);
    bg[w] = await p.evaluate((s) => { const c = getComputedStyle(document.querySelector(s)); return [c.backgroundColor, c.borderTopWidth, c.borderLeftWidth, c.borderRadius, c.boxShadow].join('|'); }, bu);
    await p.mouse.move(5, 650); await sleep(260);
  }
  ok(new Set(Object.values(bg)).size === 8, 'the eight looks all look different', bg);
  ok(/27, 27, 43/.test(bg.a7), 'dark look is dark', bg.a7);
  ok(/0, 0, 0, 0/.test(bg.a8) && /^rgba\(0, 0, 0, 0\)\|0px\|0px\|0px\|none$/.test(bg.a8), 'bare look has no box styling', bg.a8);

  // --- Inside a dark accordion the tip is dark without asking
  const inn = `${word('inner')} > .pf-tipt`, innb = `${word('inner')} > .pf-tip`;
  await p.hover(inn); await sleep(250);
  { const c = await p.evaluate((s) => getComputedStyle(document.querySelector(s)).backgroundColor, innb); ok(/27, 27, 43/.test(c), 'a boxed tip inside a Dark accordion takes the dark colors', c); }
  await p.mouse.move(5, 650); await sleep(300);

  // --- Closing the panel closes the tip
  await p.hover(inn); await sleep(250);
  await p.click('#tacc-btn-2, #tacc .pf-btn >> nth=1'); await sleep(700);
  ok(!await vis(p, innb), 'a tip is dropped when its panel closes');

  // --- Escaped and code stay text
  const txt = await p.evaluate(() => document.body.textContent);
  ok(txt.includes('Escaped: {tip a|b} and code: {tip a|b}.'), 'escaped tip and code stay as text');

  // --- Flip at the bottom: a bottom tip with no room opens above
  await p.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
  await sleep(150);
  const low = `${word('low')} > .pf-tipt`, lowb = `${word('low')} > .pf-tip`;
  await p.hover(low); await sleep(250);
  { const a = await box(p, low), c = await box(p, lowb); ok(c.b <= a.t + 1 || c.t >= a.b - 1, 'bubble does not cover the word', [a, c]); ok(c.b <= 700, 'bubble is inside the window at the bottom', c); }
  await p.mouse.move(5, 5); await sleep(300);

  // --- Print: the text is printed in brackets after the word
  await p.emulateMedia({ media: 'print' });
  const pr = await p.evaluate(() => { const e = document.querySelector('.pf-tipw > .pf-tip'); const c = getComputedStyle(e); return [c.display, c.position, getComputedStyle(e, '::before').content, getComputedStyle(e, '::after').content]; });
  ok(pr[0] === 'inline' && pr[1] === 'static' && /\(/.test(pr[2]) && /\)/.test(pr[3]), 'print shows the tip text in brackets after the word', pr);
  await p.emulateMedia({ media: 'screen' });

  // --- Touch: a tap opens a tooltip, a second tap closes it, a tap elsewhere closes it
  const tctx = await b.newContext({ viewport: { width: 420, height: 800 }, hasTouch: true, isMobile: true });
  const tp = await tctx.newPage();
  await tp.goto(BASE + 'tips.html'); await sleep(400); await tag(tp);
  await tp.tap(g); await sleep(250);
  ok(await vis(tp, gb), 'a tap opens a tooltip');
  { const c = await box(tp, gb); ok(c.l >= 0 && c.r <= 420, 'phone: the bubble is inside the screen', c); }
  await tp.tap(g); await sleep(200);
  ok(!await vis(tp, gb), 'a second tap closes it');
  await tp.tap(g); await sleep(200);
  await tp.touchscreen.tap(200, 600); await sleep(200);
  ok(!await vis(tp, gb), 'a tap elsewhere closes it');
  await tp.tap(pol); await sleep(250);
  ok(await vis(tp, polb), 'phone: a tap opens a toggletip');
  await tctx.close();

  // --- No script: the text is simply there, in brackets
  const nctx = await b.newContext({ javaScriptEnabled: false, viewport: { width: 900, height: 700 } });
  const np = await nctx.newPage();
  await np.goto(BASE + 'tips-nojs.html'); await sleep(200);
  const nj = await np.evaluate(() => { const e = document.querySelector('.pf-tipw > .pf-tip'); return [getComputedStyle(e).display, getComputedStyle(e).position, getComputedStyle(e, '::before').content, getComputedStyle(e, '::after').content]; });
  ok(nj[0] === 'inline' && nj[1] === 'static' && /\(/.test(nj[2]) && /\)/.test(nj[3]), 'no script: every tip text shows in brackets after its word', nj);
  await nctx.close();

  ok(errors.length === 0, 'no page errors', errors);
  console.log(`tips: ${pass} passed, ${fail} failed`);
  await b.close(); process.exit(fail ? 1 : 0);
})();
