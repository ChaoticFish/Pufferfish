<?php
// Stage 9: tips (tooltips and toggletips). Run: php tests/tips_test.php
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\ArticleSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\Fields;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

final class TipSource implements ArticleSource
{
    public function fetch(string $ref, array $fields): array
    {
        $none = ['ok' => false, 'id' => 0, 'title' => '', 'alias' => '', 'html' => '', 'note' => '', 'args' => []];

        if ($ref === 'glossary/rto') {
            $html = Fields::render(['title' => 'RTO', 'introtext' => '<p>How <em>fast</em> we are back. <a href="/glossary#rto">More</a> <script>x</script></p>', 'fulltext' => ''], $fields, ['url' => '/g/rto', 'more' => 'Read more']);

            return ['ok' => true, 'id' => 5, 'title' => 'RTO', 'alias' => 'rto', 'html' => $html, 'note' => '', 'args' => []];
        }

        if ($ref === 'glossary/empty') {
            return ['ok' => true, 'id' => 6, 'title' => 'Empty', 'alias' => 'empty', 'html' => '', 'note' => '', 'args' => []];
        }

        if ($ref === 'secret') {
            return ['note' => 'ART_RESTRICTED', 'args' => [$ref]] + $none;
        }

        return ['note' => 'ART_NOT_FOUND', 'args' => [$ref]] + $none;
    }

    public function category(string $alias, string $order, int $limit): array
    {
        return ['refs' => [], 'note' => '', 'args' => []];
    }
}

