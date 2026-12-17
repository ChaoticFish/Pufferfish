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
foreach (['cards', 'pills', 'cleanchaos', 'appropriatechaos', 'dark', 'bare'] as $lk) {
    t_true(strpos(html('{accordion|' . $lk . '}{panel A}x{/accordion}'), 'pf-look-' . $lk . ' pf-depth-1') !== false, 'look ' . $lk . ' exists for accordions');
    t_true(strpos(html('{tabs|' . $lk . '}{tab A}x{/tabs}'), 'pf-look-' . $lk . ' pf-depth-1') !== false, 'look ' . $lk . ' exists for tabs');
}
t_true(strpos(html('{accordion|chaos}{panel A}x{/accordion}'), 'pf-look-cleanchaos pf-depth-1 pf-look-chaos') !== false, 'old name chaos still works and keeps its old class');
t_true(strpos(html('{tabs|chaotic}{tab A}x{/tabs}'), 'pf-look-cleanchaos') !== false, 'old name chaotic is an alias');
t_true(strpos(html('{accordion}{panel A}x{/accordion}', ['look' => 'chaos']), 'pf-look-cleanchaos') !== false, 'a saved look of chaos becomes Clean Chaos');
t_true(strpos(html('{accordion|CleanChaos}{panel A}x{/accordion}'), 'pf-look-cleanchaos') !== false, 'look names are not case sensitive');
t_true(strpos(html('{accordion|appropriatechaos}{panel A}x{/accordion}'), 'pf-look-chaos') === false, 'Appropriate Chaos does not wear the old class');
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
t_true(strpos(html('{accordion:iconpos=left}{panel A}z{/accordion}'), '[BAD_VALUE:iconpos,left]') !== false, 'bad icon position noted');
// Stage 8: icons
t_true(strpos(html('{accordion:icon=fish}{panel A}z{/accordion}'), 'pf-ico-fish') !== false, 'fish icon set');
t_true(strpos(html('{accordion}{panel A}z{/accordion}'), 'pf-icopos-start') === false && strpos(html('{accordion}{panel A}z{/accordion}'), 'pf-norot') === false, 'icon at the end and rotating by default');
t_true(strpos(html('{accordion:iconpos=start}{panel A}z{/accordion}'), 'pf-icopos-start') !== false, 'icon position start');
t_true(strpos(html('{accordion:norotate}{panel A}z{/accordion}'), 'pf-norot') !== false && strpos(html('{accordion:rotate=off}{panel A}z{/accordion}'), 'pf-norot') !== false, 'rotate off, both spellings');
$fa = html('{accordion:icon="fa-solid fa-star"}{panel A}z{/accordion}');
t_true(strpos($fa, 'pf-ico-fa') !== false && strpos($fa, '<i class="fa-solid fa-star pf-ic-c"></i>') !== false && strpos($fa, 'pf-ic-o') === false, 'FontAwesome icon, one class set');
$fa2 = html('{accordion:icon="fa-solid fa-plus",iconopen="fa-solid fa-minus"}{panel A}z{/accordion}');
t_true(strpos($fa2, 'pf-ico-two') !== false && strpos($fa2, 'fa-solid fa-minus pf-ic-o') !== false, 'FontAwesome open twin');
t_true(strpos(html('{accordion:icon="fa-solid fa-star\" onclick=\"x"}{panel A}z{/accordion}'), '<i ') === false, 'FontAwesome value cannot inject attributes');
t_true(strpos(html('{accordion:icon="star fa-x"}{panel A}z{/accordion}'), '[BAD_VALUE:icon,star fa-x]') !== false, 'icon value must start with fa');
$img = html('{accordion:icon=img:images/icons/a b.svg}{panel A}z{/accordion}');
t_true(strpos($img, 'pf-ico-img') !== false && strpos($img, 'pf-ico-mask') !== false && strpos($img, '--pf-img-c:url(/images/icons/a%20b.svg)') !== false && strpos($img, '&quot;') === false, 'custom svg image uses the mask and an encoded path');
$img2 = html('{accordion:icon=img:images/a.png,iconopen=img:images/b.webp}{panel A}z{/accordion}');
t_true(strpos($img2, 'pf-ico-two') !== false && strpos($img2, 'pf-ico-mask') === false && strpos($img2, '--pf-img-o:url(/images/b.webp)') !== false, 'custom open image, no mask for png');
t_true(strpos(html('{accordion:icon=img:images/../secret.svg}{panel A}z{/accordion}'), '[BAD_VALUE:icon') !== false, 'image path cannot climb out of images');
t_true(strpos(html('{accordion:icon=img:media/a.svg}{panel A}z{/accordion}'), '[BAD_VALUE:icon') !== false, 'image path must start in images');
t_true(strpos(html('{accordion:icon=img:images/a.php}{panel A}z{/accordion}'), '[BAD_VALUE:icon') !== false, 'image extension checked');
t_true(strpos(html('{accordion:icon=fish,iconopen=img:images/a.svg}{panel A}z{/accordion}'), '[BAD_VALUE:iconopen') !== false, 'open twin needs a custom icon');
t_true(strpos(html('{accordion:icon=img:images/a.svg,iconopen="fa-solid fa-minus"}{panel A}z{/accordion}'), '[BAD_VALUE:iconopen') !== false, 'open twin must be the same kind');
t_true(strpos(html('{tabs:icon=fish,iconpos=start}{tab A}z{/tabs}'), 'pf-ico-fish pf-icopos-start') !== false, 'tabs take icon and position too');
// Stage 8: scroll offset
t_true(strpos(html('{accordion:offset=120}{panel A}z{/accordion}'), '--pf-offset:120px') !== false, 'scroll offset option');
t_true(strpos(html('{accordion:offset=900}{panel A}z{/accordion}'), '[BAD_VALUE:offset,900]') !== false && strpos(html('{accordion:offset=900}{panel A}z{/accordion}'), '--pf-offset') === false, 'offset above 500 refused');
t_true(strpos(html('{accordion:offset=120}{panel A}z{/accordion}'), 'pf-offs') !== false, 'a block with an offset carries the class that turns it on');
t_true(strpos(html('{accordion:offset=0}{panel A}z{/accordion}'), 'pf-offs') !== false, 'offset=0 is an offset (it beats a template margin)');
t_true(strpos(html('{accordion}{panel A}z{/accordion}'), 'pf-offs') === false, 'no offset, no class: a template scroll margin is left alone');
t_true(strpos(html('{tabs}{tab A}z{/tabs}', ['offset' => 80]), 'pf-offs') !== false && strpos(html('{accordion}{panel A}z{/accordion}', ['offset' => 80]), 'pf-offs') !== false, 'the site default offset turns it on too');
t_true(strpos(html('{accordion:offset=900}{panel A}z{/accordion}'), 'pf-offs') === false, 'a refused offset does not turn it on');
t_true(strpos(html('{accordion:offset=12px}{panel A}z{/accordion}'), '[BAD_VALUE:offset,12px]') !== false, 'offset takes plain pixels only');
// Stage 6: Wayfin
$w = html('{accordion a1:wayfin=off}{panel A}z{/accordion}');
t_true(strpos($w, 'data-wayfin-ignore') !== false && strpos($w, 'data-wayfin-heed') === false, 'wayfin=off keeps an accordion out of the menu');
$w = html('{accordion a2:wayfin=group,label="Shipping"}{panel A}z{/accordion}');
t_true(strpos($w, 'data-wayfin-separator="Shipping"') !== false, 'wayfin=group sets the separator from label=');
$w = html('{accordion my-faq:wayfin=group}{panel A}z{/accordion}');
t_true(strpos($w, 'data-wayfin-separator="My faq"') !== false, 'group label falls back to the block name');
$w = html('{accordion a3}{panel A}z{/accordion}');
t_true(strpos($w, 'data-wayfin') === false, 'an accordion lists its titles by default (no attributes)');
$w = html('{tabs t1:label="Specs"}{tab A}z{tab B}y{/tabs}');
t_true(strpos($w, 'data-wayfin-heed="Specs" data-wayfin-ignore') !== false, 'a tab set is one menu item');
$w = html('{tabs t2:wayfin=tabs}{tab A}z{tab B}y{/tabs}');
t_true(substr_count($w, 'data-wayfin-heed="') === 2 && strpos($w, 'data-wayfin-heed="A"') !== false, 'wayfin=tabs gives each tab its own item');
$w = html('{tabs t3:wayfin=off}{tab A}z{/tabs}');
t_true(strpos($w, 'data-wayfin-ignore') !== false && strpos($w, 'data-wayfin-heed') === false, 'wayfin=off on tabs');
$w = html('{accordion a4:wayfin=tabs}{panel A}z{/accordion}');
t_true(strpos($w, '[NOT_FOR_TYPE:wayfin=tabs') !== false, 'wayfin=tabs on an accordion is noted');
$w = html('{accordion a5:wayfin=bogus}{panel A}z{/accordion}');
t_true(strpos($w, '[BAD_VALUE:wayfin') !== false, 'bad wayfin value noted');

