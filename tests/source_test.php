<?php
// Stage 7: panels from articles, with a fake article source. Run: php tests/source_test.php
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\ArticleSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\Fields;

final class FakeSource implements ArticleSource
{
    public array $asked = [];
    public array $arts = [
        '12'      => ['id' => 12, 'title' => 'Shipping & Delivery', 'alias' => 'shipping', 'intro' => '<p>Ships in 2 days.</p>', 'full' => '<p>Tracked.</p>'],
        '7'       => ['id' => 7, 'title' => 'Returns', 'alias' => 'returns-policy', 'intro' => '<p>30 days.</p>', 'full' => ''],
        'returns-policy' => ['id' => 7, 'title' => 'Returns', 'alias' => 'returns-policy', 'intro' => '<p>30 days.</p>', 'full' => ''],
        '30'      => ['id' => 30, 'title' => 'News A', 'alias' => 'news-a', 'intro' => '<p>A.</p>', 'full' => ''],
        '31'      => ['id' => 31, 'title' => 'News B', 'alias' => 'news-b', 'intro' => '<p>B.</p>', 'full' => ''],
    ];
    public array $blocked = ['99' => 'ART_RESTRICTED', '98' => 'ART_UNPUBLISHED'];

    public function fetch(string $ref, array $fields): array
    {
        $this->asked[] = [$ref, $fields];
        $none = ['ok' => false, 'id' => 0, 'title' => '', 'alias' => '', 'html' => '', 'note' => '', 'args' => []];

        if (isset($this->blocked[$ref])) {
            return ['note' => $this->blocked[$ref], 'args' => [$ref]] + $none;
        }

        if (!isset($this->arts[$ref])) {
            return ['note' => 'ART_NOT_FOUND', 'args' => [$ref]] + $none;
        }

        $a    = $this->arts[$ref];
        $html = Fields::render(['title' => $a['title'], 'introtext' => $a['intro'], 'fulltext' => $a['full']], $fields, ['url' => '/a/' . $a['alias'], 'more' => 'Read more']);

        return ['ok' => true, 'id' => $a['id'], 'title' => $a['title'], 'alias' => $a['alias'], 'html' => $html, 'note' => '', 'args' => []];
    }

    public function category(string $alias, string $order, int $limit): array
    {
        $this->asked[] = ['cat:' . $alias, [$order, $limit]];

        return $alias === 'press'
            ? ['refs' => ['30', '31'], 'note' => '', 'args' => []]
            : ['refs' => [], 'note' => 'ART_CAT_NOT_FOUND', 'args' => [$alias]];
    }
}

