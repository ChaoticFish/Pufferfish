// Tests for the editor button's tag builder, and a round trip through the real PHP parser.
// Run: node tests/button_test.mjs
import { readFileSync, writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { spawnSync } from 'node:child_process';

const here = dirname(fileURLToPath(import.meta.url));
const src = readFileSync(join(here, '../plg_editors-xtd_pufferfish/media/js/insert.js'), 'utf8')
  .replace(/^import .*\n/m, 'const JoomlaEditorButton = { registerAction() {} };\n');
const tmp = mkdtempSync(join(tmpdir(), 'pfbtn-'));
const file = join(tmp, 'insert.mjs');
writeFileSync(file, src);
globalThis.window = { Joomla: undefined };
globalThis.document = {};
const { buildTag, defaultState, accentOk } = await import(pathToFileURL(file).href);

let pass = 0, fail = 0;
const eq = (got, want, name) => {
  if (JSON.stringify(got) === JSON.stringify(want)) { pass++; return; }
  fail++; console.log('FAIL:', name, '\n  want:', JSON.stringify(want), '\n  got: ', JSON.stringify(got));
};
const ok = (c, name, extra) => { if (c) pass++; else { fail++; console.log('FAIL:', name, extra ?? ''); } };

// defaults
let s = defaultState('accordion');
eq(buildTag(s).text, '{accordion}\n{panel Section 1}\nSection text here.\n{panel Section 2}\nSection text here.\n{panel Section 3}\nSection text here.\n{/accordion}', 'default accordion');
eq(buildTag(s).html.split('\n')[0], '{accordion}', 'plain lines, no <p> wrappers');
ok(!buildTag(s).html.includes('<p'), 'no <p> anywhere in what Insert writes');
s = defaultState('tabs');
ok(buildTag(s).text.startsWith('{tabs}\n{tab Section 1}'), 'default tabs use {tab}');
ok(buildTag(s).text.endsWith('{/tabs}'), 'tabs close with {/tabs}');

// options and order
s = defaultState('accordion');
s.name = 'faq'; s.look = 'line'; s.opts.mode = 'multi'; s.opts.open = 'all'; s.opts.h = '4'; s.opts.density = 'roomy'; s.opts.round = 'pill'; s.opts.icon = 'plus';
s.opts.accent = 'Teal'; s.opts.class = 'big  wide'; s.opts.label = 'Questions here'; s.opts.anim = 'fade'; s.opts.numbered = 'on'; s.opts.remember = 'on'; s.opts.hash = 'off'; s.opts.controls = 'on'; s.opts.copylink = 'off'; s.opts.printOff = true;
eq(buildTag(s).text.split('\n')[0], '{accordion faq:multi,open=all,h=4,density=roomy,round=pill,icon=plus,accent=teal,class="big wide",label="Questions here",anim=fade,remember,nohash,numbered,controls,nocopylink,print=off|line}', 'accordion head with every option');
ok(buildTag(s).text.endsWith('{/accordion faq}'), 'named close tag');

s = defaultState('tabs');
s.opts.mode = 'multi'; s.opts.open = 'all'; s.opts.pos = 'start'; s.opts.align = 'center'; s.opts.manual = true; s.opts.phone = 'menu'; s.opts.bp = '600';
eq(buildTag(s).text.split('\n')[0], '{tabs:pos=start,align=center,manual,phone=menu,bp=600}', 'tabs options; accordion-only ones are dropped');

// panels
s = defaultState('accordion');
s.panels = [{ title: 'Ships | fast', id: 'ship', accent: 'Orange', open: true }, { title: 'Plain', id: '', accent: '', open: false }];
eq(buildTag(s).text.split('\n').slice(1, 3), ['{panel Ships \\| fast|id=ship,open,accent=orange}', 'Section text here.'], 'panel options and escaped bar');
s.panels = [];
eq(buildTag(s), { text: '', html: '', errors: {} }, 'no panels, no output');
s = defaultState('accordion');
s.panels = [{ title: 'A & B <i>', id: '', accent: '', open: false }];
ok(buildTag(s).html.includes('{panel A &amp; B &lt;i&gt;}'), 'insert version escapes &, < and >');
ok(buildTag(s).text.includes('{panel A & B <i>}'), 'plain version stays plain');

// bad values are left out and reported
s = defaultState('tabs');
s.name = 'bad name!'; s.opts.accent = 'nope'; s.opts.class = '9x y'; s.opts.label = 'a|b'; s.opts.bp = '100';
const b = buildTag(s);
eq(b.errors, { name: true, accent: true, class: true, label: true, bp: true }, 'errors reported');
eq(b.text.split('\n')[0], '{tabs}', 'bad values left out of the tag');
s.opts.bp = '1921'; ok(buildTag(s).errors.bp, 'bp above 1920');
s.opts.bp = '320'; ok(!buildTag(s).errors.bp, 'bp 320 fine');
s.opts.bp = 'abc'; ok(buildTag(s).errors.bp, 'bp not a number');
ok(accentOk('#abc') && accentOk('#05B5C3') && accentOk('primary') && !accentOk('#abcd') && !accentOk('red'), 'accent check matches the plugin');
s = defaultState('accordion'); s.look = 'nope'; ok(!buildTag(s).text.includes('|nope'), 'unknown look is left out');

// round trip through the real PHP parser: no notes, every title found
// Stage 4 builder rules
{
  const t4 = defaultState('tabs');
  t4.opts.anim = 'slide'; t4.opts.controls = 'on'; t4.opts.copylink = 'on'; t4.opts.remember = 'off';
  eq(buildTag(t4).text.split('\n')[0], '{tabs:noremember}', 'tabs drop slide, controls and copylink');
  t4.opts.anim = 'snap';
  eq(buildTag(t4).text.split('\n')[0], '{tabs:anim=snap,noremember}', 'tabs can snap');
  const a4 = defaultState('accordion');
  const w1 = defaultState('accordion'); w1.opts.wayfin = 'group';
  eq(buildTag(w1).text.split('\n')[0], '{accordion:wayfin=group}', 'accordion wayfin=group');
  w1.opts.wayfin = 'tabs';
  eq(buildTag(w1).text.split('\n')[0], '{accordion}', 'wayfin=tabs is not offered for accordions');
  const w2 = defaultState('tabs'); w2.opts.wayfin = 'tabs';
  eq(buildTag(w2).text.split('\n')[0], '{tabs:wayfin=tabs}', 'tab sets can take one item per tab');
  const f1 = defaultState('accordion'); f1.opts.from = '12, returns-policy ,cat:press'; f1.opts.fields = 'Intro+excerpt'; f1.opts.order = 'date'; f1.opts.limit = '6'; f1.name = 'faq';
  eq(buildTag(f1).text, '{accordion faq:from="12,returns-policy,cat:press",fields=intro+excerpt,order=date,limit=6}', 'whole block from articles is one tag with no closing tag');
  const f2 = defaultState('tabs'); f2.opts.from = '12'; f2.look = 'pills';
  eq(buildTag(f2).text, '{tabs:from=12|pills}', 'tabs from one article');
  const f3 = defaultState('accordion'); f3.opts.from = 'bad ref'; f3.opts.fields = 'nope'; f3.opts.limit = '99';
  ok(buildTag(f3).errors.from && !buildTag(f3).text.includes('from='), 'bad list flagged and left out');
  f3.opts.from = '12';
  ok(buildTag(f3).errors.fields && buildTag(f3).errors.limit, 'bad fields and limit flagged');
  const f4 = defaultState('accordion'); f4.panels = [{ title: 'Own', id: '', accent: '', badge: '', from: '', open: false }, { title: '', id: '', accent: '', badge: '', from: '12:Intro+fulltext', open: true }, { title: 'Returns', id: 'ret', accent: '', badge: '', from: 'faqs/returns', open: false }];
  eq(buildTag(f4).text, '{accordion}\n{panel Own}\nSection text here.\n{panel|from=12:intro+fulltext,open}\n{panel Returns|from=faqs/returns,id=ret}\n{/accordion}', 'panels from articles skip the placeholder text');
  const f5 = defaultState('accordion'); f5.panels = [{ title: 'X', id: '', accent: '', badge: '', from: 'bad ref', open: false }];
  ok(buildTag(f5).errors.panelFrom, 'bad panel reference flagged');
  a4.opts.anim = 'bogus'; a4.opts.numbered = 'maybe';
  eq(buildTag(a4).text.split('\n')[0], '{accordion}', 'unknown effect and flag values are left out');
  a4.panels[0].badge = 'New'; a4.panels[1].badge = 'Almost done'; a4.panels[2].badge = '  ';
  const l4 = buildTag(a4).text.split('\n');
  eq(l4[1], '{panel Section 1|badge=New}', 'panel badge');
  eq(l4[3], '{panel Section 2|badge="Almost done"}', 'badge with a space is quoted');
  eq(l4[5], '{panel Section 3}', 'blank badge is left out');
  a4.panels[0].badge = 'x'.repeat(25);
  ok(buildTag(a4).errors.badge === true && !buildTag(a4).text.includes('badge=xxxx'), 'long badge flagged and left out');
  a4.panels[0].badge = 'a|b';
  ok(buildTag(a4).errors.badge === true, 'badge with a bar flagged');
}

const cases = [];
const mk = (f) => { const st = defaultState('accordion'); f(st); cases.push(st); };
mk(() => {});
mk((st) => { st.type = 'tabs'; });
mk((st) => { st.type = 'tabs'; st.name = 'specs'; st.look = 'pills'; st.opts = { ...st.opts, pos: 'end', align: 'fill', manual: true, phone: 'scroll', bp: '900', h: '2', density: 'compact', round: 'sm', icon: 'caret', accent: '#abc', class: 'x y', label: 'Specs, all', anim: 'fade', numbered: 'on', remember: 'on', hash: 'on', printOff: true }; st.panels[1].open = true; });
mk((st) => { st.name = 'faq'; st.look = 'chaos'; st.opts = { ...st.opts, mode: 'multi', open: 'none', h: '5', icon: 'none', accent: 'orange' }; st.panels[0].id = 'one'; st.panels[0].accent = 'purple'; st.panels[2].open = true; });
mk((st) => { st.look = 'dark'; st.panels = [{ title: 'Why: because', id: '', accent: '', open: false }, { title: 'Ships | fast', id: 'a-b_c', accent: 'primary', open: true }]; });
mk((st) => { st.opts = { ...st.opts, mode: 'multi', controls: 'on', copylink: 'on', numbered: 'on', anim: 'fade' }; st.panels[1].badge = 'Almost done'; st.panels[0].badge = 'New'; });
for (const look of ['boxed', 'simple', 'line', 'cards', 'pills', 'chaos', 'dark', 'bare']) for (const type of ['accordion', 'tabs']) mk((st) => { st.type = type; st.look = look; });
const out = spawnSync('php', [join(here, 'roundtrip.php')], { input: JSON.stringify(cases.map((c) => buildTag(c).html)), encoding: 'utf8' });
ok(out.status === 0, 'php round trip ran', out.stderr);
const rt = JSON.parse(out.stdout || '[]');
ok(rt.length === cases.length, 'round trip: every case parsed');
rt.forEach((r, i) => {
  const st = cases[i];
  ok(r.notes.length === 0, `round trip ${i}: no parser notes`, JSON.stringify(r.notes));
  ok(r.rendered, `round trip ${i}: it rendered a widget`);
  ok(!r.bracket, `round trip ${i}: no leftover note text`);
  eq(r.titles.length, st.panels.length, `round trip ${i}: every section found`);
});
eq(rt[2].html.includes('pf-pos-end') && rt[2].html.includes('data-pf-phone="scroll"') && rt[2].html.includes('data-pf-bp="900"') && rt[2].html.includes('data-pf-manual'), true, 'round trip: tab options reach the markup');
ok(rt[3].html.includes('pf-look-chaos') && rt[3].html.includes('data-pf-multi'), 'round trip: accordion options reach the markup');
ok(rt[5].html.includes('pf-controls') && rt[5].html.includes('data-pf-copylink') && rt[5].html.includes('pf-numbered') && rt[5].html.includes('data-pf-anim="fade"') && rt[5].html.includes('<span class="pf-badge">Almost done</span>'), 'round trip: Stage 4 options and badges reach the markup');
ok(rt[2].html.includes('data-pf-remember') && rt[2].html.includes('data-pf-hash') && rt[2].html.includes('pf-numbered') && rt[2].html.includes('data-pf-anim="fade"'), 'round trip: tabs take the Stage 4 flags');
ok(rt[4].titles.includes('Ships | fast'), 'round trip: escaped bar comes back as a bar', JSON.stringify(rt[4].titles));

// strings: the script's English list, the PHP list handed to Joomla.Text, and the language file agree
const jsKeys = [...src.match(/const EN = \{\n([\s\S]*?)\n\};/)[1].matchAll(/^  ([A-Z_]+):/gm)].map((m) => m[1]).sort();
const php = readFileSync(join(here, '../plg_editors-xtd_pufferfish/src/Extension/Pufferfish.php'), 'utf8');
const phpKeys = [...php.match(/JS_STRINGS = \[([\s\S]*?)\];/)[1].matchAll(/'([A-Z_]+)'/g)].map((m) => m[1]).sort();
const ini = readFileSync(join(here, '../plg_editors-xtd_pufferfish/language/en-GB/plg_editors-xtd_pufferfish.ini'), 'utf8');
const iniKeys = [...ini.matchAll(/^PLG_EDITORS-XTD_PUFFERFISH_JS_([A-Z_]+)=/gm)].map((m) => m[1]).sort();
eq(phpKeys, jsKeys, 'PHP string list matches the script');
eq(iniKeys, jsKeys, 'language file matches the script');
const used = [...new Set([...src.matchAll(/\bt\('([A-Z_]+)'\)/g)].map((m) => m[1]))];
ok(used.every((k) => jsKeys.includes(k)), 'every t() key exists', used.filter((k) => !jsKeys.includes(k)).join());
ok([...src.matchAll(/t\(`([A-Z_]+)_\$\{/g)].length >= 0, 'dynamic keys checked below');
for (const n of ['PANEL', 'TAB']) for (const k of ['TITLE', 'ADD', 'UPDATE']) ok(jsKeys.includes(`${k === 'TITLE' ? n + '_TITLE' : k + '_' + n}`), `dynamic key ${k}_${n}`);
for (const k of ['NAME', 'ACCENT', 'CLASS', 'LABEL', 'BP']) ok(jsKeys.includes('ERR_' + k), 'ERR_' + k);

console.log(`${pass} passed, ${fail} failed`);
process.exit(fail ? 1 : 0);