// --- Stage 5: search
$e = fn (string $in, array $d = []) => html($in, $d);
$x = $e('{accordion}{panel A}z{/accordion}');
t_true(strpos($x, 'data-pf-find="1"') !== false && strpos($x, 'data-pf-highlight="first"') !== false, 'search layers on by default');
t_true(strpos($x, 'data-pf-expand') === false, 'expand fallback off by default');
$x = $e('{accordion:search=off}{panel A}z{/accordion}');
t_true(strpos($x, 'data-pf-find') === false && strpos($x, 'data-pf-highlight') === false, 'search=off turns both layers off');
$x = $e('{tabs:nosearch}{tab A}z{/tabs}');
t_true(strpos($x, 'data-pf-find') === false && strpos($x, 'data-pf-highlight') === false, 'nosearch on tabs');
$x = $e('{accordion:search=on}{panel A}z{/accordion}', ['find' => false]);
t_true(strpos($x, 'data-pf-find') === false && strpos($x, 'data-pf-highlight="first"') !== false, 'find-in-page can be off while highlight stays on');
$x = $e('{accordion}{panel A}z{/accordion}', ['highlight' => false]);
t_true(strpos($x, 'data-pf-highlight') === false && strpos($x, 'data-pf-find="1"') !== false, 'highlight can be off while find stays on');
t_true(strpos($e('{accordion}{panel A}z{/accordion}', ['highlight_mode' => 'all']), 'data-pf-highlight="all"') !== false, 'highlight mode all');
t_true(strpos($e('{accordion}{panel A}z{/accordion}', ['expand' => true]), 'data-pf-expand="1"') !== false, 'expand fallback on accordions');
t_true(strpos($e('{tabs}{tab A}z{/tabs}', ['expand' => true]), 'data-pf-expand') === false, 'expand fallback is not for tabs');
t_true(strpos($e('{accordion:search=maybe}{panel A}z{/accordion}'), '[BAD_VALUE:search,maybe]') !== false, 'bad search value noted');
t_true(strpos($e('{accordion:search}{panel A}z{/accordion}'), 'NOT_YET') === false, 'search is no longer a later option');