function go(string $in, ?FakeSource $src = null, string $mode = 'html'): string
{
    $r    = (new TagParser())->parse($in);
    $rend = new Renderer([], fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
    $rend->setSource($src);
    $out = $rend->render($r['parts'], $mode);

    foreach ($r['notes'] as $n) {
        $out = $rend->note($n['code'], $n['args']) . $out;
    }

    return $out;
}

// --- Fields helpers
t_eq(Fields::parse('intro+fulltext'), ['fields' => ['intro', 'fulltext'], 'bad' => []], 'field list with +');
t_eq(Fields::parse('Body, excerpt')['fields'], ['body', 'excerpt'], 'field list with commas and case');
t_eq(Fields::parse('nope+field:price')['bad'], ['nope'], 'unknown field reported');
t_eq(Fields::parse('field:price')['fields'], ['field:price'], 'custom field accepted');
t_true(Fields::validRef('12') && Fields::validRef('returns-policy') && Fields::validRef('faqs/shipping'), 'good references');
t_true(!Fields::validRef('a/b/c') && !Fields::validRef('bad ref') && !Fields::validRef("x'y") && !Fields::validRef(''), 'bad references');
t_eq(Fields::parseList('12, returns-policy,cat:press,faqs/shipping'), ['refs' => ['12', 'returns-policy', 'cat:press', 'faqs/shipping'], 'bad' => []], 'whole-block list');
t_eq(Fields::parseList('12,cat:bad alias,a b')['bad'], ['cat:bad alias', 'a b'], 'bad list entries');
t_eq(Fields::parseOne('12:intro+fulltext'), ['ref' => '12', 'fields' => 'intro+fulltext'], 'panel from= with fields');
t_eq(Fields::parseOne('faqs/shipping'), ['ref' => 'faqs/shipping', 'fields' => ''], 'panel from= alone');
t_eq(Fields::parseOne('bad ref:body'), null, 'panel from= bad ref');

$ok = ['state' => 1, 'publish_up' => '2026-01-01 00:00:00', 'publish_down' => null, 'access' => 1, 'category_published' => 1, 'category_access' => 1];
$now = '2026-12-03 12:00:00';
t_eq(Fields::blocked($ok, $now, [1, 2]), '', 'visible article');
t_eq(Fields::blocked(['state' => 0] + $ok, $now, [1]), 'UNPUBLISHED', 'unpublished');
t_eq(Fields::blocked(['publish_up' => '2027-01-01 00:00:00'] + $ok, $now, [1]), 'UNPUBLISHED', 'not yet published');
t_eq(Fields::blocked(['publish_down' => '2026-06-01 00:00:00'] + $ok, $now, [1]), 'UNPUBLISHED', 'expired');
t_eq(Fields::blocked(['category_published' => 0] + $ok, $now, [1]), 'CAT_UNPUBLISHED', 'category unpublished');
t_eq(Fields::blocked(['access' => 3] + $ok, $now, [1, 2]), 'RESTRICTED', 'article access level');
t_eq(Fields::blocked(['category_access' => 3] + $ok, $now, [1, 2]), 'CAT_RESTRICTED', 'category access level');

$row = ['title' => 'T <b>', 'introtext' => '<p>One two three four five.</p>', 'fulltext' => '<p>More.</p>', 'images' => '{"image_intro":"images/a.jpg#joomlaImage://local-images/a.jpg?width=10","image_intro_alt":"Alt \"q\""}'];
t_eq(Fields::render($row, ['title'], []), '<div class="pf-src pf-src-title"><p>T &lt;b&gt;</p></div>', 'title field escaped');
t_eq(Fields::render($row, ['body'], []), '<div class="pf-src pf-src-body"><p>One two three four five.</p><p>More.</p></div>', 'body = intro + fulltext');
t_eq(Fields::render($row, ['excerpt'], ['limit' => 3]), '<div class="pf-src pf-src-excerpt"><p>One two three…</p></div>', 'excerpt cut to words');
t_eq(Fields::render($row, ['image'], []), '<div class="pf-src pf-src-image"><img src="images/a.jpg" alt="Alt &quot;q&quot;" loading="lazy"></div>', 'image strips the Joomla suffix and escapes alt');
t_eq(Fields::render($row, ['image'], ['base' => '/']), '<div class="pf-src pf-src-image"><img src="/images/a.jpg" alt="Alt &quot;q&quot;" loading="lazy"></div>', 'relative image anchored at the site root');
t_eq(Fields::render($row, ['image'], ['base' => '/sub/']), '<div class="pf-src pf-src-image"><img src="/sub/images/a.jpg" alt="Alt &quot;q&quot;" loading="lazy"></div>', 'relative image anchored under a subfolder install');
t_eq(Fields::render(['images' => '{"image_intro":"/x/a.jpg"}'], ['image'], ['base' => '/sub/']), '<div class="pf-src pf-src-image"><img src="/x/a.jpg" alt="" loading="lazy"></div>', 'root-relative image left alone');
t_eq(Fields::render(['images' => '{"image_intro":"https://e.com/a.jpg"}'], ['image'], ['base' => '/']), '<div class="pf-src pf-src-image"><img src="https://e.com/a.jpg" alt="" loading="lazy"></div>', 'absolute image left alone');
t_eq(Fields::render($row, ['link'], ['url' => '/x?a=1&b=2', 'more' => 'More']), '<div class="pf-src pf-src-link"><p><a href="/x?a=1&amp;b=2">More</a></p></div>', 'link field');
t_eq(Fields::render($row, ['link'], []), '', 'link field without a url is empty');
t_eq(Fields::render($row, ['field:price'], ['custom' => fn ($a) => $a === 'price' ? '<b>$5</b>' : '']), '<div class="pf-src pf-src-field-price"><b>$5</b></div>', 'custom field');
t_eq(Fields::render(['images' => '{"image_intro":"javascript:alert(1)"}'], ['image'], []), '', 'unsafe image source dropped');
t_eq(Fields::render($row, ['body'], ['process' => fn ($h) => strtoupper($h)]), '<div class="pf-src pf-src-body"><P>ONE TWO THREE FOUR FIVE.</P><P>MORE.</P></div>', 'process callback applies to text fields');

// --- Parser: a block with from= has no closing tag
$r = (new TagParser())->parse('<p>Before</p>{accordion faq:from="12,7"|boxed}<p>After</p>');
t_true(!in_array('UNCLOSED', array_map(fn ($n) => $n['code'], $r['notes']), true), 'from= block needs no closing tag');
t_eq(count($r['parts']), 3, 'text, block, text');
t_eq($r['parts'][2], '<p>After</p>', 'text after the block stays outside it');
t_eq(count($r['parts'][1]->items), 0, 'the block starts with no panels (they come at render time)');

// --- Whole block from a list
$src = new FakeSource();
$h = go('{accordion faq:from="12,returns-policy",multi}', $src);
t_true(strpos($h, 'Shipping &amp; Delivery') !== false && strpos($h, '>Returns<') !== false, 'whole block: titles from articles');
t_true(strpos($h, 'id="shipping"') !== false && strpos($h, 'id="returns-policy"') !== false, 'whole block: panel ids from aliases');
t_true(strpos($h, '<p>Ships in 2 days.</p><p>Tracked.</p>') !== false, 'whole block: body is intro + fulltext by default');
t_true(strpos($h, 'data-pf-multi="1"') !== false, 'whole block takes the usual options');
t_eq($src->asked[0][1], ['body'], 'default field is body');

$src = new FakeSource();
$h = go('{tabs t:from="12,7",fields=excerpt+link}', $src);
t_true(strpos($h, 'role="tab"') !== false && strpos($h, 'pf-src-excerpt') !== false && strpos($h, 'href="/a/shipping"') !== false, 'tabs from articles with fields=');
t_eq($src->asked[0][1], ['excerpt', 'link'], 'fields= passed on');

// Stage 8: the site's default fields
$goDef = function (string $in, array $defaults) {
    $src  = new FakeSource();
    $r    = (new TagParser())->parse($in);
    $rend = new Renderer($defaults, fn (string $c, array $a): string => '[' . $c . ']');
    $rend->setSource($src);
    $rend->render($r['parts'], 'html');
    return $src->asked[0][1] ?? null;
};
t_eq($goDef('{accordion a:from=12}', ['source_fields' => 'image+intro+link']), ['image', 'intro', 'link'], 'site default fields apply to a pulled article');
t_eq($goDef('{accordion a:from=12,fields=excerpt}', ['source_fields' => 'image+intro+link']), ['excerpt'], 'fields= on a tag beats the site default');
t_eq($goDef('{accordion a:from=12}', ['source_fields' => 'nonsense']), ['body'], 'a bad default falls back to body');
t_eq($goDef('{accordion a:from=12}', []), ['body'], 'no default means body');

// --- Categories
$src = new FakeSource();
$h = go('{accordion news:from=cat:press,order=date,limit=1}', $src);
t_eq($src->asked[0], ['cat:press', ['date', 1]], 'category asked with order and limit');
t_true(strpos($h, 'News A') !== false && strpos($h, 'News B') !== false, 'category panels rendered');
$h = go('{accordion n:from=cat:nope}', new FakeSource());
t_true(strpos($h, '[ART_CAT_NOT_FOUND:nope]') !== false && strpos($h, 'pf-accordion') === false, 'unknown category: a note and no empty block');
$src = new FakeSource();
go('{accordion n:from=cat:press,order=bogus}', $src);
t_eq($src->asked[0][1][0], 'ordering', 'bad order falls back to ordering');
$src = new FakeSource();
go('{accordion n:from=cat:press,limit=500}', $src);
t_eq($src->asked[0][1][1], Fields::MAX_PANELS, 'limit is capped');

// --- Single panels
$src = new FakeSource();
$h = go('{accordion a}{panel Mine|id=mine}Hand text.{panel|from=12:intro,open}{panel Our returns|from=returns-policy:excerpt+title}After.{/accordion}', $src);
t_true(strpos($h, 'Hand text.') !== false, 'manual panels stay');
t_true(strpos($h, 'Shipping &amp; Delivery') !== false && strpos($h, '<p>Ships in 2 days.</p></div>') !== false && strpos($h, 'Tracked.') === false, 'blank title takes the article title; fields= on the panel limits the text');
t_true(strpos($h, 'Our returns') !== false, 'a given title wins');
t_true(strpos($h, 'After.') !== false, 'text after the tag joins the panel');
t_true(strpos($h, 'class="pf-item pf-open"') !== false, 'open works on a pulled panel');
$order = [];
preg_match_all('~class="pf-title">([^<]*)<~', $h, $m);
t_eq($m[1], ['Mine', 'Shipping &amp; Delivery', 'Our returns'], 'panel order is kept');

// --- Visitors see nothing for blocked articles; editors get notes
$h = go('{accordion a}{panel Keep}x{panel|from=99}{panel|from=98}{panel|from=404}{/accordion}', new FakeSource());
t_true(strpos($h, 'Keep') !== false && substr_count($h, 'class="pf-item') === 1, 'blocked and missing articles leave no panel');
t_true(strpos($h, '[ART_RESTRICTED:99]') !== false && strpos($h, '[ART_UNPUBLISHED:98]') !== false && strpos($h, '[ART_NOT_FOUND:404]') !== false, 'notes carry the reason');
$h = go('{accordion a:from="12,99,404"}', new FakeSource());
t_eq(substr_count($h, 'class="pf-item'), 1, 'whole block skips blocked articles and keeps the rest');

// --- Bad input
$h = go('{accordion a}{panel|from=bad ref}x{/accordion}', new FakeSource());
t_true(strpos($h, '[FROM_BAD:bad ref]') !== false, 'bad panel reference noted');
$h = go('{accordion a:from="12,bad ref"}', new FakeSource());
t_true(strpos($h, '[FROM_BAD:bad ref]') !== false && strpos($h, 'Shipping') !== false, 'bad entry noted, the rest still pulled');
$src = new FakeSource();
go('{accordion a:from=12,fields=intro+nope}', $src);
t_eq($src->asked[0][1], ['intro'], 'unknown field dropped');
t_true(strpos(go('{accordion a:from=12,fields=nope}', new FakeSource()), '[FIELD_BAD:nope]') !== false, 'unknown field noted');
$h = go('{accordion a:from}', new FakeSource());
t_true(strpos($h, '[BAD_VALUE:from') !== false, 'from without a value noted');

// --- No source (indexer, feeds, or not wired)
$h = go('{accordion a:from=12}', null);
t_true(strpos($h, '[NO_SOURCE]') !== false && strpos($h, 'pf-accordion') === false, 'no source: a note, nothing else');
$h = go('{accordion a}{panel Keep}x{panel|from=12}{/accordion}', null);
t_true(strpos($h, '[NO_SOURCE]') !== false && substr_count($h, 'class="pf-item') === 1, 'no source: manual panels still render');
$src = new FakeSource();
$h = go('{accordion a}{panel Keep}x{panel|from=12}{/accordion}{accordion b:from="12,7"}', $src, 'plain');
t_true(strpos($h, 'Keep') !== false && strpos($h, 'Shipping') === false && !$src->asked, 'indexer and feeds skip pulled articles and never ask for them');

// --- Nesting: a pulled panel inside tabs inside an accordion
$h = go('{accordion o}{panel Outer}{tabs i:from="12,7"}{/accordion}', new FakeSource());
t_true(strpos($h, 'pf-depth-2') !== false && strpos($h, 'pf-tabs') !== false, 'a from= block can sit inside a panel');

t_done();
