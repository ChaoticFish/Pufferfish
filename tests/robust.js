// 0.10: reveal speeds, pausing media, and a strict Content-Security-Policy. Run: node tests/robust.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const durations = (p) => p.evaluate(() => document.getAnimations().filter((a) => !(a instanceof CSSTransition)).map((a) => Math.round(a.effect.getTiming().duration)));

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const ctx = await b.newContext({ viewport: { width: 1000, height: 800 }, reducedMotion: 'no-preference' });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));

  // ---- speeds, from the tag
  await p.goto(BASE + 'speed.html'); await sleep(400);
  await p.click('#ss-btn');
  ok((await durations(p)).includes(900), 'slidespeed=900 slides open in 900 ms', await durations(p));
  await sleep(1000);
  await p.click('#ss-btn');
  ok((await durations(p)).includes(736), 'closing takes 180/220 of the slide speed', await durations(p));
  await sleep(900);
  await p.click('#sdd-btn');
  ok((await durations(p)).includes(220), 'no tag option, no site setting: the built-in 220 ms', await durations(p));
  await sleep(400);
  await p.click('#sdd-btn');
  ok((await durations(p)).includes(180), 'built-in close is 180 ms', await durations(p));
  await sleep(400);
  await p.click('#szz-btn'); 
  ok((await durations(p)).every((d) => d === 0), 'slidespeed=0 is instant', await durations(p));
  await p.click('#sfa-btn');
  ok((await durations(p)).includes(700), 'fadespeed=700 fades an accordion panel in 700 ms', await durations(p));
  await sleep(900);
  await p.click('#st2-btn, [aria-controls="st2"]');
  ok((await durations(p)).includes(600), 'fadespeed=600 fades a tab in 600 ms', await durations(p));

  // ---- speeds, from the site setting (a rule in the page), and a tag still wins
  await p.goto(BASE + 'speed-site.html'); await sleep(400);
  await p.click('#sdd-btn');
  ok((await durations(p)).includes(640), 'the site slide speed applies', await durations(p));
  await sleep(900);
  await p.click('#ss-btn');
  ok((await durations(p)).includes(900), 'a tag overrides the site slide speed', await durations(p));
  await sleep(1000);
  await p.click('#sfa-btn');
  ok((await durations(p)).includes(700), 'a tag overrides the site fade speed', await durations(p));

  // ---- reduced motion still wins
  const rm = await (await b.newContext({ reducedMotion: 'reduce' })).newPage();
  await rm.goto(BASE + 'speed.html'); await sleep(400);
  await rm.click('#ss-btn');
  ok((await durations(rm)).length === 0, 'reduced motion: no animation at all', await durations(rm));

  // ---- pause media
  const m = await ctx.newPage();
  await m.addInitScript(() => {
    window.__paused = []; window.__pm = [];
    HTMLMediaElement.prototype.pause = function () { window.__paused.push(this.id); };
    Object.defineProperty(HTMLIFrameElement.prototype, 'contentWindow', { get() { const id = this.id; return { postMessage: (msg) => window.__pm.push([id, msg]) }; } });
  });
  await m.goto(BASE + 'media.html'); await sleep(400);
  const got = () => m.evaluate(() => ({ paused: window.__paused.slice(), pm: window.__pm.slice() }));
  await m.click('#mv-btn');
  ok((await got()).paused.length === 0, 'opening a panel pauses nothing');
  await m.click('#mv-btn'); await sleep(300);
  ok((await got()).paused.includes('vid'), 'closing a panel pauses its video', await got());
  await m.click('#mf-btn'); await m.click('#mf-btn'); await sleep(300);
  const pm = (await got()).pm;
  ok(pm.some(([id, x]) => id === 'yt' && /pauseVideo/.test(x)), 'a YouTube frame with enablejsapi=1 is told to pause', pm);
  ok(!pm.some(([id]) => id === 'yt2'), 'a YouTube frame without enablejsapi is left alone', pm);
  ok(pm.some(([id, x]) => id === 'vm' && /"method":"pause"/.test(x)), 'a Vimeo frame is told to pause', pm);
  ok(!pm.some(([id]) => id === 'other'), 'other frames are left alone', pm);
  await m.click('#mq-btn'); await m.click('#mq-btn'); await sleep(300);
  ok(!(await got()).paused.includes('aud'), 'nopause leaves the block alone');
  await m.click('[aria-controls="mb"]'); await sleep(200);
  ok((await got()).paused.includes('tv'), 'leaving a tab pauses its media', await got());

  // ---- strict CSP
  const c = await ctx.newPage();
  await c.addInitScript(() => { window.__v = []; document.addEventListener('securitypolicyviolation', (e) => window.__v.push(e.effectiveDirective + ':' + e.blockedURI)); });
  c.on('pageerror', (e) => errors.push(String(e)));
  await c.goto(BASE + 'csp-attr.html'); await sleep(400);
  const va = await c.evaluate(() => window.__v);
  const accA = await c.evaluate(() => getComputedStyle(document.querySelector('#c1')).getPropertyValue('--pf-accent').trim());
  ok(va.some((x) => /^style-src/.test(x)), 'attribute mode under a strict CSP: inline styles are blocked (the problem)', va);
  ok(!/f77605/.test(accA), 'attribute mode under a strict CSP: the accent is lost', accA);
  await c.goto(BASE + 'csp-sheet.html'); await sleep(400);
  const vs = await c.evaluate(() => window.__v);
  ok(vs.length === 0, 'style block mode under a strict CSP: nothing is blocked', vs);
  const st = await c.evaluate(() => {
    const w = document.querySelector('#c1');
    const g = (el, n) => getComputedStyle(el).getPropertyValue(n).trim();
    const ico = getComputedStyle(w.querySelector('.pf-icon'), '::before');
    return { accent: g(w, '--pf-accent'), slide: g(w, '--pf-slide'), item: g(w.querySelector('.pf-item'), '--pf-accent'), tip: g(document.querySelector('.pf-tipw'), '--pf-accent'), mask: ico.maskImage || ico.webkitMaskImage, inline: document.querySelectorAll('[style]').length };
  });
  ok(/f77605/.test(st.accent), 'style block mode: the block accent applies', st);
  ok(/721a82/.test(st.item), 'style block mode: the panel accent applies', st);
  ok(/05b5c3/.test(st.tip), 'style block mode: the tip accent applies', st);
  ok(st.slide === '333ms', 'style block mode: the tag speed applies', st);
  ok(/url\(/.test(st.mask || ''), 'style block mode: the custom icon applies', st);
  ok(st.inline === 0, 'style block mode: no element carries a style attribute', st.inline);
  await c.click('#c1a-btn'); await sleep(500);
  ok((await c.evaluate(() => window.__v)).length === 0, 'opening a panel under the CSP is not blocked either (the script uses the style API)');
  ok(await c.evaluate(() => document.getElementById('c1a-btn').getAttribute('aria-expanded')) === 'true', 'and it opens');

  ok(errors.length === 0, 'no page errors', errors);
  console.log(`robust: ${pass} passed, ${fail} failed`);
  await b.close();
  process.exit(fail ? 1 : 0);
})();