// --- Stage 4: effects, flags, controls, badges
$e = fn (string $in, array $d = []) => html($in, $d);
t_true(strpos($e('{accordion}{panel A}z{/accordion}'), 'data-pf-anim="slide"') !== false, 'accordion default effect is slide');
t_true(strpos($e('{tabs}{tab A}z{/tabs}'), 'data-pf-anim="snap"') !== false, 'tabs default effect is snap');
t_true(strpos($e('{accordion:anim=fade}{panel A}z{/accordion}'), 'data-pf-anim="fade"') !== false, 'accordion fade');
t_true(strpos($e('{accordion:anim=off}{panel A}z{/accordion}'), 'data-pf-anim="snap"') !== false, 'anim=off is snap');
t_true(strpos($e('{tabs:anim=fade}{tab A}z{/tabs}'), 'data-pf-anim="fade"') !== false, 'tabs fade');
t_true(strpos($e('{tabs:anim=slide}{tab A}z{/tabs}'), '[BAD_VALUE:anim,slide]') !== false && strpos($e('{tabs:anim=slide}{tab A}z{/tabs}'), 'data-pf-anim="snap"') !== false, 'tabs cannot slide');
t_true(strpos($e('{accordion:anim=wobble}{panel A}z{/accordion}'), '[BAD_VALUE:anim,wobble]') !== false, 'bad effect noted');
t_true(strpos($e('{accordion}{panel A}z{/accordion}', ['anim' => false]), 'data-pf-anim="snap"') !== false, 'old anim false setting is snap');
t_true(strpos($e('{accordion}{panel A}z{/accordion}', ['anim' => 'fade']), 'data-pf-anim="fade"') !== false, 'site effect');
t_true(strpos($e('{tabs}{tab A}z{/tabs}', ['tabs_anim' => 'fade']), 'data-pf-anim="fade"') !== false, 'site tabs effect');
t_true(strpos($e('{accordion:anim=snap}{panel A}z{/accordion}', ['anim' => 'fade']), 'data-pf-anim="snap"') !== false, 'tag beats site effect');

