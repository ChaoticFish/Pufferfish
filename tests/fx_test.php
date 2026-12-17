<?php
// 0.12: fun effects switches, anim=sparkles, the bubble tip look. Run: php tests/fx_test.php
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;

function fxr(string $in, array $d = [], ?Renderer &$r = null): string
{
    $r = new Renderer($d, fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
    $p = (new TagParser())->parse($in);

    return $r->render($p['found'] ? $p['parts'] : [$in], 'html');
}

$acc = '{accordion a}{panel A}x{/accordion}';

$h = fxr($acc);
t_true(strpos($h, 'data-pf-fx') === false, 'nothing is added when every egg is on');

$h = fxr($acc, ['fx_off' => ['puff', 'cameo']]);
t_true(strpos($h, ' data-pf-fx-off="puff cameo"') !== false, 'eggs switched off in the settings are listed on the block');

$h = fxr($acc, ['fx' => false, 'fx_off' => ['puff']]);
t_true(strpos($h, 'data-pf-fx') === false, 'master off: no attributes (the script is not loaded at all)');

$h = fxr('{accordion a:fx=off}{panel A}x{/accordion}', ['fx_off' => ['puff']]);
t_true(strpos($h, ' data-pf-fx="off"') !== false && strpos($h, 'data-pf-fx-off') === false, 'fx=off switches the whole block off');

$h = fxr('{tabs t:fx=off}{tab A}x{/tabs}');
t_true(strpos($h, ' data-pf-fx="off"') !== false, 'tabs take fx=off too');

$h = fxr('{accordion a:fx=on}{panel A}x{/accordion}');
t_true(strpos($h, 'data-pf-fx') === false && strpos($h, '[BAD_VALUE') === false, 'fx=on is accepted and changes nothing');

$h = fxr('{accordion a:fx=maybe}{panel A}x{/accordion}');
t_true(strpos($h, '[BAD_VALUE:fx,maybe]') !== false, 'another value is a bad value');

// anim=sparkles
t_true(strpos(fxr('{accordion a:anim=sparkles}{panel A}x{/accordion}'), 'data-pf-anim="sparkles"') !== false, 'an accordion takes anim=sparkles');
t_true(strpos(fxr('{tabs t:anim=sparkles}{tab A}x{/tabs}'), 'data-pf-anim="sparkles"') !== false, 'tabs take anim=sparkles');
t_true(strpos(fxr($acc, ['anim' => 'sparkles']), 'data-pf-anim="sparkles"') !== false, 'a site default of sparkles is used');
t_true(strpos(fxr('{accordion a:anim=sparkly}{panel A}x{/accordion}'), '[BAD_VALUE:anim,sparkly]') !== false, 'a wrong effect name is still a bad value');

// the plugin only loads the script for blocks
fxr('{tip w|text}', [], $r);
t_true($r->usedWidgets && !$r->usedBlocks, 'a tip alone is not a block');
fxr($acc, [], $r);
t_true($r->usedBlocks, 'an accordion is');
fxr('{tabs t}{tab A}x{/tabs}', [], $r);
t_true($r->usedBlocks, 'tabs are');

// bubble
$h = fxr('{tip w|text|look=bubble}');
t_true(strpos($h, 'pf-tl-bubble') !== false && strpos($h, '[BAD_STYLE') === false, 'the bubble look is a tip look');
t_true(strpos(fxr('{accordion a|bubble}{panel A}x{/accordion}'), '[BAD_STYLE:bubble]') !== false, 'bubble is not an accordion look');
t_true(strpos(fxr($acc, ['tip_look' => 'bubble']) . fxr('{tip w|t}', ['tip_look' => 'bubble']), 'pf-tl-bubble') !== false, 'a site default tip look of bubble works');

t_done();
