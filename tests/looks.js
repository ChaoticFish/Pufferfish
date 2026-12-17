// 0.13: Clean Chaos (formerly Chaos) and Appropriate Chaos. Run: node tests/looks.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const cs = (p, sel, prop) => p.evaluate(([s, pr]) => { const c = getComputedStyle(document.querySelector(s)); return pr.startsWith('--') ? c.getPropertyValue(pr) : c[pr]; }, [sel, prop]);

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const errors = [];
  for (const [url, label] of [['looks.html', 'dark page'], ['looks-light.html', 'light page']]) {
    const p = await (await b.newContext({ viewport: { width: 1000, height: 900 } })).newPage();
    p.on('pageerror', (e) => errors.push(String(e)));
    await p.goto(BASE + url); await sleep(500);
    const tag = label + ': ';
    // the old names
    ok(await p.evaluate(() => { const r = document.querySelector('#cca'); return r.classList.contains('pf-look-cleanchaos') && r.classList.contains('pf-look-chaos'); }), tag + 'look=chaos is Clean Chaos and keeps the old class');
    ok(await p.evaluate(() => document.querySelector('#ccb').classList.contains('pf-look-cleanchaos')), tag + 'look=chaotic is Clean Chaos');
    const cc = await p.evaluate(() => [...document.querySelectorAll('#cca > .pf-item')].map((i) => getComputedStyle(i).borderTopColor));
    ok(new Set(cc).size === 4 && (await cs(p, '#cca > .pf-item', 'borderTopWidth')) === '2px', tag + 'Clean Chaos still cycles four colors with 2px borders', cc);
    // Appropriate Chaos
    const it = '#apa > .pf-item';
    ok(await cs(p, it, 'backgroundColor') === 'rgb(248, 240, 234)', tag + 'item is always cream', await cs(p, it, 'backgroundColor'));
    ok(await cs(p, it, 'borderTopWidth') === '3px' && await cs(p, it, 'borderTopColor') === 'rgb(31, 31, 28)', tag + 'ink 3px border');
    ok(await cs(p, it, 'borderTopLeftRadius') === '10px', tag + 'radius 10px');
    const sh = await p.evaluate(() => [...document.querySelectorAll('#apa > .pf-item')].map((i) => getComputedStyle(i).boxShadow));
    ok(sh.every((x) => x !== 'none') && new Set(sh).size === 4, tag + 'hard shadows in four colors', sh);
    ok(/4px 5px 0px 0px/.test(sh[0]) || /4px 5px 0px/.test(sh[0]), tag + 'shadow offsets 4px 5px', sh[0]);
    ok(await p.evaluate(() => { const i = [...document.querySelectorAll('#apa > .pf-item')]; return getComputedStyle(i[0]).transform === 'none' && getComputedStyle(i[1]).transform !== 'none' && getComputedStyle(i[2]).transform !== 'none'; }), tag + 'open item is straight, closed ones tilt');
    const t1 = await cs(p, '#apa > .pf-item:nth-child(2)', 'transform'), t2 = await cs(p, '#apa > .pf-item:nth-child(3)', 'transform');
    ok(t1 !== t2, tag + 'tilts alternate', [t1, t2]);
    ok(await cs(p, '#apa > .pf-item:nth-child(1) .pf-btn', 'backgroundColor') !== 'rgb(31, 31, 28)', tag + 'open header fills with the item color', await cs(p, '#apa > .pf-item:nth-child(1) .pf-btn', 'backgroundColor'));
    ok(await cs(p, '#apa > .pf-item:nth-child(2) .pf-btn', 'backgroundColor') === 'rgb(31, 31, 28)', tag + 'closed header is the ink bar');
    ok(await cs(p, '#apa > .pf-item:nth-child(2) .pf-btn', 'color') === 'rgb(248, 240, 234)', tag + 'closed header text is cream');
    const ff = await cs(p, '#apa > .pf-item:nth-child(2) .pf-btn', 'fontFamily');
    ok(/Caveat/.test(ff), tag + 'header uses the voice font with a fallback', ff);
    ok(await cs(p, '#apa .pf-inner', 'color') === 'rgb(31, 31, 28)' && await cs(p, '#apa .pf-inner', 'backgroundColor') === 'rgb(248, 240, 234)', tag + 'body is ink on cream');
    ok(await cs(p, '#apa .pf-inner a', 'textDecorationLine') === 'underline', tag + 'links are underlined');
    ok(await cs(p, '#apa > .pf-item:nth-child(1) .pf-body', 'visibility') !== 'hidden', tag + 'the open body shows');
    // block accent
    const bs = await p.evaluate(() => [...document.querySelectorAll('#apb > .pf-item')].map((i) => getComputedStyle(i).boxShadow));
    ok(bs[0] === bs[1], tag + 'a block with its own accent keeps one shadow color', bs);
    // the item rotates nowhere when nested
    ok(await cs(p, '#apni > .pf-item:nth-child(1)', 'transform') === 'none', tag + 'nested items are not tilted');
    // behavior still works: a click opens and straightens
    await p.click('#ap2-btn'); await sleep(450);
    ok(await p.getAttribute('#ap2-btn', 'aria-expanded') === 'true', tag + 'click opens');
    ok(await cs(p, '#apa > .pf-item:nth-child(2)', 'transform') === 'none', tag + 'opened item straightens');
    ok(await p.evaluate(() => document.getElementById('apa').classList.contains('pf-look-chaos')) === false, tag + 'Appropriate Chaos does not wear the old class');
    // focus ring
    await p.keyboard.press('Tab'); await p.focus('#ap3-btn');
    const fsh = await cs(p, '#ap3-btn', 'boxShadow');
    ok(/inset/.test(fsh), tag + 'focus shows a two-tone inset ring', fsh);
    // tabs
    ok(await cs(p, '#apt > .pf-nav > .pf-tab[aria-selected=true]', 'backgroundColor') !== 'rgb(248, 240, 234)', tag + 'selected tab is filled with its color');
    ok(await cs(p, '#apt > .pf-nav > .pf-tab:not([aria-selected=true])', 'backgroundColor') === 'rgb(248, 240, 234)', tag + 'other tabs are paper');
    ok(await cs(p, '#apt > .pf-nav > .pf-tab', 'borderTopWidth') === '3px', tag + 'tabs have 3px borders');
    ok(await cs(p, '#apt > .pf-panes', 'backgroundColor') === 'rgb(248, 240, 234)', tag + 'pane box is cream');
    // Open all / Close all stay readable on hover
    const ctl = '#apc > .pf-controls > .pf-ctl >> nth=1';
    ok(await p.locator(ctl).count() === 1, tag + 'the controls show');
    await p.hover(ctl); await sleep(250);
    const hv = await p.evaluate((sel) => { const e = document.querySelector('#apc > .pf-controls > .pf-ctl:nth-child(2)'); const c = getComputedStyle(e); return [c.backgroundColor, c.color]; });
    ok(hv[0] !== hv[1], tag + 'controls: hover label differs from its background', hv);
    await p.mouse.move(0, 0);
    // tip
    await p.hover('[data-pf-tip] >> nth=0'); await sleep(300);
    const tipCls = await p.evaluate(() => [...document.querySelectorAll('.pf-tipw')].map((w) => w.className));
    ok(tipCls.some((c) => /pf-tl-appropriatechaos/.test(c)) && tipCls.some((c) => /pf-tl-cleanchaos/.test(c) && /pf-tl-chaos/.test(c)), tag + 'tip looks, with the old class kept on Clean Chaos', tipCls);
    ok(await p.evaluate(() => { const t = document.querySelector('.pf-tl-appropriatechaos > .pf-tip'); const c = getComputedStyle(t); return c.backgroundColor === 'rgb(248, 240, 234)' && c.borderTopWidth === '2px'; }), tag + 'the Appropriate tip is a cream bubble with an ink border');
    // phone: tabs become an accordion at 360px
    await p.setViewportSize({ width: 360, height: 800 }); await sleep(400);
    ok(await p.evaluate(() => document.getElementById('apt').classList.contains('pf-phone-acc')), tag + 'tabs fold to an accordion on a phone');
    ok(await p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), tag + 'no sideways scroll at 360px', await p.evaluate(() => document.documentElement.scrollWidth));
    ok(await cs(p, '#apt .pf-item .pf-btn', 'backgroundColor') !== 'rgba(0, 0, 0, 0)', tag + 'phone accordion headers are filled');
    if (url === 'looks.html') await p.screenshot({ path: '/tmp/looks-360.png', fullPage: true });
    await p.setViewportSize({ width: 1000, height: 900 }); await sleep(300);
    if (url === 'looks.html') await p.screenshot({ path: '/tmp/looks-1000.png', fullPage: true });
    // reduced motion: no transforms, no transitions
    await p.emulateMedia({ reducedMotion: 'reduce' }); await sleep(200);
    ok(await cs(p, '#apa > .pf-item:nth-child(4)', 'transitionDuration') === '0s', tag + 'reduced motion: no transition', await cs(p, '#apa > .pf-item:nth-child(4)', 'transitionDuration'));
    await p.close();
  }
  ok(!errors.length, 'no page errors', errors);
  await b.close();
  console.log(`looks: ${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