$x = $e('{accordion:remember,hash,numbered}{panel A}z{/accordion}');
t_true(strpos($x, 'data-pf-remember="30"') !== false && strpos($x, 'data-pf-hash="1"') !== false && strpos($x, 'pf-numbered') !== false, 'remember, hash and numbered flags');
$x = $e('{accordion}{panel A}z{/accordion}');
t_true(strpos($x, 'data-pf-remember') === false && strpos($x, 'data-pf-hash') === false && strpos($x, 'pf-numbered') === false, 'all off by default');
$x = $e('{accordion:noremember,nohash,nonumbered}{panel A}z{/accordion}', ['remember' => true, 'hash' => true, 'numbered' => true]);
t_true(strpos($x, 'data-pf-remember') === false && strpos($x, 'data-pf-hash') === false && strpos($x, 'pf-numbered') === false, 'noX beats a site default of on');
$x = $e('{accordion:remember=off,hash=on}{panel A}z{/accordion}', ['remember' => true]);
t_true(strpos($x, 'data-pf-remember') === false && strpos($x, 'data-pf-hash="1"') !== false, 'X=on and X=off');
t_true(strpos($e('{accordion:remember=maybe}{panel A}z{/accordion}'), '[BAD_VALUE:remember,maybe]') !== false, 'bad flag value noted');
t_true(strpos($e('{accordion:remember}{panel A}z{/accordion}', ['remember_days' => 7]), 'data-pf-remember="7"') !== false, 'remember days');
t_true(strpos($e('{accordion:remember}{panel A}z{/accordion}', ['remember_days' => 9999]), 'data-pf-remember="30"') !== false, 'remember days out of range falls back');
t_true(strpos($e('{tabs:remember,hash,numbered}{tab A}z{/tabs}'), 'data-pf-remember="30"') !== false, 'tabs take the shared flags');

$x = $e('{accordion:multi,controls}{panel A}z{/accordion}');
t_true(strpos($x, 'class="pf-controls" hidden') !== false && strpos($x, 'data-pf-ctl="open"') !== false && strpos($x, 'Open all') !== false, 'controls bar on a multi accordion');
t_true(strpos($e('{accordion:controls}{panel A}z{/accordion}'), 'pf-controls') === false && strpos($e('{accordion:controls}{panel A}z{/accordion}'), '[CONTROLS_SINGLE]') !== false, 'controls on a single-open block: noted, left out');
t_true(strpos($e('{accordion}{panel A}z{/accordion}', ['controls' => true]), 'pf-controls') === false && strpos($e('{accordion}{panel A}z{/accordion}', ['controls' => true]), 'CONTROLS_SINGLE') === false, 'site controls on a single-open block: quietly left out');
t_true(strpos($e('{accordion:multi}{panel A}z{/accordion}', ['controls' => true]), 'pf-controls') !== false, 'site controls default');
t_true(strpos($e('{accordion:multi,nocontrols}{panel A}z{/accordion}', ['controls' => true]), 'pf-controls') === false, 'nocontrols');
t_true(strpos($e('{accordion:multi,controls}{panel A}z{/accordion}', ['controls_open' => 'Expand <b>all</b>']), 'Expand &lt;b&gt;all&lt;/b&gt;') !== false, 'control labels are escaped');
t_true(strpos($e('{tabs:controls}{tab A}z{/tabs}'), '[NOT_FOR_TYPE:controls') !== false, 'controls is for accordions only');

