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

$noscript = '<noscript><style>.pf-body[hidden],.pf-pane[hidden]{content-visibility:visible!important;display:block!important}.pf-pane-title{display:block!important}.pf-nav{display:none!important}.pf-tip[hidden]{display:inline!important}.pf-tip::before{content:\' (\'}.pf-tip::after{content:\')\'}</style></noscript>';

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

// 0.10: speeds, pausing media, and a strict Content-Security-Policy
$stxt = <<<'TXT'
<p>{accordion sp:slidespeed=900|boxed}{panel Slow slide|id=ss}<span style="display:block;height:200px">Tall panel.</span>{panel Other|id=so}Other{/accordion}</p>
<p>{accordion sf:anim=fade,fadespeed=700|boxed}{panel Slow fade|id=sfa}Fade.{/accordion}</p>
<p>{tabs st:anim=fade,fadespeed=600|pills}{tab One|id=st1}one{tab Two|id=st2}two{/tabs}</p>
<p>{accordion sd|boxed}{panel Default|id=sdd}<span style="display:block;height:200px">Tall panel.</span>{/accordion}</p>
<p>{accordion sz:slidespeed=0|boxed}{panel Instant|id=szz}<span style="display:block;height:200px">Tall panel.</span>{/accordion}</p>
TXT;
$sr = (new TagParser())->parse($stxt);
$sb = (new Renderer([]))->render($sr['parts']);
file_put_contents("$out/speed.html", page($sb, $own . $js, 'Speeds'));
file_put_contents("$out/speed-site.html", page($sb, $own . '<style>:where(.pf){--pf-slide:640ms;--pf-fade:480ms}</style>' . $js, 'Site speeds'));

$mtxt = <<<'TXT'
<p>{accordion med:multi|boxed}{panel Video|id=mv}<video id="vid" controls></video>{panel Frames|id=mf}<iframe id="yt" src="https://www.youtube.com/embed/abc?enablejsapi=1" title="y"></iframe><iframe id="yt2" src="https://www.youtube.com/embed/abc" title="y2"></iframe><iframe id="vm" src="https://player.vimeo.com/video/1" title="v"></iframe><iframe id="other" src="about:blank" title="o"></iframe>{/accordion}</p>
<p>{accordion nop:nopause|boxed}{panel Quiet|id=mq}<audio id="aud" controls></audio>{/accordion}</p>
<p>{tabs mt|pills}{tab A|id=ma}<video id="tv" controls></video>{tab B|id=mb}b{/tabs}</p>
TXT;
$mr = (new TagParser())->parse($mtxt);
$mb = (new Renderer([]))->render($mr['parts']);
file_put_contents("$out/media.html", page($mb, $own . $js, 'Media'));

$ctxt = '{accordion c1:accent=orange,slidespeed=333,icon=img:images/a.svg|boxed}{panel One|id=c1a,accent=purple}One{/accordion} {tip word|Tip text|accent=teal}';
$csp  = "default-src 'none'; img-src 'self'; script-src 'self'; style-src 'self' 'nonce-pfn'";
$cr   = (new TagParser())->parse($ctxt);
$ca   = new Renderer([]);
$cab  = $ca->render($cr['found'] ? $cr['parts'] : [$ctxt]);
$nobody = fn (string $h): string => preg_replace('/<body style="[^"]*">/', '<body>', $h);
file_put_contents("$out/csp-attr.html", $nobody(page($cab, '<meta http-equiv="Content-Security-Policy" content="' . $csp . '">' . $own . $js, 'CSP, attributes')));
$cs   = new Renderer(['style_mode' => 'sheet']);
$csb  = $cs->render($cr['found'] ? $cr['parts'] : [$ctxt]);
file_put_contents("$out/csp-sheet.html", $nobody(page($csb, '<meta http-equiv="Content-Security-Policy" content="' . $csp . '">' . $own . '<style nonce="pfn">' . $cs->styleSheet() . '</style>' . $js, 'CSP, style block')));

echo "wrote $out\n";

