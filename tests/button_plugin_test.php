<?php
// Runs the real editor-button plugin class against small stand-ins for Joomla's classes. Run: php tests/button_plugin_test.php
namespace Joomla\CMS\Language {
    class Text {
        public static array $strings = []; public static array $scripts = [];
        public static function _(string $k): string { return self::$strings[$k] ?? $k; }
        public static function script(string $k) { self::$scripts[] = $k; }
    }
}
namespace Joomla\CMS\Editor\Button {
    class Button { public function __construct(public string $name, public array $options = []) {} }
    class ButtonsRegistry { public array $added = []; public function add($b) { $this->added[] = $b; } }
}
namespace Joomla\CMS\Event\Editor {
    class EditorButtonsSetupEvent {
        public function __construct(public array $disabled, public \Joomla\CMS\Editor\Button\ButtonsRegistry $reg) {}
        public function getDisabledButtons(): array { return $this->disabled; }
        public function getButtonsRegistry() { return $this->reg; }
    }
}
namespace Joomla\Event {
    interface SubscriberInterface { public static function getSubscribedEvents(): array; }
    class Event { public array $args = []; public function getArgument($k, $d = null) { return $this->args[$k] ?? $d; } public function setArgument($k, $v) { $this->args[$k] = $v; } }
}
namespace Joomla\Database {
    interface DatabaseAwareInterface {}
    trait DatabaseAwareTrait { private $db = null; public function setDatabase($d) { $this->db = $d; } public function getDatabase() { return $this->db; } }
    class ParameterType { public const INTEGER = 'int'; }
}
namespace Joomla\CMS\Event\Result { interface ResultAwareInterface { public function addResult($d); } }
namespace Joomla\CMS\Session { class Session { public static bool $ok = true; public static function checkToken(string $m = 'post'): bool { return self::$ok; } public static function getFormToken(): string { return 'tok'; } } }
namespace Joomla\CMS\Uri { class Uri { public static function base(bool $p = false): string { return $p ? '/admin' : 'https://example.test/admin/'; } } }
namespace Joomla\Registry {
    class Registry { private array $d; public function __construct($json = '') { $this->d = is_string($json) ? (json_decode($json, true) ?: []) : (array) $json; } public function get(string $k, $def = null) { return $this->d[$k] ?? $def; } }
}
namespace Joomla\CMS\Plugin {
    class CMSPlugin {
        protected $app; protected $autoloadLanguage = false;
        public function __construct(array $config = []) {}
        public function setApplication($a) { $this->app = $a; }
        public function getApplication() { return $this->app; }
    }
    class PluginHelper {
        public static array $enabled = ['content/pufferfish' => true];
        public static $contentParams = '{"look":"line","tabs_look":"pills","phone":"menu","bp":600,"heading":4}';
        public static function isEnabled(string $g, string $e): bool { return self::$enabled["$g/$e"] ?? false; }
        public static function getPlugin(string $g, string $e) { return $g === 'content' && $e === 'pufferfish' ? (object) ['params' => self::$contentParams] : false; }
    }
}
namespace {
    define('_JEXEC', 1);
    $GLOBALS['t_pass'] = 0; $GLOBALS['t_fail'] = 0;
    function t_eq($got, $want, string $name): void { if ($got === $want) { $GLOBALS['t_pass']++; return; } $GLOBALS['t_fail']++; echo "FAIL: $name\n  want: " . var_export($want, true) . "\n  got:  " . var_export($got, true) . "\n"; }
    function t_true($v, string $name): void { t_eq((bool) $v, true, $name); }

    class FakeWA { public array $scripts = []; public function registerAndUseScript(...$a) { $this->scripts[] = $a; return $this; } }
    class FakeDoc { public FakeWA $wa; public array $options = []; public function __construct() { $this->wa = new FakeWA(); } public function getWebAssetManager() { return $this->wa; } public function addScriptOptions(string $k, array $v) { $this->options[$k] = $v; } }
    class FakeUser { public int $id = 5; public function __construct(public array $allow) {} public function authorise($a, $b) { return in_array("$a:$b", $this->allow, true); } }
    class FakeApp { public function __construct(public FakeDoc $doc, public ?FakeUser $user) {} public function getDocument() { return $this->doc; } public function getIdentity() { return $this->user; } public array $in = []; public function getInput() { return new class($this->in) { public function __construct(private array $v) {} public function getString($k, $d = '') { return (string) ($this->v[$k] ?? $d); } public function getInt($k, $d = 0) { return (int) ($this->v[$k] ?? $d); } }; } }

    require __DIR__ . '/../plg_editors-xtd_pufferfish/src/Extension/Pufferfish.php';
    use ChaoticFishDesign\Plugin\EditorsXtd\Pufferfish\Extension\Pufferfish;
    use Joomla\CMS\Editor\Button\ButtonsRegistry;
    use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
    use Joomla\CMS\Language\Text;