$x = $e('{accordion:copylink}{panel A}z{/accordion}');
t_true(strpos($x, 'data-pf-copylink="1"') !== false && strpos($x, 'data-pf-link-label="Copy link to %s"') !== false, 'copylink on');
t_true(strpos($e('{accordion}{panel A}z{/accordion}'), 'data-pf-copylink') === false, 'copylink off by default');
t_true(strpos($e('{accordion:nocopylink}{panel A}z{/accordion}', ['copylink' => true]), 'data-pf-copylink') === false, 'nocopylink');

$x = $e('{accordion}{panel A|badge=New}z{panel B|badge="Almost done"}z{panel C}z{/accordion}');
t_true(strpos($x, '<span class="pf-badge">New</span>') !== false && strpos($x, '<span class="pf-badge">Almost done</span>') !== false, 'badges');
t_eq(substr_count($x, 'pf-badge'), 2, 'only panels with a badge get one');
t_true(strpos($e('{accordion}{panel A|badge="<b>x</b>"}z{/accordion}'), '<b>x</b>') === false, 'badge text is plain');
t_true(strpos($e('{accordion}{panel A|badge=' . str_repeat('x', 40) . '}z{/accordion}'), str_repeat('x', 25)) === false, 'badge is cut at 24');
t_true(strpos($e('{tabs}{tab A|badge=3}z{/tabs}'), '<span class="pf-badge">3</span><span class="pf-icon"') !== false, 'tab badges');
t_true(strpos($e('{tabs}{tab A|badge=3}z{/tabs}'), 'NOT_YET') === false, 'badge is no longer a later option');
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

// --- Tabs
$o = html('{tabs specs}{tab Overview}a{tab Details|id=det}b{/tabs}');
t_true(strpos($o, 'class="pf pf-tabs pf-look-boxed pf-depth-1') !== false && strpos($o, 'data-pf="tabs"') !== false, 'tabs make a widget');
t_true(strpos($o, '<div class="pf-nav" role="tablist" aria-orientation="horizontal">') !== false, 'tablist is horizontal by default');
t_true(strpos($o, 'role="tab" class="pf-tab pf-active" id="specs-overview-btn" aria-selected="true" aria-controls="specs-overview" tabindex="0"') !== false, 'first tab is active and in the tab order');
t_true(strpos($o, 'class="pf-tab" id="det-btn" aria-selected="false" aria-controls="det" tabindex="0"') !== false, 'every tab is in the tab order, own id honored');
t_true(strpos($o, 'id="specs-overview" role="tabpanel" aria-labelledby="specs-overview-btn">') !== false, 'active pane is visible and labelled by its tab');
t_true(strpos($o, 'id="det" role="tabpanel" aria-labelledby="det-btn" hidden>') !== false, 'other panes are hidden');
t_true(strpos($o, '<h3 class="pf-pane-title">Overview</h3>') !== false, 'each pane has a title for print and stacking');
t_true(strpos($o, 'data-pf-phone="accordion" data-pf-bp="768" data-pf-h="3"') !== false, 'phone defaults');
t_true(strpos($o, 'TABS_LATER') === false, 'no "later" note for tabs');

$o = html('{tabs t:open=2,pos=start,align=center,manual,phone=menu,bp=600,label="Specs"|pills}{tab A}x{tab B}y{/tabs}');
t_true(strpos($o, 'pf-look-pills') !== false && strpos($o, 'pf-pos-start') !== false && strpos($o, 'pf-align-center') !== false, 'tab options become classes');
t_true(strpos($o, 'aria-orientation="vertical"') !== false && strpos($o, 'aria-label="Specs"') !== false, 'vertical tablist, labelled');
t_true(strpos($o, 'data-pf-manual="1"') !== false && strpos($o, 'data-pf-phone="menu"') !== false && strpos($o, 'data-pf-bp="600"') !== false && strpos($o, 'data-pf-menu-label="Specs"') !== false, 'manual, phone, bp and menu label');
t_true(strpos($o, 'id="t-b-btn" aria-selected="true"') !== false, 'open=2 makes the second tab active');

