<?php
// Plain-PHP test harness: no Joomla needed.
define('_JEXEC', 1);
spl_autoload_register(function ($c) {
    $p = 'ChaoticFishDesign\\Plugin\\Content\\Pufferfish\\';
    if (strpos($c, $p) === 0) {
        $f = __DIR__ . '/../plg_content_pufferfish/src/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php';
        if (is_file($f)) { require $f; }
    }
});
$GLOBALS['t_pass'] = 0; $GLOBALS['t_fail'] = 0;
function t_eq($got, $want, string $name): void {
    if ($got === $want) { $GLOBALS['t_pass']++; return; }
    $GLOBALS['t_fail']++;
    echo "FAIL: $name\n  want: " . var_export($want, true) . "\n  got:  " . var_export($got, true) . "\n";
}
function t_true($v, string $name): void { t_eq((bool) $v, true, $name); }
function t_done(): void {
    echo "{$GLOBALS['t_pass']} passed, {$GLOBALS['t_fail']} failed\n";
    exit($GLOBALS['t_fail'] ? 1 : 0);
}
