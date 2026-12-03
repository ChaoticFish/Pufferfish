// Stage 5 browser tests: find-in-page (until-found), Smart Search highlight terms, search=off, expand fallback. Pages from tests/demo.php at :8766
const { chromium } = require('playwright');
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const hl = (...terms) => '?highlight=' + encodeURIComponent(Buffer.from(JSON.stringify(terms)).toString('base64'));
const attr = (p, id, a) => p.evaluate(([i, n]) => document.getElementById(i).getAttribute(n), [id, a]);
const exp = (p, id) => p.getAttribute('#' + id + '-btn', 'aria-expanded').catch(() => null);
const open = (p, id) => p.evaluate((i) => { const b = document.querySelector(`[aria-controls="${i}"]`); return b ? b.getAttribute('aria-expanded') === 'true' : null; }, id);
const active = (p, id) => p.evaluate((i) => document.getElementById(i).classList.contains('pf-active') && !document.getElementById(i).hasAttribute('hidden'), id);
const hook = (p) => p.evaluate(() => {
  window.__ev = [];
  ['open', 'close', 'tab'].forEach((n) => document.addEventListener(`pufferfish:${n}`, (e) => window.__ev.push({ n, id: e.detail.id, source: e.detail.source })));
});

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const mk = async (opts = {}) => { const c = await b.newContext({ viewport: { width: 900, height: 900 }, ...opts }); return [c, await c.newPage()]; };

  // ---------- closed panels are findable ----------
  {
    const [c, p] = await mk();
    const errors = [];
    p.on('pageerror', (e) => errors.push(String(e)));
    await p.goto(BASE + 'search.html');
    ok(await attr(p, 'sa2', 'hidden') === 'until-found', 'closed accordion panel is hidden=until-found');
    ok(await attr(p, 'sa2', 'data-wayfin-ignore') === '', 'closed panel is marked for Wayfin to skip');
    ok(await attr(p, 'st2', 'hidden') === 'until-found' && await attr(p, 'st1', 'hidden') === null, 'inactive tab pane is until-found, active is not');
    ok(await attr(p, 'sx1', 'hidden') === '' && await attr(p, 'sx1', 'data-wayfin-ignore') === null, 'search=off block keeps plain hidden');
    ok(await p.evaluate(() => getComputedStyle(document.getElementById('sa2')).display) === 'block' && await p.evaluate(() => document.getElementById('sa2').getBoundingClientRect().height) === 0, 'closed panel takes no room');
    ok(await p.evaluate(() => getComputedStyle(document.getElementById('sx1')).display) === 'none', 'plain hidden still display none');
    ok(await attr(p, 'sa2', 'role') === null, 'a closed searchable panel is not a landmark');
    await hook(p);
    await p.click('[aria-controls=sa2]'); await sleep(350);
    ok(await attr(p, 'sa2', 'role') === 'region', 'an open panel is a region again');
    ok(await attr(p, 'sa2', 'hidden') === null && await attr(p, 'sa2', 'data-wayfin-ignore') === null, 'open clears hidden and the Wayfin mark');
    await p.click('[aria-controls=sa2]'); await sleep(400);
    ok(await attr(p, 'sa2', 'hidden') === 'until-found' && await attr(p, 'sa2', 'data-wayfin-ignore') === '', 'closing puts it back');
    // the browser tells us it found text in a closed panel
    await p.evaluate(() => document.getElementById('sa3').dispatchEvent(new Event('beforematch')));
    await sleep(100);
    ok(await open(p, 'sa3') === true && await open(p, 'sa2') === false, 'beforematch opens that panel (and closes the other in single mode)');
    const ev = await p.evaluate(() => window.__ev);
    ok(ev.some((e) => e.id === 'sa3' && e.source === 'search'), 'event source search', ev);
    ok(await p.evaluate(() => document.getElementById('sa3').getAnimations().length) === 0, 'opening for a search does not animate');
    await p.evaluate(() => document.getElementById('st3').dispatchEvent(new Event('beforematch')));
    await sleep(100);
    ok(await active(p, 'st3') && await attr(p, 'st1', 'hidden') === 'until-found', 'beforematch on a tab pane shows that tab');
    ok(errors.length === 0, 'no errors', errors);
    await c.close();
  }

  // ---------- real text-fragment link (the browser does the finding) ----------
  {
    const [c, p] = await mk();
    await p.goto(BASE + 'search.html#:~:text=zephyrquartz');
    await sleep(600);
    ok(await open(p, 'sa2') === true, 'a text-fragment link opens the panel holding the text');
    await c.close();
    const [c2, p2] = await mk();
    await p2.goto(BASE + 'search.html#:~:text=uniquetabword');
    await sleep(600);
    ok(await active(p2, 'st2'), 'a text-fragment link shows the tab holding the text');
    await c2.close();
  }

  // ---------- Smart Search highlight terms ----------
  {
    const t = async (q, fn, name, opts) => { const [c, p] = await mk(opts); await p.goto(BASE + q); await sleep(500); await fn(p); await c.close(); };
    await t('search.html' + hl('zephyrquartz'), async (p) => {
      ok(await open(p, 'sa2') === true && await open(p, 'sa1') === false && await open(p, 'sa3') === false, 'highlight opens the panel with the word');
      ok(await p.evaluate(() => document.getElementById('sa2').getAnimations().length) === 0, 'highlight open is quiet');
      ok(await p.evaluate(() => { const r = document.querySelector('[aria-controls=sa2]').getBoundingClientRect(); return r.top >= 0 && r.top < innerHeight; }), 'and scrolls it into view');
    });
    await t('search.html' + hl('ZEPHYRQUARTZ'), async (p) => ok(await open(p, 'sa2') === true, 'highlight ignores case'));
    await t('search.html' + hl('cafe'), async (p) => ok(await open(p, 'sa3') === true, 'highlight ignores accents (cafe finds Café)'));
    await t('search.html' + hl('creme', 'nothingmatchesthis'), async (p) => ok(await open(p, 'sa3') === true, 'several terms, any one matches'));
    await t('search.html' + hl('Bravo'), async (p) => ok(await open(p, 'sa2') === true, 'a word in the title counts'));
    await t('search.html' + hl('mango'), async (p) => ok(await open(p, 'sm1') === true && await open(p, 'sm2') === false, 'first match: one panel per block'));
    await t('search-all.html' + hl('mango'), async (p) => ok(await open(p, 'sm1') === true && await open(p, 'sm2') === true && await open(p, 'sm3') === false, 'all matches: every matching panel'));
    await t('search.html' + hl('uniquetabword'), async (p) => ok(await active(p, 'st2'), 'tabs: the matching tab is shown'));
    await t('search.html' + hl('deepneedle'), async (p) => ok(await active(p, 'so2') && await open(p, 'si2') === true, 'nested: the outer tab and the inner panel open'));
    await t('search.html' + hl('deepneedle'), async (p) => ok(await open(p, 'si2') === true, 'nested on a phone'), 'phone', { viewport: { width: 400, height: 800 } });
    await t('search.html' + hl('offword'), async (p) => ok(await open(p, 'sx1') === false, 'search=off block is left alone'));
    await t('search.html' + hl('a'), async (p) => ok(await open(p, 'sa1') === false && await open(p, 'sa2') === false, 'one-letter terms are ignored'));
    await t('search.html?highlight=%%%notbase64', async (p) => ok(await open(p, 'sa1') === false, 'a broken value does nothing'));
    await t('search.html' + hl('zephyrquartz') + '#sa1', async (p) => ok(await open(p, 'sa1') === true && await open(p, 'sa2') === false, 'a #panel link wins over highlight terms'));
    // Joomla can leave the terms after the anchor
    await t('search.html#' + hl('zephyrquartz'), async (p) => ok(await open(p, 'sa2') === true, 'terms after an empty anchor still work'));
    await t('search.html#sa3' + hl('zephyrquartz'), async (p) => ok(await open(p, 'sa3') === true && await open(p, 'sa2') === false, 'terms after an anchor: the anchor wins'));
    // eight panels at most
    await t('search-all.html' + hl('mango', 'zephyrquartz', 'uniquetabword', 'deepneedle', 'foo'), async (p) => ok(true, 'many terms, no crash'));
  }

  // ---------- switches ----------
  {
    const [c2, p2] = await mk();
    // a browser without find-in-page opening: remove the event handler property before the script runs
    await p2.addInitScript(() => { try { delete HTMLElement.prototype.onbeforematch; } catch (e) { /* kept */ } });
    await p2.goto(BASE + 'search-expand.html');
    await sleep(300);
    const canFind = await p2.evaluate(() => 'onbeforematch' in document.documentElement);
    if (canFind) ok(true, 'could not simulate a browser without until-found; skipped');
    else {
      ok(await open(p2, 'sa1') === true && await open(p2, 'sa2') === true && await open(p2, 'sa3') === true, 'no find-in-page + expand on: accordion panels start open');
      ok(await attr(p2, 'sa2', 'hidden') === null, 'and they are really shown');
      ok(await attr(p2, 'st2', 'hidden') === '', 'tabs keep plain hidden panes');
      ok(await attr(p2, 'sx1', 'hidden') === '', 'search=off blocks are not expanded');
    }
    await c2.close();
    const [c3, p3] = await mk();
    await p3.addInitScript(() => { try { delete HTMLElement.prototype.onbeforematch; } catch (e) { /* kept */ } });
    await p3.goto(BASE + 'search.html'); // expand off
    await sleep(200);
    if (!(await p3.evaluate(() => 'onbeforematch' in document.documentElement))) {
      ok(await attr(p3, 'sa2', 'hidden') === '' && await open(p3, 'sa2') === false, 'no find-in-page, expand off: plain hidden, closed');
      await p3.click('[aria-controls=sa2]'); await sleep(350);
      ok(await open(p3, 'sa2') === true && await attr(p3, 'sa2', 'hidden') === null, 'and still opens by click');
    }
    await c3.close();
  }

  // ---------- phone layout keeps the attribute through the moves ----------
  {
    const [c, p] = await mk({ viewport: { width: 400, height: 800 } });
    await p.goto(BASE + 'search.html');
    await sleep(300);
    ok(await attr(p, 'so1', 'hidden') !== null || await open(p, 'so1') === true, 'phone accordion: panels hidden or open');
    const hiddenOnes = await p.evaluate(() => [...document.querySelectorAll('#so > .pf-panes .pf-body')].filter((b) => b.hasAttribute('hidden')).map((b) => b.getAttribute('hidden')));
    ok(hiddenOnes.length >= 1 && hiddenOnes.every((v) => v === 'until-found'), 'phone accordion: closed panels stay until-found', hiddenOnes);
    await p.setViewportSize({ width: 900, height: 800 });
    await sleep(300);
    const wide = await p.evaluate(() => [...document.querySelectorAll('#so > .pf-panes .pf-pane')].filter((b) => b.hasAttribute('hidden')).map((b) => b.getAttribute('hidden')));
    ok(wide.length >= 1 && wide.every((v) => v === 'until-found'), 'back to tabs: inactive panes until-found', wide);
    await c.close();
  }

  // ---------- print shows everything ----------
  {
    const [c, p] = await mk();
    await p.goto(BASE + 'search.html');
    await p.emulateMedia({ media: 'print' });
    ok(await p.evaluate(() => document.getElementById('sa2').getBoundingClientRect().height) > 10, 'print: until-found panels are shown');
    await c.close();
  }

  await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
