<?php
// 0.11: schema=faq. Run: php tests/faq_test.php
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;

function fq(string $in, array $d = []): string
{
    $r = new Renderer($d + ['faq_markup' => true], fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
    $p = (new TagParser())->parse($in);

    return $r->render($p['parts'], 'html');
}
function ld(string $h): ?array
{
    if (!preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $h, $m)) {
        return null;
    }

    return json_decode($m[1], true);
}

$in = '{accordion f:schema=faq}{panel What is <em>RTO</em>?}<p>How <strong>fast</strong> we are back. <a href="/g#rto" class="x" onclick="y()">More</a></p>{panel Second}Two{/accordion}';
$h  = fq($in);
$j  = ld($h);
t_true($j !== null && $j['@type'] === 'FAQPage' && $j['@context'] === 'https://schema.org', 'a FAQPage block follows the accordion');
t_eq(count($j['mainEntity']), 2, 'one Question per panel');
t_eq($j['mainEntity'][0]['name'], 'What is RTO?', 'the question is plain text');
t_eq($j['mainEntity'][0]['acceptedAnswer']['text'], '<p>How <strong>fast</strong> we are back. <a href="/g#rto">More</a></p>', 'the answer keeps only allowed tags and href');
t_eq($j['mainEntity'][1]['acceptedAnswer']['text'], 'Two', 'a plain answer');
t_true(strpos($h, '</div><script type="application/ld+json">') !== false, 'the markup sits right after the widget');
t_true(substr_count($h, 'data-pf="accordion"') === 1, 'the widget is unchanged');

// off by default
$h = fq($in, ['faq_markup' => false]);
t_true(ld($h) === null && strpos($h, '[FAQ_OFF]') !== false, 'site switch off: no markup, a note');
t_true(ld(fq('{accordion f}{panel A}x{/accordion}')) === null, 'no schema option: no markup');
$h = fq('{accordion f:schema}{panel A}x{/accordion}');
t_true(ld($h) !== null, 'a bare schema means faq');
$h = fq('{accordion f:schema=product}{panel A}x{/accordion}');
t_true(ld($h) === null && strpos($h, '[BAD_VALUE:schema,product]') !== false, 'another value is a bad value');
t_true(strpos(fq('{tabs t:schema=faq}{tab A}x{/tabs}'), '[NOT_FOR_TYPE:schema,tabs]') !== false && ld(fq('{tabs t:schema=faq}{tab A}x{/tabs}')) === null, 'tabs do not take it');

// one per page
$r = new Renderer(['faq_markup' => true], fn ($c, $a) => "[$c]");
$p = (new TagParser())->parse('{accordion a:schema=faq}{panel A}x{/accordion}{accordion b:schema=faq}{panel B}y{/accordion}');
$h = $r->render($p['parts']);
t_eq(substr_count($h, 'application/ld+json'), 1, 'one FAQPage per page');
t_true(strpos($h, '[FAQ_SECOND]') !== false, 'the second block gets a note');

// safety
$h = fq('{accordion f:schema=faq}{panel Q</script><b>x}A <script>alert(1)</script>B <a href="javascript:alert(1)">bad</a> <a href="https://e.com/?a=1&b=2">ok</a> & </script>{/accordion}');
$ldPart = substr($h, strpos($h, '<script type="application/ld+json">'));
t_eq(substr_count($ldPart, '</script>'), 1, 'nothing in the text can close the script block');
t_true(strpos(substr($ldPart, 35, -9), '<') === false, 'the JSON holds no raw angle brackets');
$j = ld($h);
t_true($j !== null && strpos($j['mainEntity'][0]['acceptedAnswer']['text'], 'alert') === false && strpos($j['mainEntity'][0]['acceptedAnswer']['text'], 'javascript') === false, 'scripts and javascript: links are removed');
t_true(strpos($j['mainEntity'][0]['acceptedAnswer']['text'], 'href="https://e.com/?a=1&amp;b=2"') !== false, 'a good link stays, escaped');

// notes never leak into the markup
$r = new Renderer(['faq_markup' => true], fn ($c, $a) => '<span class="pf-note">Pufferfish: note ' . $c . '</span>');
$p = (new TagParser())->parse('{accordion f:schema=faq}{panel A}{tip W}text{/accordion}');
$h = $r->render($p['parts']);
t_true(strpos($h, 'note TIP_NO_TEXT') !== false && strpos((string) json_encode(ld($h)), 'note') === false, 'editor notes stay out of the markup');

// empty panels
t_true(strpos(fq('{accordion f:schema=faq}{panel A}{/accordion}'), '[FAQ_EMPTY]') !== false, 'nothing to mark up gives a note');
$j = ld(fq('{accordion f:schema=faq}{panel A}{panel B}text{/accordion}'));
t_eq(count($j['mainEntity']), 1, 'a panel with no text is left out of the markup');

// nested content is flattened
$j = ld(fq('{accordion f:schema=faq}{panel A}Intro {accordion g}{panel Inner}Deep{/accordion}{/accordion}'));
t_true(strpos($j['mainEntity'][0]['acceptedAnswer']['text'], 'Deep') !== false && strpos($j['mainEntity'][0]['acceptedAnswer']['text'], 'data-pf') === false, 'a nested block is flattened to headings and text');

// the indexer and feeds never get it
$r = new Renderer(['faq_markup' => true]);
$p = (new TagParser())->parse($in);
t_true(strpos($r->render($p['parts'], 'plain'), 'ld+json') === false, 'plain output has no markup');

t_done();