function tp(string $in, array $d = [], ?ArticleSource $src = null, string $mode = 'html', ?callable $resolver = null): string
{
    $r    = (new TagParser())->parse($in);
    $rend = new Renderer($d, fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
    $rend->setSource($src);
    $rend->setTipResolver($resolver);
    $parts = $r['found'] ? $r['parts'] : [$in];

    return $rend->render($parts, $mode);
}

// --- A plain tooltip
$h = tp('<p>Our {tip RTO|Recovery time objective} is short.</p>');
t_true(strpos($h, 'data-pf-tip="tip"') !== false, 'plain text makes a tooltip');
t_true(strpos($h, 'role="tooltip"') !== false && strpos($h, 'aria-describedby="pft-') !== false, 'tooltip has role=tooltip and aria-describedby');
t_true(strpos($h, '<span class="pf-tipt" tabindex="0"') !== false, 'the word is focusable');
t_true(strpos($h, '>Recovery time objective</span>') !== false, 'tip text is in the bubble');
t_true(strpos($h, ' hidden>') !== false, 'the bubble starts hidden');
t_true(strpos($h, 'pf-tl-boxed') !== false && strpos($h, 'pf-tp-top') !== false, 'default look and side');
t_true(strpos($h, '<p>Our ') === 0 && substr($h, -17) === ' is short.</p>' || strpos($h, ' is short.</p>') !== false, 'surrounding text is kept');

// --- Toggletip: a link or click
$h = tp('{tip RTO|See <a href="/glossary#rto">the glossary</a>}');
t_true(strpos($h, 'data-pf-tip="toggle"') !== false && strpos($h, '<button type="button" class="pf-tipt" aria-expanded="false"') !== false, 'a link makes a toggletip with a real button');
t_true(strpos($h, '<a href="/glossary#rto">the glossary</a>') !== false, 'the link survives');
t_true(strpos($h, 'role="status"') !== false && strpos($h, 'class="pf-live"') !== false, 'toggletip has a live region');
t_true(strpos($h, 'role="tooltip"') === false, 'a toggletip is not role=tooltip');
$h = tp('{tip RTO|Plain text|click}');
t_true(strpos($h, 'data-pf-tip="toggle"') !== false, 'click makes a toggletip');

// --- Options
$h = tp('{tip RTO|Text|pos=bottom,look=dark,class=term,accent=orange}');
t_true(strpos($h, 'pf-tl-dark') !== false && strpos($h, 'pf-tp-bottom') !== false && strpos($h, ' term') !== false, 'look, pos and class apply');
t_true(strpos($h, '--pf-accent:var(--cf-orange') !== false, 'accent applies');
t_true(strpos(tp('{tip a|b|pos=left}'), 'pf-tp-start') !== false, 'pos=left reads as start');
t_true(strpos(tp('{tip a|b|pos=sideways}'), '[BAD_VALUE:pos,sideways]') !== false, 'a bad side is noted');
t_true(strpos(tp('{tip a|b|look=neon}'), '[BAD_VALUE:look,neon]') !== false, 'a bad look is noted');
$h = tp('{tip a|b|psoition=top}');
t_true(strpos($h, '[UNKNOWN_OPTION:psoition]') !== false && strpos($h, 'psoition=top') === false, 'a misspelled option is noted, not shown as text');
$h = tp('{tip a|id=7}');
t_true(strpos($h, '>id=7</span>') !== false, 'a lone key=value after the word is the text, not options');
t_true(strpos(tp('{tip a|b', ['tip_look' => 'chaos']), 'pf-tl-') === false, 'an unclosed tag is left alone');
t_true(strpos(tp('{tip a|b}', ['tip_look' => 'chaos', 'tip_pos' => 'end']), 'pf-tl-chaos pf-tp-end') !== false, 'site defaults for look and side');

// --- Text that only looks like options stays text
$h = tp('{tip DR|Disaster, recovery}');
t_true(strpos($h, 'Disaster, recovery') !== false, 'commas in the text are not options');
$h = tp('{tip Pipe|One \| two}');
t_true(strpos($h, 'One | two') !== false, 'an escaped bar is kept in the text');
$h = tp('{tip A|First|Second}');
t_true(strpos($h, 'First|Second') !== false, 'two text segments join with a bar');

// --- Safety
$h = tp('{tip x|<script>alert(1)</script>Safe <a href="javascript:alert(1)">bad</a> <b onclick="x">bold</b>}');
t_true(strpos($h, '<script') === false && strpos($h, 'javascript:') === false && strpos($h, 'onclick') === false, 'script, javascript: links and attributes are dropped');
t_true(strpos($h, '<b>bold</b>') !== false, 'b is kept without attributes');
t_true(strpos($h, 'bad') !== false, 'a link with an unsafe address keeps its words');
t_eq(Text::tipHtml('a <a href="https://x.test/a?b=1&amp;c=2">l</a>')[0], 'a <a href="https://x.test/a?b=1&amp;c=2">l</a>', 'https links are kept and escaped');
t_eq(Text::tipHtml('<a href="data:text/html;base64,AAA">x</a>'), ['x', false], 'data: links are dropped');
t_eq(Text::tipHtml('<a href=" JaVa&#x09;script:alert(1)">x</a>'), ['x', false], 'disguised javascript: is dropped');
t_eq(Text::tipHtml('<a href="/rel">x</a>')[1], true, 'a relative link counts as a link');
t_eq(Text::tipHtml('<em>open')[0], '<em>open</em>', 'open tags are closed');
t_eq(Text::tipHtml('a < b & c')[0], 'a &lt; b &amp; c', 'stray < and & are escaped');
$h = tp('{tip x|&lt;a href=&quot;/x&quot;&gt;encoded&lt;/a&gt;}');
t_true(strpos($h, '<a href="/x">encoded</a>') !== false, 'entity-encoded markup from an editor is decoded and checked');
$h = tp('{tip &lt;b&gt;w&lt;/b&gt;|t}');
t_true(strpos($h, '<span class="pf-tipt" tabindex="0" aria-describedby="pft-') !== false && strpos($h, '>w</span>') !== false, 'the word is plain text');

// --- Where tips are (and aren't) read
t_true(strpos(tp('<pre>{tip a|b}</pre>'), '{tip a|b}') !== false, 'tags inside <pre> are left alone');
t_true(strpos(tp('<code>{tip a|b}</code>'), '{tip a|b}') !== false, 'tags inside <code> are left alone');
t_eq(tp('\{tip a|b}'), '{tip a|b}', 'an escaped tip prints the tag');
t_true(strpos(tp('{accordion t}{panel P}Has a {tip RTO|Recovery}{/accordion}'), 'data-pf-tip="tip"') !== false, 'tips work inside panels');
t_true(strpos(tp('{tabs t}{tab One}A {tip x|y}{/tabs}'), 'data-pf-tip="tip"') !== false, 'tips work inside tab panes');
$h = tp('{tip a|one} and {tip b|two}');
preg_match_all('/id="(pft-\d+)"/', $h, $m);
t_eq(count(array_unique($m[1])), 2, 'each tip gets its own id');
t_true(strpos(tp('{tip a|b}'), 'class="pf-tipw') !== false, 'a tip with nothing else in the text still renders');

// --- No widget in the indexer, feeds and JSON
t_eq(tp('See {tip RTO|Recovery <em>time</em>} now.', [], null, 'plain'), 'See RTO (Recovery time) now.', 'plain mode gives the word and its text in brackets');

// --- No text
$h = tp('{tip RTO}');
t_true(strpos($h, '[TIP_NO_TEXT:RTO]') !== false && strpos($h, 'RTO') !== false && strpos($h, 'pf-tipw') === false, 'no text: a note and the plain word');
$h = tp('{tip RTO}', [], null, 'html', fn (string $w): ?string => $w === 'RTO' ? 'Answered <em>by the hook</em>' : null);
t_true(strpos($h, 'Answered <em>by the hook</em>') !== false && strpos($h, 'data-pf-tip="tip"') !== false, 'the resolve hook can supply the text');
$h = tp('{tip RTO}', [], null, 'html', fn (string $w): ?string => '<script>x</script><a href="/ok">link</a>');
t_true(strpos($h, '<script') === false && strpos($h, 'data-pf-tip="toggle"') !== false, 'hook text is cleaned, and a link in it makes a toggletip');
$h = tp('{tip RTO|Own text}', [], null, 'html', fn (string $w): ?string => 'Hook text');
t_true(strpos($h, 'Own text') !== false && strpos($h, 'Hook text') === false, 'text in the tag wins over the hook');

// --- From an article
$src = new TipSource();
$h = tp('{tip RTO|from=glossary/rto:excerpt}', [], $src);
t_true(strpos($h, 'How fast we are back.') !== false && strpos($h, 'pf-tipw') !== false, 'tip text from an article (the excerpt is plain text)');
$h = tp('{tip RTO|from=glossary/rto:intro}', [], $src);
t_true(strpos($h, 'How <em>fast</em>') !== false, 'intro keeps em');
t_true(strpos($h, 'data-pf-tip="toggle"') !== false && strpos($h, '<a href="/glossary#rto">More</a>') !== false, 'a link in the article text makes a toggletip');
$h = tp('{tip RTO|from=glossary/rto,fields=intro}', [], $src);
t_true(strpos($h, 'How <em>fast</em>') !== false, 'fields= works beside from=');
t_true(strpos($h, 'pf-src') === false && strpos($h, '<p>') === false && strpos($h, '<script') === false, 'article wrappers, paragraphs and scripts are gone');
$h = tp('{tip RTO|from=secret}', [], $src);
t_true(strpos($h, '[ART_RESTRICTED:secret]') !== false && strpos($h, 'pf-tipw') === false && strpos($h, 'RTO') !== false, 'a blocked article leaves the plain word, with a note for editors');
$h = tp('{tip RTO|from=nope}', [], $src);
t_true(strpos($h, '[ART_NOT_FOUND:nope]') !== false && strpos($h, 'pf-tipw') === false, 'a missing article leaves the plain word');
$h = tp('{tip RTO|from=glossary/empty}', [], $src);
t_true(strpos($h, 'pf-tipw') === false, 'an article with nothing to show leaves the plain word');
$h = tp('{tip RTO|from=glossary/rto:excerpt}', [], null);
t_true(strpos($h, '[NO_SOURCE]') !== false && strpos($h, 'pf-tipw') === false, 'no article source: a note and the plain word');
$h = tp('{tip RTO|from=@@bad}', [], $src);
t_true(strpos($h, '[FROM_BAD') !== false, 'a bad reference is noted');
t_eq(tp('x {tip RTO|from=glossary/rto}', [], $src, 'plain'), 'x RTO', 'article tips are left out of the index and feeds');

// --- usedWidgets, so the plugin loads the assets
$rend = new Renderer([]);
$rend->render([ '{tip a|b}' ]);
t_true($rend->usedWidgets, 'a tip makes the plugin load the CSS and script');
$rend = new Renderer([]);
$rend->render(['plain text']);
t_true(!$rend->usedWidgets, 'text with no tip loads nothing');

t_done();