$o = html('{tabs}{tab A}x{tab B|open}y{/tabs}');
t_true(strpos($o, 'id="pf1-b-btn" aria-selected="true"') !== false, 'open flag on a tab makes it active');
$o = html('{tabs:open=all}{tab A}x{tab B}y{/tabs}');
t_true(strpos($o, '[OPEN_SINGLE]') !== false && strpos($o, 'id="pf1-a-btn" aria-selected="true"') !== false, 'open=all on tabs keeps the first, with a note');
$o = html('{tabs:open=none}{tab A}x{tab B}y{/tabs}');
t_true(strpos($o, 'id="pf1-a-btn" aria-selected="true"') !== false, 'open=none still shows a tab');

t_true(strpos(html('{tabs:bp=100}{tab A}x{/tabs}'), '[BAD_VALUE:bp,100]') !== false, 'bad breakpoint noted');
t_true(strpos(html('{tabs:bp=100}{tab A}x{/tabs}'), 'data-pf-bp="768"') !== false, 'bad breakpoint falls back');
t_true(strpos(html('{tabs:phone=wide}{tab A}x{/tabs}'), '[BAD_VALUE:phone,wide]') !== false, 'bad phone mode noted');
t_true(strpos(html('{tabs:pos=left}{tab A}x{/tabs}'), '[BAD_VALUE:pos,left]') !== false, 'bad position noted');
t_true(strpos(html('{tabs:multi}{tab A}x{/tabs}'), '[NOT_FOR_TYPE:multi,tabs]') !== false, 'accordion-only option on tabs noted');
t_true(strpos(html('{accordion:pos=top}{panel A}x{/accordion}'), '[NOT_FOR_TYPE:pos,accordion]') !== false, 'tabs-only option on an accordion noted');
t_true(strpos(html('{tabs:wibble}{tab A}x{/tabs}'), '[UNKNOWN_OPTION:wibble]') !== false, 'unknown option on tabs noted');
t_true(strpos(html('{tabs:accent=orange,class=big,density=roomy,round=pill}{tab A|accent=#abc,class=x}y{/tabs}'), 'pf-has-accent') !== false, 'accent adds pf-has-accent');
t_true(strpos(html('{tabs}{tab A|accent=#abc,class=x}y{/tabs}'), 'style="--pf-accent:#abc"') !== false, 'per-tab accent');

$o = html('{tabs}{panel A}x{panel B}y{/tabs}');
t_true(strpos($o, 'role="tab"') !== false, '{panel} works inside tabs');
$o = html('{tabs}{tab A}x{tab B}y{/tabs}', ['tabs_look' => 'line', 'look' => 'dark']);
t_true(strpos($o, 'pf-look-line') !== false, 'tabs use their own default look');
$o = html('{accordion}{panel A}x{/accordion}', ['tabs_look' => 'line', 'look' => 'dark']);
t_true(strpos($o, 'pf-look-dark') !== false, 'accordions use theirs');
$o = html('{tabs}{tab A}x{/tabs}', ['phone' => 'stack', 'bp' => 900, 'align' => 'fill']);
t_true(strpos($o, 'data-pf-phone="stack" data-pf-bp="900"') !== false && strpos($o, 'pf-align-fill') !== false, 'tabs use the admin defaults');

// Nesting: tabs inside an accordion panel, accordion inside a tab.
$o = html('{accordion a}{panel One}{tabs t}{tab X}x{tab Y}y{/tabs}{/accordion}');
t_true(strpos($o, 'pf-tabs pf-look-boxed pf-depth-2 pf-nested') !== false, 'tabs nest in an accordion');
$o = html('{tabs t}{tab X}{accordion a}{panel P}p{/accordion}{tab Y}y{/tabs}');
t_true(strpos($o, 'pf-accordion pf-look-boxed pf-depth-2 pf-nested') !== false, 'an accordion nests in a tab');
$ids = [];
preg_match_all('/ id="([^"]+)"/', $o, $m);
t_eq(count($m[1]), count(array_unique($m[1])), 'ids stay unique when nested');

