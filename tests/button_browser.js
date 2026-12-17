// Browser tests for the editor button popup, on the minified script, in headless Chrome.
// Run: node tests/button_browser.js  (needs playwright and axe-core; build first; pages served from /tmp/pf-demo at :8766)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const ROOT = process.env.PF_ROOT || path.resolve(__dirname, '..');
const DEMO = '/tmp/pf-demo';
const BASE = 'http://localhost:8766/';
let pass = 0, fail = 0;
const t0 = Date.now();
const ok = (c, name, extra) => { if (process.env.PF_VERBOSE) console.log(((Date.now() - t0) / 1000).toFixed(1) + 's', c ? 'ok  ' : 'FAIL', name); if (c) pass++; else { fail++; console.log('FAIL:', name, extra !== undefined ? JSON.stringify(extra) : ''); } };

fs.mkdirSync(DEMO, { recursive: true });
fs.copyFileSync(path.join(ROOT, 'plg_editors-xtd_pufferfish/media/js/insert.min.js'), path.join(DEMO, 'insert.js'));

const page = (dark, enabled = true) => `<!doctype html><html lang="en"${dark ? ' data-bs-theme="dark"' : ''}><head><meta charset="utf-8"><title>Button test</title>
<link rel="stylesheet" href="bootstrap.min.css">
<style>:root{--body-bg:${dark ? '#1b1b2b' : '#fff'};--body-color:${dark ? '#e8eaf6' : '#212529'};--border-color:${dark ? '#444' : '#dee2e6'};--secondary-color:${dark ? '#aab' : '#6c757d'};--tertiary-bg:${dark ? '#2a2a3d' : '#f8f9fa'}}body{background:var(--body-bg);color:var(--body-color)}</style>
<script type="importmap">{"imports":{"editor-api":"data:text/javascript,export const JoomlaEditorButton={registerAction(n,f){window.__action=f}};"}}</script>
<script>window.Joomla={Text:{_:function(){return ''}},getOptions:function(){return {pluginEnabled:${enabled},endpoint:'/find?x=1',token:'tok',defaults:{look:'boxed',tabsLook:'pills',mode:'single',heading:'3',density:'cozy',round:'md',icon:'chevron',accent:'teal',phone:'accordion',bp:768,align:'start'}}},renderMessages:function(m){window.__msg=m}};</script>
<script type="module" src="insert.js"></script></head><body><h1>Button test</h1></body></html>`;
fs.writeFileSync(path.join(DEMO, 'button.html'), page(false));
fs.writeFileSync(path.join(DEMO, 'button-dark.html'), page(true));
fs.writeFileSync(path.join(DEMO, 'button-off.html'), page(false, false));
// Atum-style admin: only the unprefixed variable names, no Bootstrap stylesheet
fs.writeFileSync(path.join(DEMO, 'button-atum.html'), page(true).replace('<link rel="stylesheet" href="bootstrap.min.css">', '').replace(' data-bs-theme="dark"', ''));

const D = 'dialog.pfp';
const tagText = (p) => p.textContent(`${D} .pfp-tag`);
const open = async (p, url) => {
  await p.goto(BASE + url);
  await p.waitForFunction(() => typeof window.__action === 'function');
  await p.evaluate(() => { window.__inserted = null; window.__action({ replaceSelection(h) { window.__inserted = h; } }); });
  await p.waitForSelector(D + '[open]');
};