// Stage 8: icons, position, rotate, offset
$itxt = <<<'TXT'
<p>{accordion ic1:icon=fish,multi|boxed}{panel Fish|id=f1}One{panel Two|id=f2}Two{/accordion}</p>
<p>{accordion ic2:iconpos=start,copylink|boxed}{panel Start|id=s1}One{/accordion}</p>
<p>{accordion ic3:icon=caret,norotate|boxed}{panel Still|id=n1}One{/accordion}</p>
<p>{accordion ic4:icon=caret|boxed}{panel Turns|id=r1}One{/accordion}</p>
<p>{accordion ic5:icon=img:images/a.svg,iconopen=img:images/b.svg|boxed}{panel Image|id=i1}One{/accordion}</p>
<p>{accordion ic6:icon="fa-solid fa-star"|boxed}{panel FontAwesome|id=a1}One{/accordion}</p>
<p>{accordion ic7:icon="fa-solid fa-plus",iconopen="fa-solid fa-minus"|boxed}{panel Two icons|id=a2}One{/accordion}</p>
<p>{accordion ic8:offset=120|boxed}{panel Offset|id=o1}One{/accordion}</p>
<p>{accordion ic9:icon=fish,iconpos=start|boxed}{panel Back to the line|id=l1}One{/accordion}</p>
<p>{tabs ic10:icon=fish,phone=accordion,bp=2000|pills}{tab Tab A|id=ta}a{tab Tab B|id=tb}b{/tabs}</p>
TXT;
$ir = (new TagParser())->parse($itxt);
$ib = (new Renderer(['media_base' => '/']))->render($ir['parts']);
file_put_contents("$out/icons.html", page($ib, $own . $js, 'Icons'));
@mkdir("$out/images", 0777, true);
file_put_contents("$out/images/a.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2l3 7h7l-5.5 4.5L18.5 21 12 16.5 5.5 21l2-7.5L2 9h7z"/></svg>');
file_put_contents("$out/images/b.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>');

// 0.9.1: other looks nested in a Pills tab set (look and icon rules must not leak down)
$ntxt = <<<'TXT'
<p>{tabs nest:icon=fish,phone=accordion,bp=2000|pills}
{tab Boxed|id=nb}{accordion nbx:icon=chevron|boxed}{panel Boxed A|open}A.{panel Boxed B}B.{/accordion nbx}
{tab Simple|id=ns}{accordion nsx|simple}{panel Simple A|open}A.{panel Simple B}B.{/accordion nsx}
{tab Line|id=nl}{accordion nlx|line}{panel Line A|open}A.{panel Line B}B.{/accordion nlx}
{tab Cards|id=nc}{accordion ncx|cards}{panel Cards A|open}A.{panel Cards B}B.{/accordion ncx}
{tab Chaos|id=nh}{accordion nhx|chaos}{panel Chaos A|open}A.{panel Chaos B}B.{/accordion nhx}
{tab Dark|id=nd}{accordion ndx|dark}{panel Dark A|open}A.{panel Dark B}B.{/accordion ndx}
{tab Bare|id=na}{accordion nax|bare}{panel Bare A|open}A.{panel Bare B}B.{/accordion nax}
{/tabs nest}</p>
TXT;
$nr = (new TagParser())->parse($ntxt);
$nb = (new Renderer([]))->render($nr['parts']);
file_put_contents("$out/nest.html", page($nb, $own . $js, 'Nested looks'));

// 0.9.1: tips
$ttxt = <<<'TXT'
<p style="margin-top:0">Top edge: a {tip RTO|Recovery time objective, how long a restore may take} here, and a {tip RPO|Recovery point objective|pos=top} up here.</p>
<p>Plain tooltip: the {tip glossary|A list of terms} word. Bottom: {tip below|Opens below|pos=bottom}. Start: {tip left|Opens to the left|pos=start}. End: {tip right|Opens to the right|pos=end}.</p>
<p>Toggletip: read the {tip policy|See <a href="/policy">the policy</a> for details} first. Click only: {tip clicky|Plain text, click to open|click}.</p>
<p>Looks: {tip a1|Boxed|look=boxed} {tip a2|Simple|look=simple} {tip a3|Line|look=line} {tip a4|Cards|look=cards} {tip a5|Pills|look=pills} {tip a6|Chaos|look=chaos} {tip a7|Dark|look=dark} {tip a8|Bare|look=bare}</p>
<p>{accordion tacc|dark}{panel Dark panel|open}Inside a dark accordion: {tip inner|Inherits the dark colors}.{panel Second}Other {tip two|Second}{/accordion}</p>
<p>Escaped: \{tip a|b} and code: <code>{tip a|b}</code>.</p>
<p style="text-align:right">Far right: {tip edge|A tip that wants to spill over the right edge of the window with quite a lot of words in it so it needs to wrap}</p>
<p style="height:1400px">Spacer.</p>
<p>Bottom of the page: {tip low|Flips above when there is no room below|pos=bottom}.</p>
TXT;
$tr = (new TagParser())->parse($ttxt);
$tb = (new Renderer([]))->render($tr['found'] ? $tr['parts'] : [$ttxt]);
file_put_contents("$out/tips.html", page($tb, $own . $js, 'Tips'));
file_put_contents("$out/tips-nojs.html", page($tb, $own, 'Tips, no script'));

// 0.12: fun effects
$xtxt = <<<'TXT'
<p>{accordion fxa:multi,controls,icon=fish|boxed}{panel One|id=fa1}One{panel Two|id=fa2}Two{panel Three|id=fa3}Three{/accordion}</p>
<p>{accordion fxs:anim=sparkles,icon=fish|boxed}{panel Spark|id=fs1}Stars{panel Spark two|id=fs2}More stars{/accordion}</p>
<p>{accordion fxc|chaos}{panel C1|id=fc1}c{panel C2|id=fc2}c{panel C3|id=fc3}c{/accordion}</p>
<p>{accordion fxk:accent=teal|chaos}{panel K1|id=fk1}k{/accordion}</p>
<p>{accordion fxo:fx=off,anim=sparkles,icon=fish,multi,controls|boxed}{panel Off|id=fo1}o{/accordion}</p>
<p>{tabs fxt:anim=sparkles|pills}{tab T1|id=ft1}one{tab T2|id=ft2}two{/tabs}</p>
<p>{accordion fxm:icon=chevron|boxed}{panel Plain chevron|id=fm1}m{/accordion}</p>
<p>A bubble: {tip pop|Pop!|look=bubble}.</p>
<p><input id="fxin" type="text" aria-label="Type here"></p>
TXT;
$xr  = (new TagParser())->parse($xtxt);
$fxjs = '<script src="pufferfish.js" defer></script><script src="fx.js" defer></script>';
$xb  = (new Renderer([]))->render($xr['parts']);
file_put_contents("$out/fx.html", page($xb, $own . $fxjs, 'Fun effects'));
file_put_contents("$out/fx-quiet.html", page($xb, $own . $fxjs, 'Fun effects, opened by a link'));
file_put_contents("$out/fx-core.html", page($xb, $own . $js, 'Sparkles without the effects script'));
file_put_contents("$out/fx-boring.html", page('<div class="pf-boring">' . $xb . '</div>', $own . $fxjs, 'Boring mode'));
$xe  = (new Renderer(['fx_off' => ['puff', 'cameo', 'chaos', 'console']]))->render($xr['parts']);
file_put_contents("$out/fx-eggs.html", page($xe, $own . $fxjs, 'Some effects off'));
$xcsp = "default-src 'none'; img-src 'self' data:; script-src 'self'; style-src 'self' 'nonce-pfn'";
$xs   = new Renderer(['style_mode' => 'sheet']);
$xsb  = $xs->render($xr['parts']);
file_put_contents("$out/fx-csp.html", $nobody(page($xsb, '<meta http-equiv="Content-Security-Policy" content="' . $xcsp . '">' . $own . '<style nonce="pfn">' . $xs->styleSheet() . '</style>' . $fxjs, 'Fun effects under a strict CSP')));

// 0.13: Clean Chaos and Appropriate Chaos
$ltxt = <<<'TXT'
<p>{accordion apc:controls|appropriatechaos}{panel Ctl one|id=ac1}One{panel Ctl two|id=ac2}Two{/accordion}</p>
<p>{accordion apa|appropriatechaos}{panel One|id=ap1,open}One text with <a href="#x">a link</a>.{panel Two|id=ap2}Two.{panel Three|id=ap3}Three.{panel Four|id=ap4}Four.{panel Five|id=ap5}Five.{/accordion}</p>
<p>{tabs apt:phone=accordion,bp=500|appropriatechaos}{tab Alpha|id=at1}Alpha pane.{tab Beta|id=at2}Beta pane.{tab Gamma|id=at3}Gamma pane.{tab Delta|id=at4}Delta pane.{tab Epsilon|id=at5}Epsilon pane.{/tabs}</p>
<p>{accordion apb:accent=teal|appropriatechaos}{panel Own accent|id=ab1,open}Teal block.{panel Another|id=ab2}x{/accordion}</p>
<p>{accordion apn|appropriatechaos}{panel Outer|id=an1,open}{accordion apni}{panel Inner A|id=ni1}a{panel Inner B|id=ni2}b{/accordion}{panel Outer two|id=an2}two{/accordion}</p>
<p>A tip: {tip cream|Appropriate tip|look=appropriatechaos}, and an old one: {tip oldname|Old tip|look=chaos}.</p>
<p>{accordion cca|chaos}{panel C1|id=cc1}c{panel C2|id=cc2}c{panel C3|id=cc3}c{panel C4|id=cc4}c{/accordion}</p>
<p>{accordion ccb|chaotic}{panel D1|id=cd1}d{/accordion}</p>
TXT;
$lr = (new TagParser())->parse($ltxt);
$lb = (new Renderer([]))->render($lr['parts']);
file_put_contents("$out/looks.html", page($lb, '<link rel="stylesheet" href="bootstrap.min.css">' . $own . $js, 'The chaos looks', 'dark'));
file_put_contents("$out/looks-light.html", page($lb, $own . $js, 'The chaos looks, light page'));