// Plain mode for tabs (indexer, feeds)
$p = html('{tabs}{tab One}a{tab Two}b{/tabs}', [], 'plain');
t_eq($p, '<h3>One</h3>a<h3>Two</h3>b', 'plain mode prints tabs as headings and text');

// --- Widget flag
$rd = renderer();
$rd->render(parse('{tabs}{tab A}x{/tabs}')['parts']);
t_true($rd->usedWidgets, 'tabs load assets');
$rd = renderer();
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

// --- Reveal speeds (0.10)
$out = html('{accordion a:slidespeed=400,fadespeed=0}{panel One}x{/accordion}');
t_true(strpos($out, '--pf-slide:400ms') !== false && strpos($out, '--pf-fade:0ms') !== false, 'slidespeed and fadespeed become custom properties');
$out = html('{accordion a:slidespeed=5000}{panel One}x{/accordion}');
t_true(strpos($out, '--pf-slide') === false && strpos($out, '[BAD_VALUE:slidespeed,5000]') !== false, 'a speed over 2000 is refused with a note');
$out = html('{accordion a:fadespeed=fast}{panel One}x{/accordion}');
t_true(strpos($out, '--pf-fade') === false && strpos($out, '[BAD_VALUE:fadespeed,fast]') !== false, 'a non-numeric speed is refused with a note');
$out = html('{accordion a}{panel One}x{/accordion}');
t_true(strpos($out, '--pf-slide') === false && strpos($out, '--pf-fade') === false, 'no speed in the tag, none in the markup');
$out = html('{tabs t:fadespeed=300}{tab One}x{/tabs}');
t_true(strpos($out, '--pf-fade:300ms') !== false, 'tabs take fadespeed too');

// --- Pause media (0.10)
t_true(strpos(html('{accordion a}{panel One}x{/accordion}'), 'data-pf-nopause') === false, 'pause is the default');
t_true(strpos(html('{accordion a:nopause}{panel One}x{/accordion}'), 'data-pf-nopause="1"') !== false, 'nopause turns it off for the block');
t_true(strpos(html('{accordion a}{panel One}x{/accordion}', ['pause_media' => false]), 'data-pf-nopause="1"') !== false, 'the site setting turns it off');
t_true(strpos(html('{accordion a:pause}{panel One}x{/accordion}', ['pause_media' => false]), 'data-pf-nopause') === false, 'pause turns it back on for a block');

// --- Style block mode for a strict Content-Security-Policy (0.10)
$tag = '{accordion a:accent=teal,icon=img:images/x.svg,slidespeed=300}{panel One|accent=orange}x{/accordion}';
$out = html($tag);
t_true(strpos($out, ' style="') !== false, 'attribute mode writes style attributes');
$rend = renderer(['style_mode' => 'sheet']);
$r    = parse($tag);
$out  = $rend->render($r['parts'], 'html');
$sheet = $rend->styleSheet();
t_true(strpos($out, ' style=') === false, 'sheet mode writes no style attribute');
t_true(preg_match_all('/data-pf-s="([0-9a-f]{8})"/', $out, $m) === 2, 'sheet mode marks the block and the panel');
t_true(strpos($sheet, '--pf-accent:var(--cf-teal,#05b5c3)') !== false && strpos($sheet, '--pf-slide:300ms') !== false && strpos($sheet, '--pf-img-c:url(/images/x.svg)') !== false && strpos($sheet, '--pf-accent:var(--cf-orange,#f77605)') !== false, 'the style block holds every declaration');
t_true(preg_match('/^(\[data-pf-s="[0-9a-f]{8}"\]\{[^{}]*\})+$/', $sheet) === 1, 'the style block is plain rules');
t_eq($rend->styleSheet(), '', 'the style block is handed out once');
$rend2 = renderer(['style_mode' => 'sheet']);
$out2  = $rend2->render(parse('{tip RTO|Words|accent=teal}')['parts'] ?: ['{tip RTO|Words|accent=teal}'], 'html');
t_true(strpos($out2, ' style=') === false && strpos($rend2->styleSheet(), '--pf-accent') !== false, 'tips use the style block too');

t_done();
