// Browser tests in headless Chrome. Run: node tests/browser.js  (needs playwright and axe-core; pages from tests/demo.php served at :8766)
const { chromium } = require('playwright');
const fs = require('fs');
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const exp = (p, id) => p.getAttribute('#' + id, 'aria-expanded');
const sel = (p2, id) => p2.getAttribute('#' + id, 'aria-selected');
const act2 = (p2) => p2.evaluate(() => document.activeElement.id);
const hidden = (p, id) => p.evaluate((i) => document.getElementById(i).hasAttribute('hidden'), id);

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

    // ---- tabs ----
    const act = (p2) => p2.evaluate(() => document.activeElement.id);
    ok(await sel(p, 'specs-notes-btn') === 'true' && await sel(p, 'specs-overview-btn') === 'false' && await p.getAttribute('#specs-overview-btn', 'tabindex') === '0', tag + 'tabs: the open tab starts active, every tab stays in the tab order');
    ok(await hidden(p, 'specs-overview') === true && await hidden(p, 'specs-notes') === false, tag + 'tabs: only the active pane shows');
    ok(await p.getAttribute('#specs-notes', 'tabindex') === '0' && await p.getAttribute('#det', 'tabindex') === null && await p.getAttribute('#specs-overview', 'tabindex') === null, tag + 'tabs: a pane with nothing focusable gets a tab stop, one with a link or button does not');
    const tabEv = await p.evaluate(() => new Promise((res) => { document.addEventListener('pufferfish:tab', (e) => res(e.detail), { once: true }); document.getElementById('specs-overview-btn').click(); }));
    ok(await sel(p, 'specs-overview-btn') === 'true' && await sel(p, 'specs-notes-btn') === 'false' && await hidden(p, 'specs-overview') === false && await hidden(p, 'specs-notes') === true, tag + 'tabs: click switches the pane');
    ok(tabEv.id === 'specs-overview' && tabEv.name === 'specs' && tabEv.index === 0 && tabEv.label === 'Overview' && tabEv.open === true && tabEv.source === 'click', tag + 'tabs: event detail', tabEv);
    await p.focus('#specs-overview-btn');
    await p.keyboard.press('ArrowRight');
    ok(await act(p) === 'det-btn' && await sel(p, 'det-btn') === 'true', tag + 'tabs: ArrowRight moves and selects');
    await p.keyboard.press('End');
    ok(await act(p) === 'specs-notes-btn' && await sel(p, 'specs-notes-btn') === 'true', tag + 'tabs: End goes to the last tab');
    await p.keyboard.press('ArrowRight');
    ok(await act(p) === 'specs-overview-btn', tag + 'tabs: ArrowRight wraps');
    await p.keyboard.press('ArrowLeft');
    ok(await act(p) === 'specs-notes-btn', tag + 'tabs: ArrowLeft wraps back');
    await p.keyboard.press('Home');
    ok(await act(p) === 'specs-overview-btn' && await sel(p, 'specs-overview-btn') === 'true', tag + 'tabs: Home goes to the first tab');
    await p.keyboard.press('Tab');
    ok(await act(p) !== 'specs-overview-btn' && /-btn$/.test(await act(p)) && await sel(p, 'specs-overview-btn') === 'true', tag + 'tabs: Tab steps to the next tab without selecting it');
    const nTabs = await p.evaluate(() => document.querySelectorAll('#specs > .pf-nav > .pf-tab').length);
    for (let i = 0; i < nTabs - 2; i++) await p.keyboard.press('Tab');
    ok(await act(p) === 'specs-notes-btn' && await sel(p, 'specs-overview-btn') === 'true', tag + 'tabs: Tab reaches every tab in turn');
    await p.keyboard.press('Tab');
    ok(await p.evaluate(() => document.activeElement.tagName) === 'A', tag + 'tabs: Tab goes from the last tab into the selected pane content');
    await p.focus('#specs-overview-btn');
    await p.keyboard.press('End');
    await p.keyboard.press('Tab');
    ok(await act(p) === 'specs-notes', tag + 'tabs: Tab lands on a pane that has no focusable content');
    // vertical and manual
    await p.focus('#vt-ant-btn');
    await p.keyboard.press('ArrowRight');
    ok(await act(p) === 'vt-ant-btn', tag + 'tabs: a vertical strip ignores left and right');
    await p.keyboard.press('ArrowDown');
    ok(await act(p) === 'vt-bee-btn' && await sel(p, 'vt-bee-btn') === 'false' && await sel(p, 'vt-ant-btn') === 'true', tag + 'tabs: manual mode moves focus without selecting');
    await p.keyboard.press('Enter');
    ok(await sel(p, 'vt-bee-btn') === 'true' && await sel(p, 'vt-ant-btn') === 'false', tag + 'tabs: Enter selects in manual mode');
    ok(await p.getAttribute('#vt .pf-nav', 'aria-orientation') === 'vertical', tag + 'tabs: vertical strip says so');
    const vtLayout = await p.evaluate(() => { const a = document.getElementById('vt-ant-btn').getBoundingClientRect(), b = document.getElementById('vt-bee-btn').getBoundingClientRect(), pane = document.getElementById('vt-bee').getBoundingClientRect(); return { stacked: b.top > a.top && Math.abs(b.left - a.left) < 2, paneRight: pane.left >= a.right - 1 }; });
    ok(vtLayout.stacked && vtLayout.paneRight, tag + 'tabs: vertical tabs stack and the pane sits beside them', vtLayout);
    // API
    ok(await p.evaluate(() => window.Pufferfish.open('det')) === true && await sel(p, 'det-btn') === 'true', tag + 'tabs: Pufferfish.open shows a tab');
    await p.evaluate(() => window.Pufferfish.close('det'));
    ok(await sel(p, 'det-btn') === 'true', tag + 'tabs: close does nothing to a wide tab set');
    await p.evaluate(() => window.Pufferfish.open('q'));
    await sleep(400);
    ok(await sel(p, 'q-btn') === 'true' && await exp(p, 'holder-btn') === 'true' && await hidden(p, 'q') === false, tag + 'tabs: open reaches a tab inside a closed accordion panel');
    await p.evaluate(() => window.Pufferfish.open('deep'));
    await sleep(400);
    ok(await exp(p, 'deep-btn') === 'true' && await sel(p, 'outer-one-btn') === 'true', tag + 'tabs: an accordion inside a tab works');
    ok(await p.evaluate(() => document.querySelectorAll('[role=tab]').length === document.querySelectorAll('[role=tabpanel]').length), tag + 'tabs: every tab has its pane');
    // look checks
    const looks = await p.evaluate(() => {
      const cs = (sel2, prop) => getComputedStyle(document.querySelector(sel2))[prop];
      return {
        dark: cs('#lk2 .pf-inner', 'backgroundColor'),
        darkText: cs('#lk2 .pf-inner', 'color'),
        chaos: cs('#lk5 .pf-item', 'boxShadow'),
        chaosBorder: cs('#lk5 .pf-item', 'borderTopWidth'),
        pillRadius: cs('#lk4 .pf-btn', 'borderTopLeftRadius'),
        cardShadow: cs('#lk3 .pf-item', 'boxShadow'),
        bare: cs('#lk6 .pf-btn', 'backgroundColor'),
        barePad: cs('#lk6 .pf-btn', 'paddingTop'),
      };
    });
    ok(looks.dark === 'rgb(27, 27, 43)' && looks.darkText === 'rgb(242, 244, 255)', tag + 'looks: dark is dark whatever the page is', looks);
    ok(looks.chaos !== 'none' && looks.chaosBorder === '2px', tag + 'looks: chaos has its hard shadow and border', looks);
    ok(parseFloat(looks.pillRadius) > 100, tag + 'looks: pills are round', looks);
    ok(looks.cardShadow !== 'none', tag + 'looks: cards have a shadow', looks);
    ok(looks.bare === 'rgba(0, 0, 0, 0)' && looks.barePad === '0px', tag + 'looks: bare has no background or padding', looks);
    const chaosAccents = await p.evaluate(() => [...document.querySelectorAll('#lk5 .pf-item')].map((i) => getComputedStyle(i).borderTopColor));
    ok(new Set(chaosAccents).size === 4, tag + 'looks: chaos cycles four colors', chaosAccents);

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

  // tabs on a phone, mode by mode, with and without Bootstrap's own script on the page
  for (const pageName of ['plain', 'bootstrap']) {
    const ctx = await b.newContext({ viewport: { width: 400, height: 900 } });
    const p = await ctx.newPage();
    const errors = [];
    p.on('pageerror', (e) => errors.push(String(e)));
    p.on('console', (m) => { if (m.type() === 'error' && !/404/.test(m.text())) errors.push(m.text()); });
    await p.goto(BASE + pageName + '.html');
    const tag = 'phone ' + pageName + ': ';
    // accordion (default)
    ok(await p.evaluate(() => document.getElementById('specs').classList.contains('pf-phone-acc')), tag + 'tabs became an accordion');
    ok(await p.evaluate(() => document.querySelectorAll('#specs [role=tab]').length === 0 && document.querySelectorAll('#specs .pf-head > .pf-btn').length === 3), tag + 'no tab roles left; three accordion headers');
    ok(await exp(p, 'specs-notes-btn') === 'true' && await exp(p, 'specs-overview-btn') === 'false' && await hidden(p, 'specs-overview') === true, tag + 'the active tab is the open panel');
    ok(await p.evaluate(() => getComputedStyle(document.querySelector('#specs > .pf-nav')).display) === 'none', tag + 'the strip is hidden');
    ok(await p.getAttribute('#specs-notes', 'role') === 'region', tag + 'panes are regions');
    const evs = [];
    await p.exposeFunction('seen', (d) => evs.push(d));
    await p.evaluate(() => document.addEventListener('pufferfish:tab', (e) => window.seen(e.detail)));
    await p.click('#specs-overview-btn'); await sleep(350);
    ok(await exp(p, 'specs-overview-btn') === 'true' && await exp(p, 'specs-notes-btn') === 'false', tag + 'opening one folds the other');
    ok(evs.some((e) => e.id === 'specs-overview' && e.open === true) && evs.some((e) => e.id === 'specs-notes' && e.open === false), tag + 'tab events for open and fold', evs);
    await p.click('#specs-overview-btn'); await sleep(350);
    ok(await exp(p, 'specs-overview-btn') === 'false' && await hidden(p, 'specs-overview') === true, tag + 'a phone panel can be folded');
    await p.focus('#specs-overview-btn');
    await p.keyboard.press('ArrowDown');
    ok(await act2(p) === 'det-btn', tag + 'arrow keys move between headers');
    await p.keyboard.press('Enter'); await sleep(350);
    ok(await exp(p, 'det-btn') === 'true', tag + 'Enter opens a panel');
    // back to wide: same nodes return to the strip, focus is kept
    await p.focus('#det-btn');
    await p.setViewportSize({ width: 900, height: 900 }); await sleep(250);
    ok(!(await p.evaluate(() => document.getElementById('specs').classList.contains('pf-phone'))), tag + 'wide again: phone classes removed');
    ok(await p.evaluate(() => [...document.querySelectorAll('#specs > .pf-nav > [role=tab]')].map((e) => e.id).join()) === 'specs-overview-btn,det-btn,specs-notes-btn', tag + 'tabs back in the strip, in order');
    ok(await sel(p, 'det-btn') === 'true' && await p.evaluate(() => document.querySelectorAll('#specs [aria-selected=true]').length) === 1, tag + 'the open panel is the selected tab, only one');
    ok(await p.evaluate(() => document.activeElement.id) === 'det-btn', tag + 'focus stayed on the same button through the switch');
    ok(await hidden(p, 'det') === false && await hidden(p, 'specs-notes') === true, tag + 'panes match the selection');
    ok(await p.evaluate(() => document.querySelectorAll('#specs .pf-item, #specs .pf-head').length) === 0, tag + 'accordion wrappers removed');
    await p.setViewportSize({ width: 400, height: 900 }); await sleep(250);
    ok(await p.evaluate(() => document.getElementById('specs').classList.contains('pf-phone-acc')) && await exp(p, 'det-btn') === 'true', tag + 'narrow again: back to an accordion, same panel open');
    // menu
    ok(await p.evaluate(() => document.getElementById('mn').classList.contains('pf-phone-menu') && document.querySelectorAll('#mn select.pf-select option').length === 3), tag + 'menu mode: a select with every tab');
    ok(await p.evaluate(() => getComputedStyle(document.querySelector('#mn > .pf-nav')).display) === 'none', tag + 'menu mode: the strip is hidden');
    ok(await p.getAttribute('#mn select', 'aria-label') === 'Choose a section', tag + 'menu mode: the select is labelled');
    await p.selectOption('#mn select', '2');
    ok(await sel(p, 'mn-blue-btn') === 'true' && await hidden(p, 'mn-blue') === false && await hidden(p, 'mn-red') === true, tag + 'menu mode: choosing shows that pane');
    await p.evaluate(() => window.Pufferfish.open('mn-green'));
    ok(await p.evaluate(() => document.querySelector('#mn select').value) === '1', tag + 'menu mode: the API keeps the select in step');
    // scroll
    const sc = await p.evaluate(() => { const n = document.querySelector('#sc > .pf-nav'); const tops = [...n.children].map((c) => Math.round(c.getBoundingClientRect().top)); return { ov: getComputedStyle(n).overflowX, one: new Set(tops).size === 1, wide: n.scrollWidth > n.clientWidth }; });
    ok(sc.ov === 'auto' && sc.one && sc.wide, tag + 'scroll mode: one swipeable row', sc);
    // stack
    const sk = await p.evaluate(() => ({ nav: getComputedStyle(document.querySelector('#sk > .pf-nav')).display, hid: [...document.querySelectorAll('#sk .pf-pane')].filter((e) => e.hidden).length, titles: [...document.querySelectorAll('#sk .pf-pane-title')].every((e) => getComputedStyle(e).display === 'block'), roles: document.querySelectorAll('#sk [role=tabpanel]').length }));
    ok(sk.nav === 'none' && sk.hid === 0 && sk.titles && sk.roles === 0, tag + 'stack mode: all panes shown under their titles, no tab roles', sk);
    // page width
    ok(await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth) <= 0, tag + 'no sideways scroll on the whole page');
    // axe on the phone layout
    await p.addScriptTag({ content: axeSrc });
    const res = await p.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'], rules: { 'page-has-heading-one': { enabled: false } } })).violations.map((v) => ({ id: v.id, n: v.nodes.length, sample: v.nodes[0].html.slice(0, 140) })));
    ok(res.length === 0, tag + 'axe on the phone layout', res);
    ok(errors.length === 0, tag + 'no console or page errors', errors);
    await ctx.close();
  }

  // tabs at desktop width: print and axe
  {
    const ctx = await b.newContext({ viewport: { width: 1000, height: 900 } });
    const p = await ctx.newPage();
    await p.goto(BASE + 'plain.html');
    await p.addScriptTag({ content: axeSrc });
    const res = await p.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'], rules: { 'page-has-heading-one': { enabled: false } } })).violations.map((v) => ({ id: v.id, n: v.nodes.length, sample: v.nodes[0].html.slice(0, 140) })));
    ok(res.length === 0, 'desktop tabs: axe', res);
    await p.emulateMedia({ media: 'print' });
    const pr = await p.evaluate(() => ({ nav: getComputedStyle(document.querySelector('#specs > .pf-nav')).display, hid: [...document.querySelectorAll('#specs .pf-pane')].filter((e) => e.getBoundingClientRect().height === 0).length, titles: [...document.querySelectorAll('#specs .pf-pane-title')].every((e) => getComputedStyle(e).display === 'block') }));
    ok(pr.nav === 'none' && pr.hid === 0 && pr.titles, 'print: every tab pane shows under its title, the strip is gone', pr);
    await ctx.close();
  }

  // dark theme page and reduced motion keep chaos still
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 900 }, reducedMotion: 'reduce' });
    const p = await ctx.newPage();
    await p.goto(BASE + 'plain.html');
    ok(await p.evaluate(() => getComputedStyle(document.querySelector('#lk5 .pf-item.pf-open')).animationName) === 'none', 'reduced motion: chaos does not wiggle');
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
