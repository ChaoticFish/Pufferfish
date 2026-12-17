<?php
// Tag checker: Checker (notes for a text) and Scanner (batches). Run: php tests/check_test.php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../plg_content_pufferfish/src/Check/NoteSource.php';
require __DIR__ . '/../plg_content_pufferfish/src/Check/Checker.php';
require __DIR__ . '/../plg_content_pufferfish/src/Check/Migrator.php';
require __DIR__ . '/../plg_content_pufferfish/src/Check/RowSource.php';
require __DIR__ . '/../plg_content_pufferfish/src/Check/Scanner.php';

use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Checker;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Migrator;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\RowSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Scanner;

$c = new Checker();
$codes = static fn (string $t): array => array_column($c->notes($t), 'code');

t_eq($codes('Just text, no tags.'), [], 'plain text has no notes');
t_eq($codes('{accordion a}{panel One}x{/accordion}'), [], 'a good block has no notes');
t_eq($codes('{accordion a}{panel One}x'), ['UNCLOSED'], 'an unclosed block');
t_eq($codes('{panel Orphan}x'), ['ORPHAN_ITEM'], 'a panel outside a block');
t_eq($codes('{/accordion}'), ['STRAY_CLOSE'], 'a closing tag with nothing open');
t_eq($codes('{accordion a:slidespeed=9999}{panel A}x{/accordion}'), ['BAD_VALUE'], 'a bad value');
t_eq($codes('{accordion a:psoition=top|bogus}{panel A}x{/accordion}'), ['UNKNOWN_OPTION', 'BAD_STYLE'], 'unknown option and bad look, in order');
t_eq($codes('{tip RTO}'), ['TIP_NO_TEXT'], 'a tip with no text');
t_eq($codes('{tip RTO|the text}'), [], 'a good tip');
t_eq($codes('{accordion a}{panel A|from=glossary/x}t{/accordion}'), [], 'from= is not judged without the database');
t_eq($codes("{accordion a}{panel A}x{/accordion}\n{accordion a}{panel A}y{/accordion}"), ['DUP_NAME'], 'the same name twice');
t_eq(count($c->notes('{panel A}x {panel B}y')), 2, 'each different note once');
t_eq(count($c->notes('{panel A}x {panel A}x')), 1, 'the same note twice is listed once');
t_true(Checker::mightHaveTags('{accordion x}') && Checker::mightHaveTags('a {tip w|t}') && !Checker::mightHaveTags('a {curly} thing'), 'quick test for tags');

final class FakeRows implements RowSource
{
    public function __construct(private array $data) {}
    public function phases(): array { return array_keys($this->data); }
    public function count(string $phase): int { return count($this->data[$phase]); }
    public function rows(string $phase, int $after, int $limit): array
    {
        $r = array_values(array_filter($this->data[$phase], fn ($x) => $x['id'] > $after));
        usort($r, fn ($a, $b) => $a['id'] <=> $b['id']);
        return array_slice($r, 0, $limit);
    }
    public function editUrl(string $phase, int $id): string { return "edit/$phase/$id"; }
}

$rows = [
    'article' => [
        ['id' => 1, 'title' => 'Good', 'text' => '{accordion a}{panel A}x{/accordion}'],
        ['id' => 2, 'title' => 'Bad', 'text' => '{accordion a}{panel A}x'],
        ['id' => 3, 'title' => 'Plain', 'text' => 'nothing'],
        ['id' => 4, 'title' => 'Orphan', 'text' => '{panel Z}z'],
    ],
    'module' => [
        ['id' => 9, 'title' => 'Mod', 'text' => '{tip W}'],
    ],
];
$msg = fn (string $code, array $args): string => "[$code]";

