<?php
// Reads a JSON list of tag texts on stdin, parses each with the real parser, prints a JSON summary.
require __DIR__ . '/bootstrap.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;

$in  = json_decode(stream_get_contents(STDIN), true);
$out = [];

foreach ($in as $html) {
    $r    = (new TagParser())->parse($html);
    $rend = new Renderer([], fn (string $c, array $a): string => '[' . $c . ($a ? ':' . implode(',', $a) : '') . ']');
    $page = $rend->render($r['found'] ? $r['parts'] : [$html], 'html');
    $codes = array_map(fn ($n) => $n['code'], $r['notes']);
    $titles = [];
    preg_match_all('/class="pf-(?:title)">(.*?)<\/span>/s', $page, $m);
    $out[] = ['notes' => $codes, 'found' => $r['found'], 'titles' => $m[1], 'html' => $page, 'rendered' => strpos($page, 'data-pf=') !== false, 'bracket' => strpos($page, '[') !== false && preg_match('/\[[A-Z_]+/', $page) === 1];
}

echo json_encode($out);
