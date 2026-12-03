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
echo "wrote $out\n";
