// 0.11: the tag checker button and results. Run: node tests/checker.js
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const SRC = fs.readFileSync(path.join(__dirname, '../plg_content_pufferfish/media/js/checker.js'), 'utf8');
let pass = 0, fail = 0;
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };

const PAGE = `<!doctype html><html><body>
<div class="pf-check" data-url="/ajax?x=1" data-s-working="Checking…" data-s-clean="No problems found." data-s-found="Problems in %n items (%t checked):" data-s-error="The check could not run." data-s-why="What the server said:" data-s-edit="Edit" data-s-article="Article" data-s-module="Module">
<button type="button" class="pf-check-go">Check my tags</button><div class="pf-check-out" role="status" aria-live="polite"></div></div>
<script>${SRC}</script></body></html>`;

(async () => {
  const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const p = await (await b.newContext()).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  let calls = [];
  let mode = 'found';

  await p.route('http://t.test/**', (route) => {
    const u = new URL(route.request().url());
    if (u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: PAGE });
    calls.push(u.search);
    const phase = u.searchParams.get('phase');
    const after = u.searchParams.get('after');
    const json = (d, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(d && d.success && d.data && !Array.isArray(d.data) ? Object.assign({}, d, { data: [d.data] }) : d) });
    if (mode === 'error') return json({ success: false, message: 'Call to undefined method X::y()', data: null }, 500);
    if (mode === 'clean') return json({ success: true, data: { done: true, phase: 'module', after: 0, scanned: 2, total: 2, items: [] } });
    if (phase === 'article' || phase === '') {
      return json({ success: true, data: { done: false, phase: after === '0' ? 'article' : 'module', after: after === '0' ? 5 : 0, scanned: after === '0' ? 2 : 1, total: 5, items: after === '0' ? [{ phase: 'article', id: 5, title: '<img src=x onerror=window.__x=1>', edit: '/edit/5', notes: [{ code: 'UNCLOSED', text: 'never closed' }, { code: 'X', text: '' }] }] : [] } });
    }
    return json({ success: true, data: { done: true, phase: 'module', after: 0, scanned: 2, total: 0, items: [{ phase: 'module', id: 7, title: 'Mod', edit: '/edit/m7', notes: [{ code: 'ORPHAN_ITEM', text: 'orphan' }] }] } });
  });

  await p.goto('http://t.test/');
  await p.click('.pf-check-go');
  await p.waitForFunction(() => document.querySelectorAll('.pf-check-out li li').length >= 2);
  const out = await p.textContent('.pf-check-out');
  ok(/Problems in 2 items \(5 checked\)/.test(out), 'the summary counts items and rows', out);
  ok(out.includes('Article 5') && out.includes('Module 7: Mod'), 'items are labelled by kind');
  ok(out.includes('never closed') && out.includes('orphan'), 'notes are listed');
  ok((await p.$$('.pf-check-out li li')).length === 2, 'a note with no text is skipped');
  ok(await p.evaluate(() => window.__x === undefined) && !(await p.$('.pf-check-out img')), 'titles are text, never markup');
  ok((await p.getAttribute('.pf-check-out a', 'href')) === '/edit/5', 'edit links point at the item');
  ok(!(await p.isDisabled('.pf-check-go')), 'the button is back on after the scan');
  ok(calls.length === 3 && calls[0].includes('phase=&after=0') && calls[1].includes('phase=article&after=5') && calls[2].includes('phase=module'), 'it walks the batches in order', calls);
  ok((await p.getAttribute('.pf-check-out', 'aria-live')) === 'polite', 'results are in a polite live region');

  mode = 'clean'; calls = [];
  await p.click('.pf-check-go');
  await p.waitForFunction(() => document.querySelector('.pf-check-out').textContent.includes('No problems'));
  ok(!(await p.$('.pf-check-out li')), 'a clean site lists nothing, and the old results are gone');

  mode = 'error';
  await p.click('.pf-check-go');
  await p.waitForFunction(() => document.querySelector('.pf-check-out').textContent.includes('could not run'));
  ok(!(await p.isDisabled('.pf-check-go')), 'after an error the button works again');
  ok(/What the server said: Call to undefined method X::y\(\)/.test(await p.textContent('.pf-check-out')), 'the error shows the server message');

  ok(errors.length === 0, 'no page errors', errors);
  console.log(`checker: ${pass} passed, ${fail} failed`);
  await b.close();
  process.exit(fail ? 1 : 0);
})();
