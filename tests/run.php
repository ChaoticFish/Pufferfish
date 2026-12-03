<?php
// Parser and renderer tests. Run: php tests/run.php
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Container;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Options;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

function parse(string $h): array { return (new TagParser())->parse($h); }
function codes(array $r): array { return array_map(fn ($n) => $n['code'], $r['notes']); }
function renderer(array $d = []): Renderer {
    return new Renderer($d, fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
}
function html(string $in, array $d = [], string $mode = 'html'): string {
    $r = parse($in);
    $rend = renderer($d);
    $out = $rend->render($r['parts'], $mode);
    if ($mode === 'html') { foreach ($r['notes'] as $n) { $out = $rend->note($n['code'], $n['args']) . $out; } }
    return $out;
}

// --- Options grammar
$o = Options::parse('multi, open=2, class="a b, c", label=\'Hi there\', Accent=teal');
t_eq($o['opts'], ['multi' => true, 'open' => '2', 'class' => 'a b, c', 'label' => 'Hi there', 'accent' => 'teal'], 'options grammar');
t_eq(Options::parse('9bad, ok')['bad'], ['9bad'], 'bad option reported');
t_eq(Options::split('a|key="x|y"|d', '|'), ['a', 'key="x|y"', 'd'], 'split ignores quoted bars');

// --- Text helpers
t_eq(Text::title('Hello <em>there</em> <script>x</script> <b onclick="x">y</b>'), 'Hello <em>there</em> x <b>y</b>', 'title keeps em/b, drops script, strips attrs');
t_eq(Text::title('a < b & c'), 'a &lt; b &amp; c', 'title escapes stray < and &');
t_eq(Text::title('<em>open'), '<em>open</em>', 'title closes open tags');
t_eq(Text::slug('Shipping & Returns!'), 'shipping-returns', 'slug');
t_eq(Text::slug('Café déjà vu'), 'cafe-deja-vu', 'slug transliterates');
t_eq(Text::classes('a b<script> c-d 9x _ok'), 'a c-d _ok', 'classes sanitized');
t_eq(Text::balanceParagraphs('Intro</p><p>More'), '<p>Intro</p><p>More</p>', 'paragraph balance');
t_eq(Text::balanceParagraphs('<p>&nbsp;</p><p>Keep</p>'), '<p>Keep</p>', 'empty paragraph removed');

// --- Basic accordion
$r = parse('<p>Intro</p><p>{accordion faq:multi,open=2|boxed}</p><p>{panel Shipping|id=ship}</p><p>How long.</p><p>{panel Returns &amp; more}</p><p>Within 30 days.</p><p>{/accordion}</p><p>After</p>');
t_true($r['found'], 'found');
t_eq(codes($r), [], 'no notes on a clean block');
t_eq(count($r['parts']), 3, 'text, container, text');
/** @var Container $c */
$c = $r['parts'][1];
t_eq([$c->type, $c->name, $c->style, $c->depth], ['accordion', 'faq', 'boxed', 1], 'container fields');
t_eq($c->opts, ['multi' => true, 'open' => '2'], 'container options');
t_eq(count($c->items), 2, 'two panels');
t_eq($c->items[1]->title, 'Returns &amp; more', 'title entity re-escaped');
t_eq($c->items[0]->parts, ['<p>How long.</p>'], 'panel body without wrapper paragraphs');
t_eq($r['parts'][0], '<p>Intro</p>', 'text before kept');
t_eq($r['parts'][2], '<p>After</p>', 'text after kept');

$out = html('{accordion faq:multi,open=2}{panel One}A{panel Two}B{/accordion}');
t_true(strpos($out, 'id="faq"') !== false, 'wrapper id is the name');
t_true(strpos($out, 'id="faq-one"') !== false && strpos($out, 'id="faq-two"') !== false, 'panel ids from names');
t_true(strpos($out, 'data-pf-multi="1"') !== false, 'multi flag');
t_true(preg_match('~id="faq-one-btn" aria-expanded="false"~', $out) === 1, 'first closed');
t_true(preg_match('~id="faq-two-btn" aria-expanded="true"~', $out) === 1, 'open=2 opens second');
t_true(preg_match('~id="faq-one"[^>]* hidden>~', $out) === 1, 'closed panel hidden');
t_true(preg_match('~id="faq-two"[^>]*>~', $out, $m) && strpos($m[0], 'hidden') === false, 'open panel not hidden');
t_true(strpos($out, '<h3 class="pf-head">') !== false, 'default heading level 3');
t_true(strpos($out, 'aria-controls="faq-one"') !== false, 'aria-controls');

// --- Mid-paragraph tags and soft breaks
$r = parse('<p>Intro {accordion}<br>{panel A}<br>Body text here</p>');
t_eq($r['parts'][0], '<p>Intro</p>', 'mid-paragraph split leaves the intro whole');
t_eq($r['parts'][1]->items[0]->parts, ['<p>Body text here</p>'], 'leading <br> trimmed and paragraph repaired');
t_eq(codes($r), ['UNCLOSED'], 'unclosed block noted');

// --- Nesting and pairing
$in = '{accordion outer}{panel P}{accordion inner}{panel Q}deep{/accordion inner}after inner{/accordion outer}';
$r = parse($in);
$outer = $r['parts'][0];
t_eq($outer->depth, 1, 'outer depth');
t_eq($outer->items[0]->parts[0]->depth, 2, 'inner depth');
t_eq($outer->items[0]->parts[1], 'after inner', 'text after inner stays in the outer panel');
t_eq(codes($r), [], 'clean nesting, no notes');
$out = html($in);
t_true(strpos($out, 'pf-nested') !== false && strpos($out, 'pf-depth-2') !== false, 'depth classes');

// --- Same-type nesting without names: nearest close
$r = parse('{accordion}{panel A}{accordion}{panel B}x{/accordion}y{/accordion}');
t_eq($r['parts'][0]->items[0]->parts[1], 'y', 'unnamed nearest-close pairing');

// --- Named close closes inner blocks left open
$r = parse('{accordion a}{panel A}{accordion b}{panel B}x{/accordion a}tail');
t_eq(codes($r), ['UNCLOSED'], 'named close of outer notes the unclosed inner');
t_eq($r['parts'][1], 'tail', 'text after named close is outside');

// --- Depth cap
$r = parse('{accordion}{panel A}{accordion}{panel B}{accordion}{panel C}{accordion}{panel D}deep{/accordion}{/accordion}{/accordion}{/accordion}');
t_true(in_array('TOO_DEEP', codes($r), true), 'fourth level noted');
$out = html('{accordion}{panel A}{accordion}{panel B}{accordion}{panel C}{accordion}{panel D}deep{/accordion}{/accordion}{/accordion}{/accordion}');
t_eq(substr_count($out, 'data-pf="accordion"'), 3, 'three widgets rendered');
t_true(strpos($out, '{accordion}') !== false && strpos($out, '{panel D}') !== false, 'fourth level shown as text');

// --- Escapes, pre, code
$r = parse('<p>Type \{accordion faq} to start.</p>');
t_eq($r['parts'], ['<p>Type {accordion faq} to start.</p>'], 'escaped tag printed without the backslash, HTML untouched');
$r = parse('<p>x</p><pre>{accordion}{panel A}</pre><p>y</p>');
t_true(!$r['found'], 'tags inside pre are ignored');
$out = html('{accordion}{panel A}<pre>{accordion}</pre><code>{/accordion}</code>text{/accordion}');
t_true(strpos($out, '<pre>{accordion}</pre>') !== false && strpos($out, '<code>{/accordion}</code>') !== false, 'pre and code restored inside a panel');
t_eq(substr_count($out, 'data-pf="accordion"'), 1, 'only the real block is a widget');

// --- Stray and orphan tags
$r = parse('text {/accordion} more');
t_eq(codes($r), ['STRAY_CLOSE'], 'stray close noted');
$out = html('{panel Lonely}hi');
t_true(strpos($out, '{panel Lonely}') !== false && strpos($out, '[ORPHAN_ITEM') !== false, 'orphan panel shown as text with a note');

// --- Bad tag
t_eq(codes(parse('{accordion faq multi}{panel A}x{/accordion}')), ['BAD_TAG', 'ORPHAN_ITEM', 'STRAY_CLOSE'], 'a tag with a missing colon is shown as text');

// --- Curly quotes (paste from a word processor)
$r = parse("{accordion:class=\u{201C}a b\u{201D}}{panel A}x{/accordion}");
t_eq($r['parts'][0]->opts['class'], 'a b', 'curly quotes understood');

// --- Titles
$r = parse('{accordion}{panel Step 1: Install|open}x{panel A &lt;em&gt;bold&lt;/em&gt; &amp; <script>x</script>}y{panel Pipe \| ok}z{/accordion}');
$it = $r['parts'][0]->items;
t_eq($it[0]->title, 'Step 1: Install', 'colon in title');
t_eq($it[1]->title, 'A <em>bold</em> &amp; x', 'escaped em kept, script dropped, & escaped');
t_eq($it[2]->title, 'Pipe | ok', 'escaped bar in title');

// --- open handling
$base = '{accordion %s}{panel One}a{panel Two|id=second}b{panel Three|open}c{/accordion}';
$o = html(sprintf($base, ':multi,open=all'));
t_eq(substr_count($o, 'aria-expanded="true"'), 3, 'open=all');
$o = html(sprintf($base, ':multi'));
t_eq(substr_count($o, 'aria-expanded="true"'), 1, 'panel open flag');
$o = html(sprintf($base, ':open=none,single'));
t_true(strpos($o, '[OPEN_SINGLE]') === false && substr_count($o, 'aria-expanded="true"') === 1, 'open=none still honors a panel open flag');
$o = html(sprintf($base, ':open=second,single'));
t_true(strpos($o, '[OPEN_SINGLE]') !== false && preg_match('~id="pf1-btn"~', $o) === 0, 'single keeps only the first open panel and says so');
t_true(preg_match('~id="second-btn" aria-expanded="true"~', $o) === 1, 'open=<id> matches the panel id option');
t_true(strpos(html(sprintf($base, ':open=9')), '[BAD_OPEN:9]') !== false, 'open=9 reports a missing panel');

// --- Looks
t_true(strpos(html('{accordion|line}{panel A}x{/accordion}'), 'pf-look-line pf-depth-1') !== false, 'line look');
t_true(strpos(html('{accordion|line}{panel A}x{/accordion}'), 'pf-ico-plus') !== false, 'line look defaults to plus icon');
t_true(strpos(html('{accordion|simple}{panel A}x{/accordion}'), 'pf-ico-chevron') !== false, 'simple keeps chevron');
t_true(strpos(html('{accordion|pills}{panel A}x{/accordion}'), '[LOOK_LATER:pills]') !== false, 'later look noted');
t_true(strpos(html('{accordion|nope}{panel A}x{/accordion}'), '[BAD_STYLE:nope]') !== false, 'unknown look noted');
t_true(strpos(html('{accordion|line}{panel A}{accordion}{panel B}x{/accordion}{/accordion}'), 'pf-look-line pf-depth-2') !== false, 'inner block inherits the parent look');
t_true(strpos(html('{accordion|line}{panel A}{accordion|simple}{panel B}x{/accordion}{/accordion}'), 'pf-look-simple pf-depth-2') !== false, 'inner block can name its own look');

// --- Accent, class, density, round, icon, label, h
$o = html('{accordion:accent=orange,class="inner wide",density=roomy,round=pill,icon=caret,label="FAQ list",h=4}{panel A|accent=#ABC,class=hot}x{/accordion}');
t_true(strpos($o, '--pf-accent:var(--cf-orange,#f77605)') !== false, 'cfd accent');
t_true(strpos($o, 'inner wide') !== false && strpos($o, 'pf-dens-roomy') !== false && strpos($o, 'pf-round-pill') !== false && strpos($o, 'pf-ico-caret') !== false, 'classes and choices');
t_true(strpos($o, 'role="group" aria-label="FAQ list"') !== false, 'label');
t_true(strpos($o, '<h4 class="pf-head">') !== false, 'heading level 4');
t_true(strpos($o, 'style="--pf-accent:#abc"') !== false && strpos($o, 'pf-item hot') !== false, 'panel accent and class');
t_true(strpos(html('{accordion:accent=primary}{panel A}x{/accordion}'), '--pf-accent:var(--bs-primary,#0d6efd)') !== false, 'bootstrap accent name');
t_true(strpos(html('{accordion:accent=url(x)}{panel A}x{/accordion}'), '[BAD_ACCENT') !== false, 'bad accent refused');
t_true(strpos(html('{accordion:accent=url(x)}{panel A}x{/accordion}'), 'style="--pf-accent:url') === false, 'bad accent never reaches the style');
t_true(strpos(html('{accordion:class="x\" onmouseover=\"y"}{panel A}z{/accordion}'), 'onmouseover') === false, 'class option cannot inject attributes');
t_true(strpos(html('{accordion}{panel A|id="x y"}z{/accordion}'), '[BAD_ID') !== false, 'bad panel id noted');
t_true(strpos(html('{accordion:h=9}{panel A}z{/accordion}'), '<h3 class="pf-head">') !== false, 'bad heading level falls back');
t_true(strpos(html('{accordion:density=huge}{panel A}z{/accordion}'), '[BAD_VALUE:density,huge]') !== false, 'bad density noted');
t_true(strpos(html('{accordion:remember,numbered}{panel A}z{/accordion}'), '[NOT_YET:remember]') !== false, 'later options noted');
t_true(strpos(html('{accordion:wobble}{panel A}z{/accordion}'), '[UNKNOWN_OPTION:wobble]') !== false, 'unknown options noted');

// --- Ids stay unique across blocks and calls
$rd = renderer();
$a = $rd->render(parse('{accordion faq}{panel A}x{/accordion}')['parts']);
$b = $rd->render(parse('{accordion faq}{panel A}x{panel A}y{/accordion}{accordion}{panel A}z{/accordion}')['parts']);
t_true(strpos($a, 'id="faq-a"') !== false, 'first block ids');
t_true(strpos($b, 'id="faq-2"') !== false && strpos($b, 'id="faq-2-a"') !== false && strpos($b, 'id="faq-2-a-2"') !== false, 'repeated names and titles get numbers');
t_true(strpos($b, '[DUP_NAME:faq]') !== false, 'repeated name is noted');

// --- Region role limit
$many = '{accordion}' . str_repeat('{panel P}x', 7) . '{/accordion}';
t_eq(substr_count(html($many), 'role="region"'), 0, 'no regions past six panels');
t_eq(substr_count(html('{accordion}{panel P}x{panel Q}y{/accordion}'), 'role="region"'), 2, 'regions up to six panels');

// --- Plain mode (Smart Search, feeds)
$p = html('<p>Lead</p>{accordion faq}{panel Shipping}Takes 3 days{panel Returns}30 days{/accordion}', [], 'plain');
t_eq($p, '<p>Lead</p><h3>Shipping</h3>Takes 3 days<h3>Returns</h3>30 days', 'plain mode: headings and text only');
t_true(strpos($p, 'data-pf') === false && strpos($p, '{') === false, 'plain mode has no widget markup or tags');

// --- Tabs until 0.2
$o = html('{tabs}{tab One}a{tab Two}b{/tabs}');
t_true(strpos($o, '[TABS_LATER]') !== false && strpos($o, '<h3>One</h3>a<h3>Two</h3>b') !== false, 'tabs print as sections for now');
t_true(strpos($o, 'data-pf') === false, 'tabs make no widget');

// --- Widget flag
$rd = renderer();
$rd->render(parse('{tabs}{tab A}x{/tabs}')['parts']);
t_true(!$rd->usedWidgets, 'tabs alone do not load assets');
$rd->render(parse('{accordion}{panel A}x{/accordion}')['parts']);
t_true($rd->usedWidgets, 'accordion loads assets');

// --- No tags
t_true(!parse('<p>plain</p>')['found'], 'no tags: nothing found');

// --- Content around is not lost
$out = html('<h2>Title</h2><p>Before</p>{accordion}{panel A}<ul><li>one</li></ul><img src="a.png">{/accordion}<p>After</p>');
t_true(strpos($out, '<h2>Title</h2><p>Before</p>') === 0 || strpos($out, '<h2>Title</h2><p>Before</p>') !== false, 'content before kept');
t_true(strpos($out, '<ul><li>one</li></ul><img src="a.png">') !== false, 'lists and images stay in the panel');
t_true(substr($out, -12) === '<p>After</p>', 'content after kept');

// --- Image-only panel is not dropped
$r = parse('{accordion}{panel Pic}<p><img src="a.png"></p>{/accordion}');
t_eq(count($r['parts'][0]->items[0]->parts), 1, 'image-only panel keeps its body');

// --- Accent helper
t_eq(Renderer::accentCss('TEAL'), 'var(--cf-teal,#05b5c3)', 'accent helper');
t_eq(Renderer::accentCss('red'), '', 'accent helper rejects other names');

t_done();
