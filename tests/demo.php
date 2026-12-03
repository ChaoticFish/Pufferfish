<?php
// Builds demo pages from the real parser and renderer for the browser tests. Run: php tests/demo.php <outdir>
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;

$out = $argv[1] ?? '/tmp/pf-demo';
@mkdir($out, 0777, true);

$article = <<<'TXT'
<h2>Help centre</h2>
<p>Intro paragraph before the accordions.</p>
<p>{accordion faq|boxed}</p>
<p>{panel Shipping|id=ship}</p>
<p>Orders leave in <strong>two days</strong>. <a href="#returns">See returns</a>.</p>
<p>{panel Returns}</p>
<p>Within 30 days. Walrus marker text.</p>
{accordion inner:accent=orange,class=nested-demo|simple}
{panel Return label}Print it.
{panel Refund time|open}Five days.
{/accordion inner}
<p>{panel Warranty|open}</p>
<p>Two years.</p>
<p>{/accordion faq}</p>
<h2>Simple look</h2>
<p>{accordion s1:multi,open=all|simple}{panel Alpha}One{panel Beta}Two{/accordion}</p>
<h2>Line look</h2>
<p>{accordion l1:accent=purple|line}{panel Gamma}Three{panel Delta|open}Four{/accordion}</p>
<h2>Roomy, no icon</h2>
<p>{accordion r1:density=roomy,icon=none,round=pill}{panel Epsilon}Five{/accordion}</p>
<p>After everything.</p>
TXT;

$tabsArticle = <<<'TXT'
<h2>Tabs</h2>
<p>{tabs specs:label="Specs"}</p>
<p>{tab Overview}</p>
<p>The overview pane. <a href="#specs-details">Jump to details</a>.</p>
<p>{tab Details|id=det}</p>
<p>Details pane with a <button type="button" id="inner-focusable">button</button>.</p>
<p>{tab Notes|open}</p>
<p>Notes pane, the one that starts active.</p>
<p>{/tabs}</p>
<h2>Vertical</h2>
<p>{tabs vt:pos=start,manual|simple}{tab Ant}One{tab Bee}Two{tab Cat}Three{/tabs}</p>
<h2>Menu on phones</h2>
<p>{tabs mn:phone=menu,bp=700|pills}{tab Red}r{tab Green}g{tab Blue}b{/tabs}</p>
<h2>Scroll on phones</h2>
<p>{tabs sc:phone=scroll,bp=700|line}{tab One one one}1{tab Two two two}2{tab Three three three}3{tab Four four four}4{/tabs}</p>
<h2>Stack on phones</h2>
<p>{tabs sk:phone=stack,bp=700|cards}{tab First}f{tab Second}s{/tabs}</p>
<h2>Accordion in a tab, tabs in an accordion</h2>
<p>{tabs outer|chaos}{tab One}{accordion inA}{panel Deep|id=deep}Deep text{/accordion}{tab Two}two{/tabs}</p>
<p>{accordion acc2}{panel Holder|id=holder}{tabs inT}{tab P}p{tab Q|id=q}q{/tabs}{/accordion}</p>
<h2>Looks</h2>
<p>{tabs lk1|dark}{tab D1}d{tab D2}e{/tabs}</p>
<p>{accordion lk2|dark}{panel Dark one}d{panel Dark two|open}e{/accordion}</p>
<p>{accordion lk3|cards}{panel C1}c{panel C2|open}c{/accordion}</p>
<p>{accordion lk4|pills}{panel P1}c{panel P2|open}c{/accordion}</p>
<p>{accordion lk5|chaos}{panel X1}c{panel X2|open}c{panel X3}c{panel X4}c{/accordion}</p>
<p>{accordion lk6|bare}{panel B1}c{panel B2|open}c{/accordion}</p>
<p>{tabs lk7|bare}{tab B1}c{tab B2}c{/tabs}</p>
TXT;

$r = (new TagParser())->parse($article . $tabsArticle);
$rend = new Renderer([]);
$body = $rend->render($r['parts']);


$behavior = <<<'TXT'
<h2>Behavior</h2>
<p>{accordion bm:multi,controls,copylink,numbered,hash,remember|boxed}</p>
<p>{panel Alpha|id=ba,badge=New}</p><p>Alpha text.</p>
<p>{panel Bravo|id=bb}</p><p>Bravo text.</p>
<p>{panel Charlie|id=bc}</p><p>Charlie text.</p>
<p>{/accordion bm}</p>
<p>{accordion bs:controls,copylink|simple}{panel One|id=bs1}1{panel Two|id=bs2}2{/accordion}</p>
<p>{accordion bf:anim=fade}{panel Fade one|id=bf1}f1{panel Fade two|id=bf2}f2{/accordion}</p>
<p>{accordion bn:anim=snap}{panel Snap one|id=bn1}s1{/accordion}</p>
<p>{accordion bch:multi,controls|chaos}{panel Ch one}1{panel Ch two}2{/accordion}</p>
<p>{accordion bl:anim=slide}{panel Slide one|id=bl1}s1{/accordion}</p>
<p>{tabs bt:anim=fade,remember,hash,numbered|line}{tab First|id=bt1}one{tab Second|id=bt2,badge=2}two{tab Third|id=bt3}three{/tabs}</p>
<p>{tabs bo:phone=accordion,bp=600}{tab Out one|id=bo1}Plain{tab Out two|id=bo2}{accordion bi}{panel Deep|id=bdeep}Deep text{/accordion}{/tabs}</p>
TXT;