    function run_btn(array $allow, array $disabled = []): array {
        $doc = new FakeDoc(); $user = new FakeUser($allow); $reg = new ButtonsRegistry();
        $p = new Pufferfish(); $p->setApplication(new FakeApp($doc, $user));
        $p->onEditorButtonsSetup(new EditorButtonsSetupEvent($disabled, $reg));
        return [$doc, $reg];
    }

    t_eq(array_keys(Pufferfish::getSubscribedEvents()), ['onEditorButtonsSetup', 'onAjaxPufferfishSearch'], 'subscribes to the button setup event and the finder');

    [$doc, $reg] = run_btn(['core.create:com_content']);
    t_eq(count($reg->added), 1, 'the button is added for people who can create articles');
    $b = $reg->added[0];
    t_true($b->name === 'pufferfish' && $b->options['action'] === 'pufferfish-insert', 'button name and action');
    $s = $doc->wa->scripts[0];
    t_true($s[0] === 'editor-button.pufferfish-insert' && $s[1] === 'media/plg_editors_xtd_pufferfish/js/insert.min.js' && $s[3] === ['type' => 'module'] && $s[4] === ['editors'], 'script is registered as a module on the editors asset');
    t_true(is_file(__DIR__ . '/../plg_editors-xtd_pufferfish/media/js/insert.js'), 'script source exists');
    $o = $doc->options['plg_editors_xtd_pufferfish'];
    t_eq($o['pluginEnabled'], true, 'tells the script the content plugin is on');
    t_eq($o['defaults']['look'], 'line', 'site default look');
    t_eq($o['defaults']['tabsLook'], 'pills', 'site default tabs look');
    t_eq([$o['defaults']['phone'], $o['defaults']['bp'], $o['defaults']['heading']], ['menu', '600', '4'], 'site defaults come through as strings');
    t_eq($o['defaults']['density'], '', 'unset defaults are empty');
    t_eq(Text::$scripts, Pufferfish::JS_STRINGS ? array_map(fn ($k) => 'PLG_EDITORS-XTD_PUFFERFISH_JS_' . $k, Pufferfish::JS_STRINGS) : [], 'every script string is handed to Joomla.Text');

    t_eq(count(run_btn(['core.edit.own:com_content'])[1]->added), 1, 'edit.own is enough');
    t_eq(count(run_btn(['core.edit:com_modules'])[1]->added), 1, 'module editors get it too');
    t_eq(count(run_btn([])[1]->added), 0, 'no permission, no button');
    t_eq(count(run_btn(['core.create:com_content'], ['pufferfish'])[1]->added), 0, 'a disabled button is not added');

    \Joomla\CMS\Plugin\PluginHelper::$enabled = [];
    \Joomla\CMS\Plugin\PluginHelper::$contentParams = '';
    [$doc] = run_btn(['core.create:com_content']);
    t_eq($doc->options['plg_editors_xtd_pufferfish']['pluginEnabled'], false, 'warns when the content plugin is off');
    t_eq($doc->options['plg_editors_xtd_pufferfish']['defaults']['look'], '', 'no content settings, no defaults');