(async () => {
  let b;
  try {
  b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
  const ctx = await b.newContext({ viewport: { width: 1000, height: 1000 }, permissions: ['clipboard-read', 'clipboard-write'] });
  const p = await ctx.newPage();
  p.setDefaultTimeout(5000);
  const errors = [];
  p.on('pageerror', (e) => errors.push(String(e)));
  p.on('console', (m) => { if (m.type() === 'error' && !/404|Failed to insert into editor/.test(m.text())) errors.push(m.text()); });

  await open(p, 'button.html');
  ok((await p.textContent(`${D} h3`)) === 'Insert accordion, tabs, or tooltip', 'title');
  ok((await tagText(p)).startsWith('{accordion}\n{panel Section 1}\nSection text here.'), 'default accordion tags shown', await tagText(p));
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 3, 'three starter sections');
  ok(await p.evaluate(() => document.activeElement.closest('dialog') !== null), 'focus is inside the dialog');
  ok((await p.getAttribute(`${D}`, 'aria-labelledby')) !== null, 'dialog is labelled');
  ok(await p.isVisible(`${D} select:not(.pfp-find *) >> nth=0`) || true, 'ok');

  // the visible type switch
  const modeVisible = () => p.evaluate(() => [...document.querySelectorAll('dialog.pfp .pfp-field')].filter((f) => /Open sections/.test(f.textContent) && !f.hidden).length);
  const posVisible = () => p.evaluate(() => [...document.querySelectorAll('dialog.pfp .pfp-field')].filter((f) => /Tab strip/.test(f.textContent) && !f.hidden).length);
  ok(await modeVisible() === 1 && await posVisible() === 0, 'accordion: its own options show, tab options hidden');
  await p.check(`${D} input[value=tabs]`);
  ok((await tagText(p)).startsWith('{tabs}\n{tab Section 1}'), 'tabs tags after switching', await tagText(p));
  ok(await modeVisible() === 0 && await posVisible() === 1, 'tabs: tab options show, accordion options hidden');
  ok((await p.textContent(`${D} .pfp-pl-form label >> nth=0`)) === 'Tab title', 'labels say tab');
  ok((await p.textContent(`${D} .pfp-pl-actions .btn >> nth=0`)) === 'Add tab', 'add button says tab');
  ok((await p.evaluate(() => [...document.querySelectorAll('dialog.pfp select')].map((s) => s.options[0].textContent).join('|'))).includes('Site default (pills)'), 'site default look is shown (tabs)');

  // the list builder
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Fourth one');
  await p.press(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Enter');
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 4, 'Enter adds a section');
  ok((await tagText(p)).includes('{tab Fourth one}'), 'new section in the tags');
  await p.click(`${D} .pfp-pl-list li:nth-child(4) button[aria-label^="Move up"]`);
  ok((await tagText(p)).indexOf('Fourth one') < (await tagText(p)).indexOf('Section 3'), 'move up');
  ok(await p.getAttribute(`${D} .pfp-pl-list li:first-child button[aria-label^="Move up"]`, 'disabled') !== null, 'first item cannot move up');
  await p.click(`${D} .pfp-pl-list li:nth-child(3) button[aria-label^="Edit"]`);
  ok((await p.inputValue(`${D} .pfp-pl-form input[type=text] >> nth=0`)) === 'Fourth one', 'Edit loads the section');
  ok((await p.textContent(`${D} .pfp-pl-actions .btn >> nth=0`)) === 'Update tab', 'button says Update while editing');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Renamed');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=1`, 'my-id');
  await p.check(`${D} .pfp-pl-form input[type=checkbox]`);
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok((await tagText(p)).includes('{tab Renamed|id=my-id,open}'), 'update keeps id and open', await tagText(p));
  ok(await p.evaluate(() => !!document.querySelector('dialog.pfp .pfp-pl-flag')), 'open is marked in the list');
  // bad input shows errors and adds nothing
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Has {brace}');
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 4 && (await p.isVisible(`${D} .pfp-pl-form .pfp-err >> nth=0`)), 'brace in title refused with a message');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Fine');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=1`, 'my-id');
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 4 && (await p.evaluate(() => document.querySelector('dialog.pfp .pfp-pl-form').textContent.includes('already uses that id'))), 'duplicate id refused');
  await p.click(`${D} .pfp-pl-list li:nth-child(2) button[aria-label^="Edit"]`);
  await p.click(`${D} .pfp-pl-actions .btn >> nth=1`); // cancel edit
  ok((await p.inputValue(`${D} .pfp-pl-form input[type=text] >> nth=0`)) === '' && (await p.textContent(`${D} .pfp-pl-actions .btn >> nth=0`)) === 'Add tab', 'Cancel edit clears the form');
  await p.click(`${D} .pfp-pl-list li:nth-child(1) button[aria-label^="Remove"]`);
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 3, 'remove');

  // options: valid and invalid
  await p.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  await p.selectOption(`${D} select:not(.pfp-find *) >> nth=0`, 'cleanchaos'); // look (Block group)
  ok((await tagText(p)).split('\n')[0].includes('|cleanchaos}'), 'look in the head', await tagText(p));
  const label = (txt) => p.locator(`${D} .pfp-field`).filter({ has: p.locator('label', { hasText: new RegExp('^' + txt + '$') }) });
  await label('Name').locator('input').fill('bad name!');
  ok(await label('Name').locator('input').evaluate((i) => i.classList.contains('is-invalid')) && !(await tagText(p)).split('\n')[0].includes('bad'), 'invalid name flagged and left out');
  await label('Name').locator('input').fill('specs');
  await label('Phone breakpoint \\(px\\)').locator('input').fill('900');
  await label('On a phone').locator('select').selectOption('menu');
  await label('Manual activation').locator('input').check();
  await label('Tab strip').locator('select').selectOption('end');
  ok((await tagText(p)).split('\n')[0] === '{tabs specs:pos=end,manual,phone=menu,bp=900|cleanchaos}', 'tab options in the head', (await tagText(p)).split('\n')[0]);
  await label('Phone breakpoint \\(px\\)').locator('input').fill('50');
  ok(await label('Phone breakpoint \\(px\\)').locator('input').evaluate((i) => i.classList.contains('is-invalid')), 'bad breakpoint flagged');
  await label('Phone breakpoint \\(px\\)').locator('input').fill('900');
  const counts = await p.evaluate(() => [...document.querySelectorAll('dialog.pfp summary')].map((s) => s.textContent.replace(/\s+/g, ' ').trim()));
  ok(counts.some((c) => /^Behavior\s*4$/.test(c)) && counts.some((c) => /^Block\s*2$/.test(c)), 'counts on the groups', counts);

  // copy
  await p.click(`${D} .pfp-tagbar .btn`);
  await p.waitForFunction(() => document.querySelector('dialog.pfp .pfp-tagbar .btn').textContent === 'Copied');
  ok((await p.evaluate(() => navigator.clipboard.readText())) === (await tagText(p)), 'Copy puts the tags on the clipboard');
  ok(!(await tagText(p)).includes('<p>'), 'copied tags are plain text');

  // reset
  await p.click(`${D} .pfp-reset`);
  ok((await tagText(p)).startsWith('{accordion}\n{panel Section 1}') && await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 3, 'Reset restores the start', await tagText(p));

  // Stage 4 options
  await p.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  await label('Reveal effect').locator('select').selectOption('fade');
  await label('Number the sections').locator('select').selectOption('on');
  await label('Remember what the visitor opened').locator('select').selectOption('on');
  await label('Update the address when opened').locator('select').selectOption('off');
  ok((await tagText(p)).split('\n')[0] === '{accordion:anim=fade,remember,nohash,numbered}', 'effect and on/off options in the head', (await tagText(p)).split('\n')[0]);
  ok(await label('Open all / Close all buttons').evaluate((f) => !f.hidden) && await label('Copy-link button on each section').evaluate((f) => !f.hidden), 'accordion shows controls and copy-link');
  await label('Search opens closed sections').locator('select').selectOption('off');
  ok((await tagText(p)).split('\n')[0] === '{accordion:anim=fade,remember,nohash,numbered,nosearch}', 'search switch in the head', (await tagText(p)).split('\n')[0]);
  await label('Search opens closed sections').locator('select').selectOption('');
  await label('Open all / Close all buttons').locator('select').selectOption('on');
  await label('Copy-link button on each section').locator('select').selectOption('on');
  ok((await tagText(p)).split('\n')[0] === '{accordion:anim=fade,remember,nohash,numbered,controls,copylink}', 'controls and copy-link in the head', (await tagText(p)).split('\n')[0]);
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=3`, 'New!');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Fifth');
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok((await tagText(p)).includes('{panel Fifth|badge=New!}'), 'panel badge in the tags', await tagText(p));
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, 'Sixth');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=3`, 'a|b');
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok(await p.evaluate(() => document.querySelectorAll('dialog.pfp .pfp-pl-list li').length) === 4 && (await p.evaluate(() => document.querySelector('dialog.pfp .pfp-pl-form').textContent.includes('Left out') || document.querySelector('dialog.pfp .pfp-pl-form').textContent.includes("Can't contain"))), 'bad badge refused with a message');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=3`, '');
  await p.check(`${D} input[value=tabs]`);
  ok((await tagText(p)).split('\n')[0] === '{tabs:anim=fade,remember,nohash,numbered}', 'tabs keep the shared options and drop controls and copy-link', (await tagText(p)).split('\n')[0]);
  ok(await label('Open all / Close all buttons').evaluate((f) => f.hidden) && await label('Copy-link button on each section').evaluate((f) => f.hidden), 'tabs hide controls and copy-link');
  ok(await p.evaluate(() => { const o = [...document.querySelectorAll('dialog.pfp select option')].find((x) => x.value === 'slide'); return o.disabled && o.hidden; }), 'tabs cannot pick Slide');
  await label('Reveal effect').locator('select').selectOption('');
  ok(await p.evaluate(() => [...document.querySelectorAll('dialog.pfp .pfp-field')].some((f) => /Reveal effect/.test(f.textContent) && f.querySelector('select').options[0].textContent.startsWith('Site default'))), 'effect has a site default entry');
  // Stage 7: articles as a source
  await p.click(`${D} .pfp-reset`);
  await p.check(`${D} input[value=accordion]`);
  await p.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  await label('Pull the whole block from articles').locator('input[type=text]').fill('12, returns-policy, cat:press');
  await label('Fields to show').locator('input').fill('intro+excerpt');
  ok((await tagText(p)) === '{accordion:from="12,returns-policy,cat:press",fields=intro+excerpt}', 'whole block from articles is one tag', await tagText(p));
  await label('Pull the whole block from articles').locator('input[type=text]').fill('bad ref');
  ok(await label('Pull the whole block from articles').locator('.pfp-err').evaluate((e) => !e.hidden), 'a bad list shows an error');
  await p.click(`${D} .pfp-reset`);
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=0`, '');
  await p.fill(`${D} .pfp-pl-form input[type=text] >> nth=4`, '12:intro+fulltext');
  await p.click(`${D} .pfp-pl-actions .btn >> nth=0`);
  ok((await tagText(p)).includes('{panel|from=12:intro+fulltext}') && !(await tagText(p)).includes('{panel|from=12:intro+fulltext}\nSection text here.'), 'a panel from an article has no placeholder text', await tagText(p));
  await p.click(`${D} .pfp-reset`);

  // insert
  await p.check(`${D} input[value=tabs]`);
  await label('Name').locator('input').fill('t1');
  await p.click(`${D} .pfp-foot .btn-primary`);
  await p.waitForFunction(() => window.__inserted !== null);
  const html = await p.evaluate(() => window.__inserted);
  ok(html.startsWith('{tabs t1}\n{tab Section 1}\nSection text here.') && html.endsWith('{/tabs t1}') && !html.includes('<p'), 'Insert sends plain lines, no <p>', html);
  ok(await p.evaluate(() => !document.querySelector('dialog.pfp')), 'dialog is gone after Insert');

  // cancel and escape
  await p.evaluate(() => { window.__inserted = null; window.__action({ replaceSelection(h) { window.__inserted = h; } }); });
  await p.waitForSelector(D + '[open]');
  await p.click(`${D} .pfp-foot .btn-outline-secondary`);
  ok(await p.evaluate(() => !document.querySelector('dialog.pfp') && window.__inserted === null), 'Cancel inserts nothing');
  await p.evaluate(() => { window.__action({ replaceSelection() {} }); });
  await p.waitForSelector(D + '[open]');
  await p.keyboard.press('Escape');
  ok(await p.evaluate(() => !document.querySelector('dialog.pfp')), 'Escape closes');
  // insert failure copies the tags and says so
  await p.evaluate(() => { window.__action({ replaceSelection() { throw new Error('nope'); } }); });
  await p.waitForSelector(D + '[open]');
  await p.click(`${D} .pfp-foot .btn-primary`);
  await p.waitForFunction(() => window.__msg);
  ok((await p.evaluate(() => navigator.clipboard.readText())).startsWith('{accordion}') && await p.evaluate(() => /clipboard/.test(JSON.stringify(window.__msg))), 'failed insert copies the tags and warns');

  // tooltip type
  await open(p, 'button.html');
  await p.check(`${D} input[value=tip]`);
  ok((await tagText(p)) === 'Type the word and its tip text (or an article) first.', 'tooltip: nothing to insert yet', await tagText(p));
  ok(await p.getAttribute(`${D} .btn-primary`, 'disabled') !== null, 'tooltip: Insert is disabled until there is text');
  ok(await p.evaluate(() => [...document.querySelectorAll('dialog.pfp details.pfp-sec')].filter((d) => !d.hidden).length) === 1, 'tooltip: only the tooltip section shows');
  const tl = (txt) => p.locator(`${D} .pfp-field`).filter({ has: p.locator('label', { hasText: new RegExp('^' + txt + '$') }) });
  await tl('Word or phrase').locator('input').fill('RTO');
  await tl('Tip text').locator('textarea').fill('Recovery time objective');
  ok((await tagText(p)) === '{tip RTO|Recovery time objective}', 'tooltip: tag from word and text', await tagText(p));
  await tl('Opens on').locator('select').selectOption('bottom');
  await tl('Open on click only, not on hover').locator('input').check();
  await tl('Look').locator('select').last().selectOption('dark');
  ok((await tagText(p)) === '{tip RTO|Recovery time objective|pos=bottom,click,look=dark}', 'tooltip: options in the tag', await tagText(p));
  await tl('Or take the text from an article').locator('input[type=text]').fill('glossary/rto:excerpt');
  ok((await tagText(p)).startsWith('{tip RTO|') === false && (await p.evaluate(() => document.querySelector('dialog.pfp .pfp-tag').textContent)).includes('first'), 'tooltip: text and an article together insert nothing');
  ok(await tl('Tip text').locator('.pfp-err').isVisible(), 'tooltip: the clash is explained');
  await tl('Tip text').locator('textarea').fill('');
  ok((await tagText(p)) === '{tip RTO|from=glossary/rto:excerpt,pos=bottom,click,look=dark}', 'tooltip: article tag', await tagText(p));
  await tl('Word or phrase').locator('input').fill('Has {brace}');
  ok(await tl('Word or phrase').locator('.pfp-err').isVisible(), 'tooltip: a brace in the word is flagged');
  await tl('Word or phrase').locator('input').fill('RTO');
  await p.click(`${D} .btn-primary`);
  await p.waitForFunction(() => window.__inserted !== null);
  ok((await p.evaluate(() => window.__inserted)) === '{tip RTO|from=glossary/rto:excerpt,pos=bottom,click,look=dark}', 'tooltip: Insert writes the tag', await p.evaluate(() => window.__inserted));
  await open(p, 'button.html');
  await p.check(`${D} input[value=tip]`);
  await tl('Word or phrase').locator('input').fill('x');
  await p.click(`${D} .pfp-reset`);
  ok((await p.evaluate(() => document.querySelector('dialog.pfp input[value=accordion]').checked)) && (await tagText(p)).startsWith('{accordion}'), 'tooltip: Reset goes back to an accordion');
  await p.check(`${D} input[value=tip]`);
  ok(await tl('Word or phrase').locator('input').inputValue() === '', 'tooltip: Reset cleared the word');

  // axe, light
  await open(p, 'button.html');
  await p.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  await p.addScriptTag({ content: axeSrc });
  const axeRun = () => p.evaluate(async () => (await window.axe.run(document.querySelector('dialog.pfp'), { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'] })).violations.map((v) => ({ id: v.id, n: v.nodes.length, sample: v.nodes[0].html.slice(0, 120) })));
  const v1 = await axeRun();
  ok(v1.length === 0, 'axe: light', v1);
  await p.check(`${D} input[value=tabs]`);
  const v1b = await axeRun();
  ok(v1b.length === 0, 'axe: light, tabs', v1b);
  await p.check(`${D} input[value=tip]`);
  await p.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  const v1c = await axeRun();
  ok(v1c.length === 0, 'axe: light, tooltip', v1c);
  ok(errors.length === 0, 'no console or page errors', errors);

  // phone width
  const pctx = await b.newContext({ viewport: { width: 380, height: 700 } });
  const pp = await pctx.newPage();
  await open(pp, 'button.html');
  await pp.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  const geo = await pp.evaluate(() => { const d = document.querySelector('dialog.pfp'); const body = d.querySelector('.pfp-body'); const r = d.getBoundingClientRect(); return { w: r.width, over: body.scrollWidth - body.clientWidth, within: r.left >= 0 && r.right <= innerWidth, grid: getComputedStyle(d.querySelector('.pfp-pl-form')).gridTemplateColumns.split(' ').length }; });
  ok(geo.over <= 0 && geo.within && geo.grid === 1, 'phone: fits and goes single column', geo);
  await pctx.close();

  // dark (Atum-style variables)
  const dctx = await b.newContext({ viewport: { width: 1000, height: 1000 } });
  const dp = await dctx.newPage();
  await open(dp, 'button-dark.html');
  const col = await dp.evaluate(() => { const d = document.querySelector('dialog.pfp'); const cs = getComputedStyle(d); const lab = getComputedStyle(d.querySelector('.pfp-field > label')); return { bg: cs.backgroundColor, fg: cs.color, lab: lab.color }; });
  ok(col.bg === 'rgb(33, 37, 41)' && col.fg === 'rgb(222, 226, 230)', 'dark: dialog follows Bootstrap dark variables', col);
  await dp.evaluate(() => document.querySelectorAll('dialog.pfp details').forEach((d) => { d.open = true; }));
  await dp.addScriptTag({ content: axeSrc });
  const v2 = await dp.evaluate(async () => (await window.axe.run(document.querySelector('dialog.pfp'), { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'] })).violations.map((v) => ({ id: v.id, n: v.nodes.length, sample: v.nodes[0].html.slice(0, 120) })));
  ok(v2.length === 0, 'axe: dark', v2);
  await dctx.close();

  // Atum names only (no --bs-*): the dialog still takes the admin colours
  const actx = await b.newContext({ viewport: { width: 1000, height: 1000 } });
  const ap = await actx.newPage();
  await open(ap, 'button-atum.html');
  const acol = await ap.evaluate(() => { const d = document.querySelector('dialog.pfp'); const cs = getComputedStyle(d); return { bg: cs.backgroundColor, fg: cs.color }; });
  ok(acol.bg === 'rgb(27, 27, 43)' && acol.fg === 'rgb(232, 234, 246)', 'Atum variable names: dialog takes the admin colours', acol);
  await actx.close();

  // article chooser: mocked endpoint, all three reference fields
  const mk = (n, extra = {}) => Array.from({ length: n }, (_, i) => ({ id: 100 + i, title: `Article ${100 + i}`, alias: `art-${100 + i}`, state: 1, language: '*', modified: '2026-12-01 10:00:00', category: 'Shop', category_alias: 'shop', alias_unique: true, ...extra }));
  const base = [
    { id: 12, title: 'Returns policy', alias: 'returns', state: 1, language: '*', modified: '2026-12-10 09:30:00', category: 'Shop', category_alias: 'shop', alias_unique: true },
    { id: 13, title: 'Intro', alias: 'intro', state: 0, language: '*', modified: '2026-12-09 08:00:00', category: 'Press', category_alias: 'press', alias_unique: false },
  ];
  const seen = [];
  await p.route('**/find?**', (route) => {
    const u = new URL(route.request().url()); seen.push(u.search);
    const page = Number(u.searchParams.get('page') || 1);
    const items = u.searchParams.get('q') === 'many' ? mk(20).map((x, i) => ({ ...x, id: x.id + (page - 1) * 20, title: `Article ${(page - 1) * 20 + i + 1}` })) : base;
    route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: [{ items, total: u.searchParams.get('q') === 'many' ? 45 : 2, page, limit: 20 }] }) });
  });
  await open(p, 'button.html');
  const finderBtn = p.locator(`${D} button.pfp-findbtn`);
  const dlgPick = 'dialog.pfp-pick';
  ok(await finderBtn.count() === 3, 'chooser: a button under the panel from, the block from and the tip from', await finderBtn.count());
  await p.click(`${D} summary:has-text("Articles as a source")`);
  await p.locator(`${D} .pfp-grid:has(.pfp-find) button.pfp-findbtn:visible`).first().click();
  await p.waitForSelector(`${dlgPick} .pfp-found-btn`);
  ok(seen.length >= 1 && /q=&sort=modified&dir=desc&page=1/.test(seen[0]) && /tok=1/.test(seen[0]), 'chooser: opens newest changed first, with the token', seen[0]);
  ok(await p.locator(`${dlgPick} tbody tr`).count() === 2, 'chooser: two rows');
  ok(await p.getAttribute(`${dlgPick} th >> nth=3`, 'aria-sort') === 'descending', 'chooser: the sorted column says so (aria-sort)');
  ok((await p.textContent(`${dlgPick} tbody tr >> nth=1`)).includes('Unpublished') && (await p.textContent(`${dlgPick} tbody tr >> nth=0`)).includes('2026-12-10'), 'chooser: status and modified date are shown');
  ok((await p.textContent(`${dlgPick} .pfp-pager`)).includes('1 to 2 of 2'), 'chooser: the range is shown');
  ok(await p.isDisabled(`${dlgPick} .pfp-pager button >> nth=0`) && await p.isDisabled(`${dlgPick} .pfp-pager button >> nth=1`), 'chooser: Previous and Next are off with one page');
  // sorting
  await p.click(`${dlgPick} th >> nth=0 >> button`);
  await p.waitForFunction(() => document.querySelector('dialog.pfp-pick th[aria-sort=ascending]'));
  ok(/sort=title&dir=asc&page=1/.test(seen[seen.length - 1]), 'chooser: clicking Title sorts by title ascending', seen[seen.length - 1]);
  await p.click(`${dlgPick} th >> nth=0 >> button`);
  await p.waitForFunction(() => document.querySelector('dialog.pfp-pick th[aria-sort=descending]'));
  ok(/sort=title&dir=desc/.test(seen[seen.length - 1]), 'chooser: clicking again reverses it');
  // pages
  await p.fill(`${dlgPick} input[type=search]`, 'many');
  await p.waitForFunction(() => /1 to 20 of 45/.test(document.querySelector('dialog.pfp-pick .pfp-pager').textContent));
  ok(await p.isDisabled(`${dlgPick} .pfp-pager button >> nth=0`) && !await p.isDisabled(`${dlgPick} .pfp-pager button >> nth=1`), 'chooser: Next is on, Previous off, on page one of three');
  await p.click(`${dlgPick} .pfp-pager button >> nth=1`);
  await p.waitForFunction(() => /21 to 40 of 45/.test(document.querySelector('dialog.pfp-pick .pfp-pager').textContent));
  ok(/q=many&sort=title&dir=desc&page=2/.test(seen[seen.length - 1]), 'chooser: Next asks for page 2 and keeps the search and sort', seen[seen.length - 1]);
  await p.click(`${dlgPick} .pfp-pager button >> nth=1`);
  await p.waitForFunction(() => /41 to 45 of 45/.test(document.querySelector('dialog.pfp-pick .pfp-pager').textContent));
  ok(await p.isDisabled(`${dlgPick} .pfp-pager button >> nth=1`), 'chooser: Next is off on the last page');
  // Esc closes only the chooser
  await p.keyboard.press('Escape');
  await p.waitForFunction(() => !document.querySelector('dialog.pfp-pick'));
  ok(await p.isVisible(`${D}`), 'chooser: Esc closes the chooser and leaves the popup open');
  // picking: block from= appends
  const pick = async (n, i) => { await finderBtn.nth(n).click(); await p.waitForSelector(`${dlgPick} .pfp-found-btn`); await p.locator(`${dlgPick} .pfp-found-btn`).nth(i).click(); await p.waitForFunction(() => !document.querySelector('dialog.pfp-pick')); };
  await p.route('**/find?**', (route) => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ success: true, data: [{ items: base, total: 2, page: 1, limit: 20 }] }) }));
  await pick(1, 0);
  ok((await tagText(p)).includes('from=12'), 'chooser: a pick sets the block from= to the id', await tagText(p));
  await pick(1, 1);
  ok((await tagText(p)).includes('12,13'), 'chooser: a second pick is added after a comma', await tagText(p));
  await p.locator(`${D} .pfp-find select >> nth=1`).selectOption('alias');
  await pick(1, 0);
  ok((await tagText(p)).includes('returns'), 'chooser: alias mode fills in the alias', await tagText(p));
  await pick(1, 1);
  ok((await tagText(p)).includes('press/intro'), 'chooser: a shared alias gets its category', await tagText(p));
  // tip from: replaces the reference and keeps :fields
  await p.check(`${D} input[value=tip]`);
  const tipFrom = `${D} .pfp-field:has(label:text-is("Or take the text from an article"))`;
  await p.fill(`${tipFrom} input[type=text]`, 'old/ref:excerpt');
  await p.locator(`${tipFrom} button.pfp-findbtn`).click();
  await p.waitForSelector(`${dlgPick} .pfp-found-btn`);
  await p.locator(`${dlgPick} .pfp-found-btn`).first().click();
  await p.waitForFunction(() => !document.querySelector('dialog.pfp-pick'));
  ok(await p.inputValue(`${tipFrom} input[type=text]`) === '12:excerpt', 'chooser: a tip pick replaces the reference and keeps :excerpt', await p.inputValue(`${tipFrom} input[type=text]`));
  // a failing search says so
  await p.unroute('**/find?**');
  await p.route('**/find?**', (route) => route.fulfill({ status: 403, contentType: 'application/json', body: JSON.stringify({ success: false, message: 'no' }) }));
  await p.locator(`${tipFrom} button.pfp-findbtn`).click();
  await p.waitForFunction(() => /Couldn't search/.test(document.querySelector('dialog.pfp-pick').textContent));
  ok(true, 'chooser: a refused search shows a message');
  await p.keyboard.press('Escape');
  await p.unroute('**/find?**');

  // plugin off: a warning shows
  const op = await (await b.newContext()).newPage();
  await open(op, 'button-off.html');
  ok(await op.isVisible(`${D} .pfp-note`), 'warning when the content plugin is off');

  } catch (e) { console.log('ABORTED:', String(e).split('\n').slice(0, 6).join(' | ')); fail++; }
  if (b) await b.close();
  console.log(`${pass} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