$rb = (new TagParser())->parse($behavior);
$bbody = $rend->render($rb['parts']);

$search = <<<'TXT'
<h2>Search</h2>
<p>{accordion sa|boxed}{panel Alpha|id=sa1}Plain words here.{panel Bravo|id=sa2}The zephyrquartz appears here.{panel Charlie|id=sa3}Un caf&eacute; cr&egrave;me, please.{/accordion}</p>
<p>{accordion sm:multi}{panel M1|id=sm1}Mango first.{panel M2|id=sm2}Mango smoothie.{panel M3|id=sm3}Something else.{/accordion}</p>
<p>{tabs st}{tab T1|id=st1}First tab.{tab T2|id=st2}The uniquetabword is here.{tab T3|id=st3}Third.{/tabs}</p>
<p>{tabs so:phone=accordion,bp=600}{tab Out1|id=so1}Nothing.{tab Out2|id=so2}{accordion si}{panel In1|id=si1}foo{panel In2|id=si2}The deepneedle is here.{/accordion}{/tabs}</p>
<p>{accordion sx:search=off}{panel X1|id=sx1}The offword is secret.{/accordion}</p>
TXT;
$rs = (new TagParser())->parse($search);

$noscript = '<noscript><style>.pf-body[hidden],.pf-pane[hidden]{content-visibility:visible!important;display:block!important}.pf-pane-title{display:block!important}.pf-nav{display:none!important}</style></noscript>';

function page(string $body, string $head, string $title, string $theme = '', string $foot = ''): string {
    return '<!doctype html><html lang="en"' . ($theme ? ' data-bs-theme="' . $theme . '"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title>' . $head . '</head><body style="margin:0;padding:1.5rem;max-width:760px;font-family:system-ui,sans-serif"><main>' . $body . '</main>' . $foot . '</body></html>';
}

$own = '<link rel="stylesheet" href="pufferfish.css">' . $noscript;
$js  = '<script src="pufferfish.js" defer></script>';
file_put_contents("$out/plain.html", page($body, $own . $js, 'No Bootstrap'));
file_put_contents("$out/bootstrap.html", page($body, '<link rel="stylesheet" href="bootstrap.min.css">' . $own . $js . '<script src="bootstrap.bundle.min.js"></script>', 'With Bootstrap and its bundle'));
file_put_contents("$out/dark.html", page($body, '<link rel="stylesheet" href="bootstrap.min.css">' . $own . $js, 'Dark', 'dark'));
file_put_contents("$out/nojs.html", page($body, $own, 'No script'));
file_put_contents("$out/behavior.html", page($bbody, $own . $js, 'Behavior'));
file_put_contents("$out/behavior-nojs.html", page($bbody, $own, 'Behavior, no script'));
file_put_contents("$out/behavior-bs.html", page($bbody, '<link rel="stylesheet" href="bootstrap.min.css">' . $own . $js, 'Behavior with Bootstrap', 'dark'));
foreach ([['search', []], ['search-all', ['highlight_mode' => 'all']], ['search-expand', ['expand' => true]]] as [$n, $d]) {
    $sb = (new Renderer($d))->render($rs['parts']);
    file_put_contents("$out/$n.html", page($sb, $own . $js, 'Search'));
}
// Wayfin beside Pufferfish
$wtxt = <<<'TXT'
<h2>Intro heading</h2><p>Some intro text.</p>
<p>{accordion wa}{panel Alpha|id=wa1}Alpha text.{panel Beta|id=wa2}Beta text.{panel Gamma|id=wa3}Gamma text.{/accordion}</p>
<p style="height:900px">Spacer.</p>
<h2>Middle heading</h2>
<p>{accordion wg:wayfin=group,label="Group label"}{panel One|id=wg1}One.{panel Two|id=wg2}Two.{panel Three|id=wg3}Three.{/accordion}</p>
<p style="height:900px">Spacer.</p>
<p>{accordion wo:wayfin=off}{panel Hidden A|id=wo1}A.{panel Hidden B|id=wo2}B.{/accordion}</p>
<p>{tabs wt:label="The tab set"}{tab T1|id=wt1}First.{tab T2|id=wt2}Second.{/tabs}</p>
<p style="height:900px">Spacer.</p>
<p>{tabs wx:wayfin=tabs}{tab X1|id=wx1}First.{tab X2|id=wx2}Second.{tab X3|id=wx3}Third.{/tabs}</p>
<h2>Last heading</h2><p style="height:900px">End.</p>
TXT;
$wr = (new TagParser())->parse($wtxt);
$wb = (new Renderer([]))->render($wr['parts']);
$wf = '<link rel="stylesheet" href="wayfin.css"><script src="wayfin.js" defer></script>';
$wd = '<div class="wayfin" data-wayfin=\'{"ping":false,"pingSound":false,"remember":false,"resume":false,"smooth":false,"fish":false,"keys":true,"minItems":2,"mobile":"topbar"}\'></div>';
file_put_contents("$out/wayfin.html", page($wd . $wb, $own . $js . $wf, 'Wayfin'));
echo "wrote $out\n";
