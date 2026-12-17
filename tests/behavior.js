// Stage 4 browser tests: effects, controls, copy-link, hash, remember, numbered, badges. Run: node tests/behavior.js (pages from tests/demo.php at :8766)
const { chromium } = require('playwright');
const fs = require('fs');
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const exp = (p, id) => p.getAttribute('#' + id, 'aria-expanded');
const hidden = (p, id) => p.evaluate((i) => document.getElementById(i).hasAttribute('hidden'), id);
const openIds = (p, root) => p.evaluate((r) => [...document.querySelectorAll(`#${r} > .pf-item > .pf-head > .pf-btn[aria-expanded=true]`)].map((b) => b.getAttribute('aria-controls')), root);
const events = (p) => p.evaluate(() => window.__ev.slice());
const hook = (p) => p.evaluate(() => {
  window.__ev = [];
  ['open', 'close', 'tab'].forEach((n) => document.addEventListener(`pufferfish:${n}`, (e) => window.__ev.push({ n, id: e.detail.id, source: e.detail.source, open: e.detail.open })));
});

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });

  // ---------- main page ----------
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, permissions: ['clipboard-read', 'clipboard-write'], baseURL: BASE });
    const p = await ctx.newPage();
    const errors = [];
    p.on('pageerror', (e) => errors.push(String(e)));
    p.on('console', (m) => { if (m.type() === 'error' && !/404/.test(m.text())) errors.push(m.text()); });
    await p.goto(BASE + 'behavior.html');
    await p.evaluate(() => localStorage.clear());
    await p.reload();
    await hook(p);

    // controls
    ok(await p.evaluate(() => !document.querySelector('#bm > .pf-controls').hidden), 'controls shown by the script on a multi accordion');
    ok(await p.evaluate(() => document.querySelector('#bs > .pf-controls') === null), 'no controls bar on a single-open accordion');
    await p.click('#bm [data-pf-ctl=open]'); await sleep(400);
    ok((await openIds(p, 'bm')).length === 3, 'Open all opens every panel', await openIds(p, 'bm'));
    ok(await p.evaluate(() => document.querySelector('#bm .pf-live').textContent) === 'All sections opened', 'Open all is announced');
    ok((await events(p)).filter((e) => e.source === 'controls').length === 3, 'Open all events carry source controls', await events(p));
    await p.click('#bm [data-pf-ctl=close]'); await sleep(400);
    ok((await openIds(p, 'bm')).length === 0, 'Close all closes every panel');
    ok(await p.evaluate(() => document.querySelector('#bm .pf-live').textContent) === 'All sections closed', 'Close all is announced');
    ok(await p.evaluate(() => location.hash) === '', 'controls never touch the address');

    // numbers and badges
    // The counter text is generated content; its width shows in how far the real text is pushed in.
    const indent = (sel) => p.evaluate((q) => {
      const t = document.querySelector(q);
      const r = document.createRange(); r.selectNodeContents(t.firstChild);
      return Math.round(r.getBoundingClientRect().left - t.getBoundingClientRect().left);
    }, sel);
    ok(await indent('#bm > .pf-item:nth-child(2) .pf-title') > 8, 'numbered: panel titles are pushed in by their number');
    ok(await indent('#bt > .pf-nav > .pf-tab:nth-child(3) .pf-title') > 8, 'numbered tabs: titles are pushed in by their number');
    ok(await indent('#bf > .pf-item:nth-child(1) .pf-title') === 0, 'not numbered: no indent');
    await p.screenshot({ path: '/tmp/pf-shot-behavior.png', clip: { x: 0, y: 0, width: 900, height: 700 } });
    ok(await p.evaluate(() => document.querySelector('#bm .pf-badge').textContent) === 'New', 'badge text');
    ok(await p.evaluate(() => document.querySelector('#bm .pf-badge').getBoundingClientRect().width > 0), 'badge is visible');
    ok(await p.evaluate(() => document.querySelectorAll('#bt .pf-badge').length) === 1, 'tab badge');

    // the controls bar must not shift the chaos colors or the first-item rules
    ok(await p.evaluate(() => { const a = [...document.querySelectorAll('#bch > .pf-item')].map((i) => getComputedStyle(i).getPropertyValue('--pf-accent').trim()); return a[0] !== a[1] && /05b5c3/i.test(a[0]); }), 'chaos colors start at teal even with a controls bar');

    // hash: opening writes the address, closing clears it, history is not filled
    const h0 = await p.evaluate(() => history.length);
    await p.click('#bb-btn'); await sleep(350);
    ok(await p.evaluate(() => location.hash) === '#bb', 'hash set on open');
    await p.click('#bc-btn'); await sleep(350);
    ok(await p.evaluate(() => location.hash) === '#bc', 'hash follows the latest open');
    await p.click('#bc-btn'); await sleep(350);
    ok(await p.evaluate(() => location.hash) === '', 'hash cleared when that panel closes');
    ok(await p.evaluate(() => history.length) === h0, 'no history entries added');
    await p.evaluate(() => { location.hash = '#bs1'; }); await sleep(400);
    ok(await exp(p, 'bs1-btn') === 'true', 'hashchange opens a panel');
    ok((await events(p)).some((e) => e.id === 'bs1' && e.source === 'hash'), 'hash event source');
    // Wayfin puts ids on headers, and a link can point at anything inside a closed panel
    await p.evaluate(() => {
      document.querySelector('#bm > .pf-item:nth-child(3) > .pf-head').id = 'wfhead';
      document.getElementById('bs2').insertAdjacentHTML('afterbegin', '<span id="deepanchor">x</span>');
    });
    await p.evaluate(() => { location.hash = '#wfhead'; }); await sleep(400);
    ok(await exp(p, 'bb-btn') === 'true', 'a link to a panel header (Wayfin id) opens the panel');
    await p.evaluate(() => { location.hash = '#deepanchor'; }); await sleep(400);
    ok(await exp(p, 'bs2-btn') === 'true', 'a link to an anchor inside a closed panel opens it');
    // a click on a link to a panel: ours wins over a template's smooth scroll, and the block's offset is honored
    await p.evaluate(() => {
      document.head.insertAdjacentHTML('beforeend', '<style>[id]{scroll-margin-top:72px}</style>');
      document.getElementById('bm').style.setProperty('--pf-offset', '300px'); document.getElementById('bm').classList.add('pf-offs');
      document.body.insertAdjacentHTML('afterbegin', '<a id="lk" href="#bc">go</a>');
      document.body.insertAdjacentHTML('beforeend', '<div style="height:3000px"></div>');
      document.getElementById('lk').addEventListener('click', (e) => { e.preventDefault(); window.scrollTo(0, document.getElementById('bc').getBoundingClientRect().top + window.scrollY); });
      window.scrollTo(0, 0);
    });
    await p.evaluate(() => { history.replaceState(null, '', location.pathname); });
    await p.click('#lk'); await sleep(900);
    ok(await exp(p, 'bc-btn') === 'true', 'a click on a link to a panel opens it');
    const topAt = await p.evaluate(() => Math.round(document.getElementById('bc-btn').getBoundingClientRect().top));
    ok(topAt >= 295 && topAt <= 305, 'the link click leaves the block offset above the header, past a template scroll script', topAt);
    ok(await p.evaluate(() => location.hash) === '#bc', 'the link click puts the panel in the address');
    ok(await p.evaluate(() => getComputedStyle(document.getElementById('bc-btn')).scrollMarginTop) === '300px', 'the block offset beats a template [id] scroll margin');
    ok(await p.evaluate(() => getComputedStyle(document.getElementById('bs1-btn')).scrollMarginTop) === '72px', 'a block without an offset leaves the template scroll margin alone');
    await ctx.close();
  }

  // ---------- effects ----------
  for (const reduced of [false, true]) {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, reducedMotion: reduced ? 'reduce' : 'no-preference' });
    const p = await ctx.newPage();
    await p.goto(BASE + 'behavior.html');
    await p.evaluate(() => localStorage.clear());
    const tag = reduced ? 'reduced: ' : '';
    const probe = (id) => p.evaluate((i) => {
      const el = document.getElementById(i);
      const a = el.getAnimations();
      return { n: a.length, props: a.length ? Object.keys(a[0].effect.getKeyframes()[0]).filter((k) => !['offset', 'easing', 'composite', 'computedOffset'].includes(k)) : [], hidden: el.hidden, overflow: el.style.overflow };
    }, id);

    await p.click('#bf1-btn');
    let s = await probe('bf1');
    ok(reduced ? s.n === 0 : s.n === 1 && s.props.join() === 'opacity', tag + 'fade opens with opacity only', s);
    await sleep(400);
    s = await probe('bf1');
    ok(s.n === 0 && !s.hidden && s.overflow === '', tag + 'fade finished clean', s);
    await p.click('#bf1-btn');
    s = await probe('bf1');
    ok(s.hidden && s.n === 0, tag + 'fade close is instant (only the opening panel fades)', s);
    await sleep(400);
    ok(await hidden(p, 'bf1') === true, tag + 'fade close ends hidden');

    await p.click('#bn1-btn');
    s = await probe('bn1');
    ok(s.n === 0 && !s.hidden, tag + 'snap: instant, no animation', s);

    await p.click('#bl1-btn');
    s = await probe('bl1');
    ok(reduced ? s.n === 0 : (s.n === 1 && s.props.join() === 'height'), tag + 'slide animates height', s);
    await sleep(400);

    await p.click('#bt-bt2-btn').catch(() => {});
    // tabs fade
    await p.click('#bt > .pf-nav > .pf-tab:nth-child(2)');
    const tf = await p.evaluate(() => document.querySelectorAll('#bt > .pf-panes > .pf-pane.pf-active')[0].getAnimations().length);
    ok(reduced ? tf === 0 : tf === 1, tag + 'tabs fade the new pane in', tf);
    await sleep(350);
    await ctx.close();
  }

  // ---------- copy link ----------
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, permissions: ['clipboard-read', 'clipboard-write'] });
    const p = await ctx.newPage();
    await p.goto(BASE + 'behavior.html');
    await p.evaluate(() => localStorage.clear());
    ok(await p.evaluate(() => document.querySelectorAll('#bm .pf-link').length) === 3, 'a copy-link button per panel');
    ok(await p.evaluate(() => document.querySelector('#bm .pf-link').getAttribute('aria-label')) === 'Copy link to Alpha', 'copy-link label names the panel');
    ok(await p.evaluate(() => document.querySelectorAll('#bf .pf-link').length) === 0, 'no copy-link where it was not asked for');
    await p.click('#bm > .pf-item:nth-child(3) .pf-link'); await sleep(150);
    ok(await p.evaluate(() => navigator.clipboard.readText()) === BASE + 'behavior.html#bb', 'link copied to the clipboard', await p.evaluate(() => navigator.clipboard.readText()));
    ok(await exp(p, 'bb-btn') === 'false', 'copying does not open the panel');
    ok(await p.evaluate(() => document.querySelector('#bm > .pf-live').textContent) === 'Link copied', 'copy is announced');
    ok(await p.evaluate(() => document.querySelector('#bm > .pf-item:nth-child(3) .pf-link').classList.contains('pf-copied')), 'copied state shown');
    await sleep(2000);
    ok(await p.evaluate(() => !document.querySelector('#bm .pf-copied')), 'copied state clears');
    // keyboard
    await p.focus('#bm > .pf-item:nth-child(2) .pf-link');
    await p.keyboard.press('Enter'); await sleep(150);
    ok(await p.evaluate(() => navigator.clipboard.readText()) === BASE + 'behavior.html#ba', 'Enter on the button copies');
    // Wayfin's hook: both fit on the heading line without overlapping
    const gap = await p.evaluate(() => {
      const head = document.querySelector('#bm > .pf-item:nth-child(3) > .pf-head');
      const wf = document.createElement('a');
      wf.className = 'wf-copy'; wf.href = '#bb'; wf.textContent = '#'; wf.style.cssText = 'display:inline-block;width:1.5rem;height:1.5rem';
      head.append(wf); head.classList.add('wf-has-copy');
      const a = wf.getBoundingClientRect(); const l = head.querySelector('.pf-link').getBoundingClientRect(); const i = head.querySelector('.pf-icon').getBoundingClientRect();
      return { overlap: !(a.right <= l.left || a.left >= l.right), wfLeftOfLink: a.right <= l.left, linkLeftOfIcon: l.right <= i.left };
    });
    ok(!gap.overlap && gap.wfLeftOfLink && gap.linkLeftOfIcon, 'copy-link sits between Wayfin\'s hook and the icon', gap);
    await ctx.close();
  }

  // ---------- remember ----------
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 } });
    const p = await ctx.newPage();
    await p.goto(BASE + 'behavior.html');
    await p.evaluate(() => localStorage.clear());
    await p.click('#ba-btn'); await p.click('#bc-btn'); await sleep(350);
    await p.click('#bt > .pf-nav > .pf-tab:nth-child(3)'); await sleep(350);
    const stored = await p.evaluate(() => Object.keys(localStorage));
    ok(stored.length === 2 && stored.every((k) => k.startsWith('pufferfish:/behavior.html:')), 'two entries, keyed by page and block', stored);
    ok(await p.evaluate(() => Object.keys(localStorage).every((k) => !/bf|bn|bl|bs/.test(k))), 'blocks without remember save nothing');
    await p.goto(BASE + 'behavior.html'); // clears the hash left by the last click
    await sleep(100);
    // the click left #bt3 in the address; load without it
    await p.goto(BASE + 'behavior.html?x=1');
    ok(true, 'reload');
    await p.evaluate(() => localStorage.clear());
    await p.goto(BASE + 'behavior.html');
    await p.click('#ba-btn'); await p.click('#bc-btn'); await sleep(350);
    await p.click('#bt > .pf-nav > .pf-tab:nth-child(3)'); await sleep(350);
    await p.evaluate(() => { history.replaceState(null, '', location.pathname); });
    await p.reload();
    await hook(p);
    ok(JSON.stringify(await openIds(p, 'bm')) === '["ba","bc"]', 'accordion state restored', await openIds(p, 'bm'));
    ok(await p.evaluate(() => document.querySelector('#bt > .pf-nav > .pf-tab[aria-selected=true]').id) === 'bt3-btn' || await p.evaluate(() => document.getElementById('bt3').classList.contains('pf-active')), 'tab restored');
    ok(await p.evaluate(() => document.querySelectorAll('#bt .pf-pane:not([hidden])').length) === 1, 'only the restored tab shows');
    // restore is quiet: no animation
    ok(await p.evaluate(() => document.getElementById('ba').getAnimations().length) === 0, 'restoring does not animate');
    // a link beats what was remembered
    await p.goto(BASE + 'behavior.html#bb'); await sleep(300);
    ok((await openIds(p, 'bm')).includes('bb'), 'a link opens its panel on top of the remembered ones', await openIds(p, 'bm'));
    // expired entries are ignored and pruned
    await p.evaluate(() => {
      Object.keys(localStorage).forEach((k) => localStorage.setItem(k, JSON.stringify({ o: ['bb'], a: 'bt2', t: Date.now() - 40 * 864e5, d: 30 })));
      localStorage.setItem('pufferfish:/other:x', JSON.stringify({ o: [], t: Date.now() - 40 * 864e5, d: 30 }));
      localStorage.setItem('unrelated', 'keep');
    });
    await p.goto(BASE + 'behavior.html?y=1'); await sleep(200);
    ok((await openIds(p, 'bm')).length === 0, 'an entry older than the limit is not restored');
    ok(await p.evaluate(() => localStorage.getItem('pufferfish:/other:x')) === null && await p.evaluate(() => localStorage.getItem('unrelated')) === 'keep', 'old entries pruned; other keys untouched');
    // storage blocked: still works
    await p.addInitScript(() => { Object.defineProperty(window, 'localStorage', { get() { throw new Error('blocked'); } }); });
    await p.goto(BASE + 'behavior.html?z=1'); await sleep(200);
    await p.click('#ba-btn'); await sleep(300);
    ok(await exp(p, 'ba-btn') === 'true', 'works when storage is blocked');
    await ctx.close();
  }

  // ---------- deep links through tabs and panels ----------
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 700 } });
    const p = await ctx.newPage();
    const errors = [];
    p.on('pageerror', (e) => errors.push(String(e)));
    await p.goto(BASE + 'behavior.html#bdeep');
    await sleep(400);
    ok(await p.evaluate(() => document.getElementById('bo2').classList.contains('pf-active') && !document.getElementById('bo2').hidden), 'deep link selects the outer tab');
    ok(await exp(p, 'bdeep-btn') === 'true', 'deep link opens the inner panel');
    const vis = await p.evaluate(() => { const r = document.getElementById('bdeep-btn').getBoundingClientRect(); return r.top >= 0 && r.top < innerHeight; });
    ok(vis, 'deep link scrolls the panel into view');
    await p.goto(BASE + 'behavior.html#nothing-here'); await sleep(200);
    ok(errors.length === 0, 'unknown anchors are left alone, no errors', errors);
    await ctx.close();
  }

  // ---------- phone: tabs-as-accordion keeps working with the new code ----------
  {
    const ctx = await b.newContext({ viewport: { width: 400, height: 800 } });
    const p = await ctx.newPage();
    await p.goto(BASE + 'behavior.html#bdeep'); await sleep(400);
    ok(await exp(p, 'bdeep-btn') === 'true', 'phone: deep link opens through the accordion layout');
    ok(await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth) <= 0, 'phone: no sideways scroll with copy-link and controls');
    await ctx.close();
  }

  // ---------- no script, print, axe ----------
  {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 }, javaScriptEnabled: false });
    const p = await ctx.newPage();
    await p.goto(BASE + 'behavior-nojs.html');
    ok(await p.evaluate(() => getComputedStyle(document.querySelector('#bm > .pf-controls')).display) === 'none', 'no script: the controls bar stays hidden');
    ok(await p.evaluate(() => document.querySelectorAll('.pf-link').length) === 0, 'no script: no copy-link buttons');
    await ctx.close();
  }
  for (const page of ['behavior.html', 'behavior-bs.html']) {
    const ctx = await b.newContext({ viewport: { width: 900, height: 1000 } });
    const p = await ctx.newPage();
    await p.goto(BASE + page);
    await p.evaluate(() => localStorage.clear());
    await p.click('#bm [data-pf-ctl=open]'); await sleep(400);
    await p.addScriptTag({ content: axeSrc });
    const res = await p.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'], rules: { 'page-has-heading-one': { enabled: false } } })).violations.map((v) => ({ id: v.id, n: v.nodes.map((x) => x.target.join(' ')).slice(0, 3) })));
    ok(res.length === 0, page + ': axe', res);
    await p.emulateMedia({ media: 'print' });
    ok(await p.evaluate(() => getComputedStyle(document.querySelector('#bm > .pf-controls')).display === 'none' && getComputedStyle(document.querySelector('#bm .pf-link')).display === 'none'), page + ': print hides the controls and link buttons');
    await ctx.close();
  }

  await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
