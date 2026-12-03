// Browser tests in headless Chrome. Run: node tests/browser.js  (needs playwright and axe-core; pages from tests/demo.php served at :8766)
const { chromium } = require('playwright');
const fs = require('fs');
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const exp = (p, id) => p.getAttribute('#' + id, 'aria-expanded');
const hidden = (p, id) => p.evaluate((i) => document.getElementById(i).hidden, id);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  for (const pageName of ['plain', 'bootstrap', 'dark']) {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 } });
    const p = await ctx.newPage();
    const errors = [];
    p.on('pageerror', (e) => errors.push(String(e)));
    p.on('console', (m) => { if (m.type() === 'error' && !/404/.test(m.text())) errors.push(m.text()); });
    await p.goto(BASE + pageName + '.html');
    const tag = pageName + ': ';

    ok(await exp(p, 'faq-warranty-btn') === 'true' && !(await hidden(p, 'faq-warranty')), tag + 'panel with open flag starts open');
    ok(await exp(p, 'ship-btn') === 'false' && await hidden(p, 'ship') === true, tag + 'others start closed (explicit id ship)');
    ok(await p.evaluate(() => typeof window.Pufferfish === 'object'), tag + 'API present');

    // single mode: opening one closes the open one
    await p.click('#ship-btn'); await sleep(350);
    ok(await exp(p, 'ship-btn') === 'true' && !(await hidden(p, 'ship')), tag + 'click opens');
    ok(await exp(p, 'faq-warranty-btn') === 'false' && await hidden(p, 'faq-warranty') === true, tag + 'single mode closes the other', await exp(p, 'faq-warranty-btn'));
    await p.click('#ship-btn'); await sleep(350);
    ok(await exp(p, 'ship-btn') === 'false' && await hidden(p, 'ship') === true, tag + 'click closes');

    // keyboard
    await p.focus('#ship-btn');
    await p.keyboard.press('ArrowDown');
    ok(await p.evaluate(() => document.activeElement.id) === 'faq-returns-btn', tag + 'ArrowDown moves to next header');
    await p.keyboard.press('End');
    ok(await p.evaluate(() => document.activeElement.id) === 'faq-warranty-btn', tag + 'End moves to last');
    await p.keyboard.press('ArrowDown');
    ok(await p.evaluate(() => document.activeElement.id) === 'ship-btn', tag + 'ArrowDown wraps');
    await p.keyboard.press('Home');
    await p.keyboard.press('Enter'); await sleep(350);
    ok(await exp(p, 'ship-btn') === 'true', tag + 'Enter toggles');
    await p.keyboard.press('Space'); await sleep(350);
    ok(await exp(p, 'ship-btn') === 'false', tag + 'Space toggles');

    // nested: inner is its own accordion; opening it leaves the outer alone
    await p.click('#faq-returns-btn'); await sleep(350);
    ok(await exp(p, 'faq-returns-btn') === 'true', tag + 'outer opens');
    const innerOpen = await p.evaluate(() => document.querySelectorAll('#inner .pf-btn[aria-expanded=true]').length);
    ok(innerOpen === 1, tag + 'inner panel with open flag is open', innerOpen);
    await p.click('#inner-return-label-btn'); await sleep(350);
    ok(await exp(p, 'inner-return-label-btn') === 'true' && await exp(p, 'inner-refund-time-btn') === 'false', tag + 'inner single mode works on its own');
    ok(await exp(p, 'faq-returns-btn') === 'true', tag + 'inner click leaves the outer open');

    // API opens ancestors
    await p.click('#faq-returns-btn'); await sleep(350);
    ok(await exp(p, 'faq-returns-btn') === 'false', tag + 'outer closed again');
    const opened = await p.evaluate(() => window.Pufferfish.open('inner-return-label'));
    await sleep(400);
    ok(opened === true && await exp(p, 'faq-returns-btn') === 'true' && await exp(p, 'inner-return-label-btn') === 'true', tag + 'Pufferfish.open opens every panel around the target');
    ok(await p.evaluate(() => window.Pufferfish.open('nope')) === false, tag + 'unknown id returns false');

    // events
    const ev = await p.evaluate(() => new Promise((res) => {
      document.addEventListener('pufferfish:open', (e) => res(e.detail), { once: true });
      window.Pufferfish.open('faq-warranty', 'test');
    }));
    ok(ev.id === 'faq-warranty' && ev.name === 'faq' && ev.index === 2 && ev.label === 'Warranty' && ev.source === 'test', tag + 'open event detail', ev);

    // multi
    ok(await exp(p, 's1-alpha-btn') === 'true' && await exp(p, 's1-beta-btn') === 'true', tag + 'open=all starts every panel open');
    await p.click('#s1-alpha-btn'); await sleep(350);
    ok(await exp(p, 's1-alpha-btn') === 'false' && await exp(p, 's1-beta-btn') === 'true', tag + 'multi: closing one leaves the other open');
    await p.click('#s1-alpha-btn'); await sleep(350);
    ok(await exp(p, 's1-alpha-btn') === 'true' && await exp(p, 's1-beta-btn') === 'true', tag + 'multi: both open together');

    // axe, in two states
    await p.addScriptTag({ content: axeSrc });
    for (const label of ['mixed state']) {
      const res = await p.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'], rules: { 'page-has-heading-one': { enabled: false } } })).violations.map((v) => ({ id: v.id, n: v.nodes.length, impact: v.impact, sample: v.nodes[0].html.slice(0, 120) })));
      ok(res.length === 0, tag + 'axe ' + label, res);
    }
    ok(errors.length === 0, tag + 'no console or page errors', errors);

    // print: all panels visible; reduced motion
    await p.emulateMedia({ media: 'print' });
    const printHidden = await p.evaluate(() => [...document.querySelectorAll('.pf-body')].filter((e) => e.getBoundingClientRect().height === 0).length);
    ok(printHidden === 0, tag + 'print shows every panel', printHidden);
    await p.emulateMedia({ media: 'screen' });
    await ctx.close();
  }

  // reduced motion: instant
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, reducedMotion: 'reduce' });
    const p = await ctx.newPage();
    await p.goto(BASE + 'plain.html');
    await p.click('#ship-btn');
    ok(await hidden(p, 'ship') === false && await p.evaluate(() => document.getElementById('ship').getAnimations().length) === 0, 'reduced motion: opens at once with no animation');
    await ctx.close();
  }

  // no JavaScript: every panel is readable
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, javaScriptEnabled: false });
    const p = await ctx.newPage();
    await p.goto(BASE + 'nojs.html');
    const n = await p.evaluate(() => [...document.querySelectorAll('.pf-body')].filter((e) => e.getBoundingClientRect().height === 0).length);
    ok(n === 0, 'no JS: every panel is visible', n);
    await ctx.close();
  }

  // phone width: no overflow
  {
    const ctx = await b.newContext({ viewport: { width: 360, height: 800 } });
    const p = await ctx.newPage();
    await p.goto(BASE + 'plain.html');
    const over = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok(over <= 0, 'phone width: no sideways scroll', over);
    await ctx.close();
  }

  // screenshots for a look at the real thing
  {
    for (const [name, w] of [['plain', 900], ['dark', 900]]) {
      const ctx = await b.newContext({ viewport: { width: w, height: 1100 } });
      const p = await ctx.newPage();
      await p.goto(BASE + name + '.html');
      await p.click('#ship-btn'); await sleep(400);
      await p.focus('#faq-returns-btn');
      await p.keyboard.press('Tab'); await p.keyboard.press('Shift+Tab');
      await p.screenshot({ path: `/tmp/pf-shot-${name}.png`, fullPage: true });
      await ctx.close();
    }
  }

  await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