    // --- the article finder's endpoint
    class FakeQ {
        public array $calls = [];
        public function __call($n, $a) { $this->calls[] = [$n, $a]; return $this; }
        public function __toString(): string { return 'SUBQUERY'; }
    }
    class FakeSearchDb {
        public ?FakeQ $last = null; public array $made = []; public array $rows = []; public int $total = 0;
        public function createQuery() { $q = new FakeQ(); $this->made[] = $q; return $q; }
        public function quoteName($n, $as = null) { return is_array($n) ? $n : '`' . $n . ($as ? " AS $as" : '') . '`'; }
        public function setQuery($q) { $this->last = $q; return $this; }
        public function loadAssocList() { return $this->rows; } public function loadResult() { return $this->total; }
    }
    class FakeResultEvent extends \Joomla\Event\Event implements \Joomla\CMS\Event\Result\ResultAwareInterface { public array $results = []; public function addResult($d) { $this->results[] = $d; } }
    function run_search(array $allow, string $q, bool $tokenOk = true, array $rows = [], array $in = []): array {
        \Joomla\CMS\Session\Session::$ok = $tokenOk;
        $db = new FakeSearchDb(); $db->rows = $rows; $db->total = count($rows);
        $app = new FakeApp(new FakeDoc(), new FakeUser($allow)); $app->in = ['q' => $q] + $in;
        $p = new Pufferfish(); $p->setApplication($app); $p->setDatabase($db);
        $e = new FakeResultEvent();
        try { $p->onAjaxPufferfishSearch($e); } catch (\RuntimeException $x) { return ['error' => $x->getCode(), 'db' => $db]; }
        return ['results' => $e->results[0] ?? null, 'db' => $db];
    }
    t_true(isset(Pufferfish::getSubscribedEvents()['onAjaxPufferfishSearch']), 'subscribes to the finder event');
    [$doc2] = run_btn(['core.create:com_content']);
    t_true(str_contains($doc2->options['plg_editors_xtd_pufferfish']['endpoint'], 'plugin=pufferfishSearch&format=json') && $doc2->options['plg_editors_xtd_pufferfish']['token'] === 'tok', 'the script gets the search address and a token');
    $rows = [
        ['id' => '12', 'title' => 'Returns policy', 'alias' => 'returns', 'state' => '1', 'language' => '*', 'category' => 'Shop', 'category_alias' => 'shop', 'alias_count' => '1'],
        ['id' => '13', 'title' => 'Intro', 'alias' => 'intro', 'state' => '0', 'language' => '*', 'category' => null, 'category_alias' => null, 'alias_count' => '2'],
    ];
    $r = run_search(['core.create:com_content'], 'ret', true, $rows);
    t_eq($r['results']['items'][0], ['id' => 12, 'title' => 'Returns policy', 'alias' => 'returns', 'state' => 1, 'language' => '*', 'modified' => '', 'category' => 'Shop', 'category_alias' => 'shop', 'alias_unique' => true], 'search: a row becomes a typed result');
    t_eq([$r['results']['items'][1]['alias_unique'], $r['results']['items'][1]['category'], $r['results']['items'][1]['state']], [false, '', 0], 'search: a shared alias is not unique; a missing category is empty');
    t_eq(run_search(['core.create:com_content'], 'x', false)['error'] ?? 0, 403, 'search: refused without a good token');
    t_eq(run_search([], 'x')['error'] ?? 0, 403, 'search: refused without permission');
    t_eq(run_search(['core.edit:com_modules'], 'x', true, [])['results']['items'], [], 'search: module editors can search');
    t_eq([$r['results']['total'], $r['results']['page'], $r['results']['limit']], [2, 1, 20], 'search: total, page and page size come back');
    $r = run_search(['core.create:com_content'], '50%_off', true, []);
    $binds = array_values(array_filter($r['db']->made[1]->calls, fn ($c) => $c[0] === 'bind'));
    t_eq($binds[0][1], [':like1', '%50\\%\\_off%'], 'search: LIKE wildcards in the query are escaped');
    $r = run_search(['core.create:com_content'], '42', true, []);
    $binds = array_values(array_filter($r['db']->made[1]->calls, fn ($c) => $c[0] === 'bind'));
    t_true(count($binds) === 3 && $binds[2][1][0] === ':id' && $binds[2][1][1] === 42, 'search: a number also matches the id');
    $r = run_search(['core.create:com_content'], str_repeat('a', 300), true, []);
    $binds = array_values(array_filter($r['db']->made[1]->calls, fn ($c) => $c[0] === 'bind'));
    t_eq(strlen($binds[0][1][1]), 102, 'search: the query is cut at 100 characters');
    $orders = static fn (array $r) => array_values(array_map(fn ($c) => $c[1][0], array_filter($r['db']->made[1]->calls, fn ($c) => $c[0] === 'order')));
    t_eq($orders(run_search(['core.create:com_content'], '', true, [], [])), ['a.modified DESC', '`a.id` DESC'], 'search: default order is newest changed first');
    t_eq($orders(run_search(['core.create:com_content'], '', true, [], ['sort' => 'title', 'dir' => 'asc']))[0], 'a.title ASC', 'search: sort by title ascending');
    t_eq($orders(run_search(['core.create:com_content'], '', true, [], ['sort' => 'category', 'dir' => 'desc']))[0], 'c.title DESC', 'search: sort by category');
    t_eq($orders(run_search(['core.create:com_content'], '', true, [], ['sort' => 'a.id; DROP TABLE x', 'dir' => 'sideways']))[0], 'a.modified DESC', 'search: an unknown sort or direction falls back to the default');
    $r = run_search(['core.create:com_content'], '', true, [], ['page' => '3']);
    $lim = array_values(array_filter($r['db']->made[1]->calls, fn ($c) => $c[0] === 'setLimit'));
    t_eq([$lim[0][1], $r['results']['page']], [[20, 40], 3], 'search: page 3 skips 40 rows');
    $r = run_search(['core.create:com_content'], '', true, [], ['page' => '-5']);
    t_eq($r['results']['page'], 1, 'search: a bad page number is page 1');
    \Joomla\CMS\Session\Session::$ok = true;

    echo "{$GLOBALS['t_pass']} passed, {$GLOBALS['t_fail']} failed\n";
    exit($GLOBALS['t_fail'] ? 1 : 0);
}
