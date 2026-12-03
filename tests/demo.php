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

$r = (new TagParser())->parse($article);
$rend = new Renderer([]);
$body = $rend->render($r['parts']);

$noscript = '<noscript><style>.pf-body[hidden]{content-visibility:visible!important;display:block!important}</style></noscript>';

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