// all in one batch
$s = new Scanner(new FakeRows($rows), $c, $msg, 100);
$a = $s->step();
t_true(!$a['done'] && $a['phase'] === 'module' && $a['after'] === 0, 'finishing articles moves on to modules');
t_eq($a['total'], 5, 'the total is told on the first step');
t_eq(array_column($a['items'], 'id'), [2, 4], 'only items with notes are listed');
t_eq($a['items'][0]['notes'], [['code' => 'UNCLOSED', 'text' => '[UNCLOSED]']], 'notes carry a sentence');
t_eq($a['items'][0]['edit'], 'edit/article/2', 'items carry the edit address');
$b = $s->step($a['phase'], $a['after']);
t_true($b['done'], 'the last phase ends the scan');
t_eq(array_column($b['items'], 'id'), [9], 'module items are listed');
t_eq($b['total'], 0, 'the total is only told once');

// small batches: walk it all and get the same answer
$s = new Scanner(new FakeRows($rows), $c, $msg, 2);
$phase = '';
$after = 0;
$ids = [];
$scanned = 0;
$steps = 0;
do {
    $r = $s->step($phase, $after);
    foreach ($r['items'] as $it) { $ids[] = $it['phase'] . $it['id']; }
    $scanned += $r['scanned'];
    $phase = $r['phase'];
    $after = $r['after'];
    $steps++;
} while (!$r['done'] && $steps < 20);
t_eq($ids, ['article2', 'article4', 'module9'], 'small batches find the same items');
t_eq($scanned, 5, 'every row is scanned once');
t_true($steps < 20, 'the walk ends');

// bad input
$s = new Scanner(new FakeRows($rows), $c, $msg, 100);
$r = $s->step('bogus', -5);
t_eq($r['phase'], 'module', 'an unknown phase starts at the first one');
$s = new Scanner(new FakeRows(['article' => [], 'module' => []]), $c, $msg, 100);
$r = $s->step();
t_true(!$r['done'] && $s->step($r['phase'], $r['after'])['done'], 'an empty site finishes cleanly');


// --- Migrator: report-only look for other tools' markup
$m = new Migrator();
$mc = static fn (string $t): array => array_column($m->notes($t), 'code');
t_eq($mc('Plain text and {accordion a}{panel A}x{/accordion} {tip w|t}'), [], 'migrate: Pufferfish\'s own tags are not flagged');
t_eq($mc('{accordionfaq id=1}'), ['ACCORDIONFAQ'], 'migrate: accordionfaq');
t_eq($mc('{slider Title}x{/slider}'), ['SLIDER'], 'migrate: slider');
t_eq($mc('{sliders}x'), ['SLIDER'], 'migrate: sliders');
t_eq($mc('{tab=One}x{/tabs}'), ['TABEQ'], 'migrate: tab=');
t_eq($mc('{tooltip}x{/tooltip}'), ['TOOLTIP'], 'migrate: tooltip');
t_eq($mc('<a data-bs-toggle="tab" href="#x">'), ['BS_TOGGLE'], 'migrate: data-bs-toggle tab');
t_eq($mc('<a data-toggle=\'collapse\'>'), ['BS_TOGGLE'], 'migrate: data-toggle collapse');
t_eq($mc('<span data-bs-toggle="dropdown">'), [], 'migrate: dropdown toggles are not flagged');
t_eq($mc('<ul class="nav nav-tabs">'), ['BS_CLASSES'], 'migrate: nav-tabs class');
t_eq($mc('<div class="x accordion-item">'), ['BS_CLASSES'], 'migrate: accordion-item class');
t_eq($mc('<p class="accordion-ish">'), [], 'migrate: a class that only starts with a word is not flagged');
t_eq($mc('<joomla-tab><details>'), ['JOOMLATAB', 'DETAILS'], 'migrate: joomla-tab and details');
t_eq($m->notes('{slider a}{slider b}')[0]['args'], ['2'], 'migrate: counts each kind');
t_true(in_array('{accordionfaq', Migrator::likes(), true) && count(Migrator::likes()) === count(array_unique(Migrator::likes())), 'migrate: LIKE words are listed once each');

t_done();
