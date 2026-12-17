// 0.12: fun effects (fx.js). Run: node tests/fx.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const KONAMI = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];

const iconAnimated = (p, sel) => p.evaluate((s) => { const i = document.querySelector(s); return !!i && i.getAnimations().some((a) => !(a instanceof CSSTransition)); }, sel);
const stars = (p) => p.evaluate(() => document.querySelectorAll('.pf-fxl .pf-fxs').length);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const mk = async (opts) => { const c = await b.newContext({ viewport: { width: 1000, height: 900 }, reducedMotion: 'no-preference', ...(opts || {}) }); const p = await c.newPage(); p.errors = []; p.logs = []; p.on('pageerror', (e) => p.errors.push(String(e))); p.on('console', (m) => p.logs.push(m.text())); return p; };

  // ---- the default page
  let p = await mk();
  await p.goto(BASE + 'fx.html'); await sleep(400);
  ok(p.logs.filter((l) => /Pufferfish .*Hello, curious one/.test(l)).length === 1, 'the console greeting is said once', p.logs);

  // marker puff
  await p.click('#fa1-btn'); await sleep(60);
  ok(await iconAnimated(p, '#fa1-btn .pf-icon'), 'the fish marker puffs when a panel opens');
  await sleep(600);
  await p.click('#fm1-btn'); await sleep(60);
  ok(!(await iconAnimated(p, '#fm1-btn .pf-icon')), 'a chevron marker does not');
  await p.click('#fo1-btn'); await sleep(60);
  ok(!(await iconAnimated(p, '#fo1-btn .pf-icon')), 'fx=off: no puff');
  await p.click('#fo1-btn');

  // poke
  await sleep(2600);
  const headAnim = () => p.evaluate(() => document.querySelector('#fa3-btn').closest('.pf-head').getAnimations().length);
  for (let i = 0; i < 4; i += 1) { await p.click('#fa3-btn'); await sleep(30); }
  ok((await headAnim()) === 0, 'four pokes do nothing');
  await p.click('#fa3-btn'); await sleep(60);
  ok((await headAnim()) > 0, 'the fifth poke makes the header wiggle');
  await sleep(700);
  for (let i = 0; i < 5; i += 1) { await p.click('#fa3-btn'); await sleep(700); }
  ok((await headAnim()) === 0, 'five slow presses are not a poke');

  // sparkles
  await p.click('#fs1-btn'); await sleep(120);
  ok((await stars(p)) === 12, 'sparkles: a burst of twelve stars', await stars(p));
  ok(await p.evaluate(() => document.querySelector('.pf-fxl').getAttribute('aria-hidden') === 'true'), 'the burst is hidden from screen readers');
  await sleep(1400);
  ok((await stars(p)) === 0 && !(await p.$('.pf-fxl')), 'the stars clean up after themselves');
  await p.click('#ft2'.replace('#ft2', '[aria-controls="ft2"]')); await sleep(120);
  ok((await stars(p)) === 12, 'tabs with sparkles burst from the chosen tab');
  await sleep(1400);
  await p.click('#fo1-btn'); await sleep(120);
  ok((await stars(p)) === 0, 'fx=off: no burst');
  await p.click('#fo1-btn');

  // cameo
  await p.click('#fa-ctl-open, [data-pf-ctl=open]'.split(',')[1].trim() === '[data-pf-ctl=open]' ? '#fxa [data-pf-ctl=open]' : ''); await sleep(250);
  ok(await p.evaluate(() => { const f = document.querySelector('#fxa .pf-controls .pf-fxw'); return !!f && f.getAnimations().length > 0 && f.getAttribute('aria-hidden') === 'true' && !!f.querySelector('svg'); }), 'Open all: a cleaner wrasse swims by');
  await sleep(1500);
  ok(!(await p.$('#fxa .pf-fxw')), 'and goes away');
  await p.click('#fxa [data-pf-ctl=close]'); await sleep(250);
  const flip = await p.evaluate(() => { const f = document.querySelector('#fxa .pf-fxw'); return f ? getComputedStyle(f).transform : ''; });
  ok(/matrix\(-/.test(flip), 'Close all: it swims the other way', flip);
  await sleep(1500);
  await p.click('#fxo [data-pf-ctl=open]'); await sleep(250);
  ok(!(await p.$('#fxo .pf-fxw')), 'fx=off: no wrasse');

  // chaos
  const acc = (id) => p.evaluate((i) => document.getElementById(i).closest('.pf-item').style.getPropertyValue('--pf-accent'), id);
  ok((await acc('fc1-btn')) === '', 'chaos: nothing is set until a panel is opened');
  await p.click('#fc1-btn'); await sleep(50);
  ok((await acc('fc1-btn')).includes('--cf-orange'), 'chaos: the first panel moves from teal to the next color', await acc('fc1-btn'));
  await p.click('#fc1-btn'); await p.click('#fc1-btn'); await sleep(50);
  ok((await acc('fc1-btn')).includes('--cf-purple'), 'chaos: and on again the next time it opens', await acc('fc1-btn'));
  await p.click('#fk1-btn'); await sleep(50);
  ok((await acc('fk1-btn')) === '', 'chaos: a block with its own accent keeps it');

  // konami
  await p.evaluate(() => document.activeElement && document.activeElement.blur());
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(await p.evaluate(() => { const t = document.querySelector('.pf-fxt'); return !!t && /Puff/.test(t.textContent) && t.getAttribute('aria-hidden') === 'true'; }), 'Konami: a message appears');
  ok(await p.evaluate(() => Array.from(document.querySelectorAll('.pf-ico-fish .pf-icon')).some((i) => i.getAnimations().some((a) => !(a instanceof CSSTransition)))), 'Konami: the markers ripple');
  await sleep(2400);
  ok(!(await p.$('.pf-fxt')), 'the message goes away');
  // Enter in place of B, A
  for (const k of [...KONAMI.slice(0, 8), 'Enter']) await p.keyboard.press(k);
  await sleep(150);
  ok(await p.evaluate(() => { const t = document.querySelector('.pf-fxt'); return !!t && /Puff/.test(t.textContent); }), 'Konami: Enter in place of B, A works');
  await sleep(2400);
  for (const k of [...KONAMI.slice(0, 7), 'Enter']) await p.keyboard.press(k);
  await sleep(150);
  ok(!(await p.$('.pf-fxt')), 'Konami: Enter too early does nothing');
  await p.focus('#fxin');
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(!(await p.$('.pf-fxt')), 'Konami: typed in a field, nothing happens');
  await p.evaluate(() => document.activeElement.blur());
  for (const k of ['ArrowUp', 'ArrowUp', 'ArrowDown', 'x', ...KONAMI.slice(3)]) await p.keyboard.press(k);
  await sleep(150);
  ok(!(await p.$('.pf-fxt')), 'Konami: a wrong key starts it over');

  // bubble look
  await p.hover('.pf-tl-bubble .pf-tipt'); await sleep(300);
  const bub = await p.evaluate(() => { const t = document.querySelector('.pf-tl-bubble>.pf-tip.pf-on'); if (!t) return null; const s = getComputedStyle(t); return { r: s.borderTopLeftRadius, anim: s.animationName }; });
  ok(bub && bub.r === '24px', 'the bubble look is round', bub);
  ok(bub && bub.anim === 'pf-bub', 'and pops in', bub);
  ok(p.errors.length === 0, 'no page errors', p.errors);

  // ---- a panel opened by a link gets no show
  p = await mk();
  await p.goto(BASE + 'fx-quiet.html#fs2'); await sleep(500);
  ok((await stars(p)) === 0 && !(await iconAnimated(p, '#fs2-btn .pf-icon')), 'opened by a link: no stars, no puff');

  // ---- boring mode
  p = await mk();
  await p.goto(BASE + 'fx-boring.html'); await sleep(400);
  ok(p.logs.filter((l) => /Hello, curious one/.test(l)).length === 0, 'boring: no console greeting');
  await p.click('#fa1-btn'); await p.click('#fs1-btn'); await p.click('#fc1-btn'); await sleep(120);
  ok(!(await iconAnimated(p, '#fa1-btn .pf-icon')) && (await stars(p)) === 0 && (await acc('fc1-btn')) === '', 'boring: no puff, no stars, no color change');
  await p.click('#fxa [data-pf-ctl=open]'); await sleep(250);
  ok(!(await p.$('.pf-fxw')), 'boring: no wrasse');
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(!(await p.$('.pf-fxt')), 'boring: no Konami');
  ok(await p.evaluate(() => document.getElementById('fs1').getAttribute('hidden') === null), 'boring: the panel still opens (sparkles is just a slide)');

  // ---- single switches
  p = await mk();
  await p.goto(BASE + 'fx-eggs.html'); await sleep(400);
  ok(p.logs.filter((l) => /Hello, curious one/.test(l)).length === 0, 'console switched off');
  await p.click('#fa1-btn'); await sleep(60);
  ok(!(await iconAnimated(p, '#fa1-btn .pf-icon')), 'puff switched off');
  await p.click('#fxa [data-pf-ctl=open]'); await sleep(250);
  ok(!(await p.$('.pf-fxw')), 'wrasse switched off');
  await p.click('#fc1-btn'); await sleep(50);
  ok((await acc('fc1-btn')) === '', 'chaos switched off');
  await p.click('#fs1-btn'); await sleep(120);
  ok((await stars(p)) === 12, 'sparkles still work');
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(!!(await p.$('.pf-fxt')), 'Konami still works');

  // ---- sparkles without the effects script: a plain slide
  p = await mk();
  await p.goto(BASE + 'fx-core.html'); await sleep(400);
  await p.click('#fs1-btn'); await sleep(60);
  const durs = await p.evaluate(() => document.getAnimations().filter((a) => !(a instanceof CSSTransition)).map((a) => Math.round(a.effect.getTiming().duration)));
  ok(durs.includes(220) && (await stars(p)) === 0, 'no fx.js: anim=sparkles slides like normal', durs);
  await p.click('[aria-controls="ft2"]'); await sleep(60);
  ok(await p.evaluate(() => document.getElementById('ft2').hidden === false), 'no fx.js: sparkles tabs still switch');

  // ---- reduced motion: nothing moves
  p = await mk({ reducedMotion: 'reduce' });
  await p.goto(BASE + 'fx.html'); await sleep(400);
  await p.click('#fa1-btn'); await p.click('#fs1-btn'); await sleep(100);
  ok(!(await iconAnimated(p, '#fa1-btn .pf-icon')) && (await stars(p)) === 0, 'reduced motion: no puff, no stars');
  for (let i = 0; i < 5; i += 1) { await p.click('#fa3-btn'); await sleep(30); }
  ok((await p.evaluate(() => document.querySelector('#fa3-btn').closest('.pf-head').getAnimations().length)) === 0, 'reduced motion: no wiggle');
  await p.click('#fxa [data-pf-ctl=open]'); await sleep(250);
  ok(!(await p.$('.pf-fxw')), 'reduced motion: no wrasse');
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(!!(await p.$('.pf-fxt')) && !(await p.evaluate(() => Array.from(document.querySelectorAll('.pf-icon')).some((i) => i.getAnimations().some((a) => !(a instanceof CSSTransition))))), 'reduced motion: Konami is the message only');
  await p.click('#fc1-btn'); await sleep(50);
  ok((await acc('fc1-btn')).includes('--cf-orange'), 'reduced motion: the Chaos color step is not motion, so it stays');
  await p.hover('.pf-tl-bubble .pf-tipt'); await sleep(300);
  ok(await p.evaluate(() => { const t = document.querySelector('.pf-tl-bubble>.pf-tip.pf-on'); return !!t && getComputedStyle(t).animationName === 'none'; }), 'reduced motion: the bubble does not pop');

  // ---- a strict policy
  p = await mk();
  const violations = [];
  p.on('console', (m) => { if (/Content Security Policy|Refused to/i.test(m.text())) violations.push(m.text()); });
  await p.goto(BASE + 'fx-csp.html'); await sleep(400);
  await p.click('#fs1-btn'); await sleep(120);
  await p.click('#fxa [data-pf-ctl=open]'); await sleep(250);
  await p.click('#fc1-btn'); await sleep(60);
  ok((await stars(p)) === 12 && !!(await p.$('.pf-fxw')) && (await acc('fc1-btn')).includes('--cf-orange'), 'strict CSP: burst, wrasse and colors all work');
  for (const k of KONAMI) await p.keyboard.press(k);
  await sleep(150);
  ok(!!(await p.$('.pf-fxt')), 'strict CSP: Konami works');
  ok(violations.length === 0 && p.errors.length === 0, 'strict CSP: no violations', [violations, p.errors]);

  console.log(`fx: ${pass} passed, ${fail} failed`);
  await b.close();
  process.exit(fail ? 1 : 0);
})();
