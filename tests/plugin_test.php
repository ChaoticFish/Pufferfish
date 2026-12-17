<?php
// Runs the real plugin class against small stand-ins for Joomla's classes. Run: php tests/plugin_test.php
namespace Joomla\CMS\Event\Content { class ContentPrepareEvent { public function __construct(public string $context, public object $item) {} public function getContext(): string { return $this->context; } public function getItem(): object { return $this->item; } } }
namespace Joomla\Event { interface SubscriberInterface { public static function getSubscribedEvents(): array; } }
namespace Joomla\Registry { class Registry { public function __construct(public array $v = []) {} public function get(string $k, $d = null) { return $this->v[$k] ?? $d; } } }
namespace Joomla\Database {
    interface DatabaseInterface {}
    interface DatabaseAwareInterface {}
    trait DatabaseAwareTrait { private $db = null; public function setDatabase($d) { $this->db = $d; } public function getDatabase() { return $this->db; } }
}
namespace Joomla\CMS\Application { interface CMSApplicationInterface {} }
namespace Joomla\CMS\Event\Plugin { class AjaxEvent { public $result = null; protected function setResult($r) { $this->result = $r; } public function addResult($d): void { $this->result ??= []; $this->result[] = $d; } } }
namespace Joomla\CMS\Session { class Session { public static bool $ok = true; public static function checkToken(string $m = 'post'): bool { return self::$ok; } public static function getFormToken(): string { return 'tok'; } } }
namespace Joomla\CMS\Language {
    class Text {
        public static array $strings = [];
        public static function _(string $k): string { return self::$strings[$k] ?? $k; }
        public static function sprintf(string $k, ...$a): string { return vsprintf(self::_($k), $a); }
    }
}
namespace Joomla\CMS\Uri { class Uri { public static function root(bool $pathOnly = false): string { return $pathOnly ? '' : 'https://example.test/'; } } }
namespace Joomla\CMS\Plugin {
    class Params extends \Joomla\Registry\Registry {}
    class CMSPlugin {
        public $params; protected $app; protected $autoloadLanguage = false;
        public function __construct(array $config = []) { $this->params = new Params($config['params'] ?? []); }
        public function setApplication($a) { $this->app = $a; }
        public function getApplication() { return $this->app; }
    }
}
namespace {
    require __DIR__ . '/bootstrap.php';
    require __DIR__ . '/../plg_content_pufferfish/src/Extension/Pufferfish.php';

    class FakeRegistry { public array $files = []; public function addExtensionRegistryFile(string $e) { $this->files[] = $e; } }
    class FakeWA {
        public array $used = []; public array $inline = []; public FakeRegistry $reg;
        public function __construct() { $this->reg = new FakeRegistry(); }
        public function getRegistry() { return $this->reg; }
        public function useStyle(string $n) { $this->used[] = "style:$n"; return $this; }
        public function useScript(string $n) { $this->used[] = "script:$n"; return $this; }
        public array $have = ['joomla-fontawesome'];
        public function assetExists(string $t, string $n): bool { return in_array($n, $this->have, true); }
        public function addInlineStyle(string $c) { $this->inline[] = $c; return $this; }
    }
    class FakeDoc {
        public FakeWA $wa; public array $tags = []; public function __construct(public string $type = 'html') { $this->wa = new FakeWA(); }
        public function getType() { return $this->type; }
        public function getWebAssetManager() { return $this->wa; }
        public function addCustomTag(string $t) { $this->tags[] = $t; return $this; }
    }
    class FakeUser { public function __construct(public bool $edit) {} public function authorise($a, $b) { return $this->edit; } }
    class FakeApp implements \Joomla\CMS\Application\CMSApplicationInterface {
        public function __construct(public FakeDoc $doc, public bool $site = true, public bool $edit = false) {}
        public function isClient(string $c) { return $c === 'site' ? $this->site : !$this->site; }
        public function getDocument() { return $this->doc; }
        public function getIdentity() { return new FakeUser($this->edit); }
        public array $in = [];
        public function getInput() { return new class($this->in) { public function __construct(private array $v) {} public function getString($k, $d = '') { return (string) ($this->v[$k] ?? $d); } public function getInt($k, $d = 0) { return (int) ($this->v[$k] ?? $d); } public function getCmd($k, $d = '') { return preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($this->v[$k] ?? $d)); } }; }
    }

    use ChaoticFishDesign\Plugin\Content\Pufferfish\Extension\Pufferfish;
    use Joomla\CMS\Event\Content\ContentPrepareEvent;
    use Joomla\CMS\Language\Text;

    $ini = parse_ini_file(__DIR__ . '/../plg_content_pufferfish/language/en-GB/plg_content_pufferfish.ini', false, INI_SCANNER_RAW);
    foreach ($ini as $k => $v) { Text::$strings[$k] = trim($v, '"'); }

    function plugin(array $params = [], string $docType = 'html', bool $site = true, bool $edit = false): array {
        $doc = new FakeDoc($docType);
        $p = new Pufferfish(['params' => $params]);
        $p->setApplication(new FakeApp($doc, $site, $edit));
        return [$p, $doc];
    }
    function run_p(Pufferfish $p, string $ctx, string $text): string {
        $item = (object) ['text' => $text];
        $p->onContentPrepare(new ContentPrepareEvent($ctx, $item));
        return $item->text;
    }

    $tag = '<p>{accordion faq}</p><p>{panel One}</p><p>Body</p><p>{/accordion}</p>';

    // article, visitor
    [$p, $doc] = plugin();
    $out = run_p($p, 'com_content.article', $tag);
    t_true(strpos($out, 'data-pf="accordion"') !== false, 'article renders a widget');
    t_eq($doc->wa->used, ['style:plg_content_pufferfish.pufferfish', 'script:plg_content_pufferfish.pufferfish', 'script:plg_content_pufferfish.fx'], 'assets loaded once a widget is rendered');
    t_eq($doc->wa->reg->files, ['plg_content_pufferfish'], 'asset registry file added');
    t_true(count($doc->tags) === 1 && strpos($doc->tags[0], '<noscript>') === 0, 'no-JS rule added');
    run_p($p, 'com_content.article', $tag);
    t_eq(count($doc->wa->used), 3, 'assets are not added twice');

    // no tag: untouched, no assets
    [$p, $doc] = plugin();
    t_eq(run_p($p, 'com_content.article', '<p>nothing here</p>'), '<p>nothing here</p>', 'text without tags is untouched');
    t_eq($doc->wa->used, [], 'no assets without tags');

    // other contexts
    [$p] = plugin();
    t_eq(run_p($p, 'com_contact.contact', $tag), $tag, 'other contexts are left alone');
    [$p] = plugin(['extra_contexts' => 'com_contact']);
    t_true(strpos(run_p($p, 'com_contact.contact', $tag), 'data-pf') !== false, 'extra contexts are processed');
    [$p] = plugin();
    t_true(strpos(run_p($p, 'mod_custom.content', $tag), 'data-pf') !== false, 'Custom HTML modules are processed');

    // admin side
    [$p] = plugin([], 'html', false);
    t_eq(run_p($p, 'com_content.article', $tag), $tag, 'administrator side is left alone');

    // indexer
    [$p, $doc] = plugin([], 'html', false);
    $out = run_p($p, 'com_finder.indexer', $tag);
    t_eq($out, '<h3>One</h3><p>Body</p>', 'Smart Search gets plain headings and text');
    t_eq($doc->wa->used, [], 'indexer loads no assets');

    // feed
    [$p, $doc] = plugin([], 'feed');
    t_eq(run_p($p, 'com_content.article', $tag), '<h3>One</h3><p>Body</p>', 'feeds get plain headings and text');

    // notes: editors see them, visitors don't
    $bad = '{accordion}{panel A}x';
    [$p] = plugin([], 'html', true, false);
    t_true(strpos(run_p($p, 'com_content.article', $bad), 'pf-note') === false, 'visitors never see notes');
    [$p] = plugin([], 'html', true, true);
    $out = run_p($p, 'com_content.article', $bad);
    t_true(strpos($out, '<span class="pf-note">Pufferfish: ') === 0, 'editors see a note first');
    t_true(strpos($out, 'never closed') !== false, 'the note says what is wrong');
    [$p] = plugin(['editor_notes' => 0], 'html', true, true);
    t_true(strpos(run_p($p, 'com_content.article', $bad), 'pf-note') === false, 'notes can be switched off');

    // settings reach the markup and the page
    [$p, $doc] = plugin(['look' => 'line', 'mode' => 'multi', 'heading' => 4, 'density' => 'roomy', 'round' => 'pill', 'icon' => 'caret', 'anim' => 0, 'accent' => 'purple', 'custom_css' => '.pf{--pf-radius:0}<script>']);
    $out = run_p($p, 'com_content.article', $tag);
    t_true(strpos($out, 'pf-look-line') !== false && strpos($out, 'data-pf-multi="1"') !== false && strpos($out, '<h4') !== false, 'look, mode and heading defaults');
    t_true(strpos($out, 'pf-dens-roomy') !== false && strpos($out, 'pf-round-pill') !== false && strpos($out, 'pf-ico-caret') !== false && strpos($out, 'data-pf-anim="snap"') !== false, 'other defaults (old anim=0 means snap)');
    t_eq($doc->wa->inline, [':where(.pf,.pf-tipw){--pf-accent:var(--cf-purple,#721a82)}.pf{--pf-radius:0}script>'], 'admin accent and custom CSS added, "<" removed');
    [$p, $doc] = plugin(['accent' => 'url(javascript:x)']);
    run_p($p, 'com_content.article', $tag);
    t_eq($doc->wa->inline, [], 'a bad admin accent adds nothing');

    // tabs: settings, strings and the no-script style
    $tabs = '{tabs specs}{tab One}a{tab Two}b{/tabs}';
    [$p, $doc] = plugin(['tabs_look' => 'pills', 'phone' => 'menu', 'bp' => 600, 'align' => 'center']);
    $out = run_p($p, 'com_content.article', $tabs);
    t_true(strpos($out, 'pf-look-pills') !== false && strpos($out, 'pf-align-center') !== false && strpos($out, 'data-pf-phone="menu" data-pf-bp="600"') !== false, 'tabs settings reach the markup');
    t_true(strpos($out, 'data-pf-menu-label="Choose a section"') !== false, 'the menu label comes from the language file');
    t_true(strpos($doc->tags[0] ?? '', '.pf-pane[hidden]') !== false && strpos($doc->tags[0], '.pf-nav{display:none!important}') !== false, 'no-script style shows every pane and hides the strip');
    [$p, $doc] = plugin();
    $out = run_p($p, 'com_content.article', $tabs);
    t_true(strpos($out, 'pf-look-boxed') !== false && strpos($out, 'data-pf-phone="accordion" data-pf-bp="768"') !== false, 'tabs defaults without settings');
    t_true(!empty($doc->wa->used), 'tabs load the style and script');
    t_eq(run_p(plugin([], 'json')[0], 'com_content.article', $tabs), '<h3>One</h3>a<h3>Two</h3>b', 'non-HTML formats get plain tabs');

    // ids stay unique between articles on one page
    [$p] = plugin();
    $a = run_p($p, 'com_content.article', $tag);
    $b = run_p($p, 'com_content.article', $tag);
    t_true(strpos($a, 'id="faq"') !== false && strpos($b, 'id="faq-2"') !== false, 'ids differ between two articles on one page');

    // articles as a source: the plugin builds the Joomla source and still renders around problems
    [$p] = plugin(['editor_notes' => 1], 'html', true, true);
    $p->setDatabase(new class () implements \Joomla\Database\DatabaseInterface {});
    $out = run_p($p, 'com_content.article', '{accordion a}{panel Keep}x{panel|from=bad ref}{/accordion}');
    t_true(strpos($out, 'Keep') !== false && strpos($out, 'an article reference') !== false, 'a bad from= is noted and the rest renders');
    [$p] = plugin(['editor_notes' => 1], 'json', true, true);
    t_eq(run_p($p, 'com_content.article', '{accordion a:from=12}'), '', 'feeds and the index skip pulled articles');

    // Stage 8: icons, offset, FontAwesome loading, default fields
    [$p, $doc] = plugin(['icon' => 'fish', 'iconpos' => 'start', 'rotate' => 0]);
    $out = run_p($p, 'com_content.article', $tag);
    t_true(strpos($out, 'pf-ico-fish') !== false && strpos($out, 'pf-icopos-start') !== false && strpos($out, 'pf-norot') !== false, 'site icon, position and rotate defaults reach the markup');
    [$p, $doc] = plugin(['offset' => 80]);
    run_p($p, 'com_content.article', $tag);
    t_true(in_array(':where(.pf){--pf-offset:80px}', $doc->wa->inline, true) || strpos(implode('', $doc->wa->inline), '--pf-offset:80px') !== false, 'site scroll offset becomes a CSS variable');
    [$p, $doc] = plugin(['offset' => 900]);
    run_p($p, 'com_content.article', $tag);
    t_true(strpos(implode('', $doc->wa->inline), '--pf-offset') === false, 'offset above 500 is ignored');
    // 0.10: speeds, pause, style block mode
    [$p, $doc] = plugin(['slide_speed' => 400, 'fade_speed' => 120]);
    run_p($p, 'com_content.article', $tag);
    $in = implode('', $doc->wa->inline);
    t_true(strpos($in, ':where(.pf){--pf-slide:400ms}') !== false && strpos($in, ':where(.pf){--pf-fade:120ms}') !== false, 'site slide and fade speeds become CSS variables');
    [$p, $doc] = plugin(['slide_speed' => 220, 'fade_speed' => 200]);
    run_p($p, 'com_content.article', $tag);
    t_true(strpos(implode('', $doc->wa->inline), '--pf-slide') === false && strpos(implode('', $doc->wa->inline), '--pf-fade') === false, 'the built-in speeds add nothing');
    [$p, $doc] = plugin(['slide_speed' => 9000]);
    run_p($p, 'com_content.article', $tag);
    t_true(strpos(implode('', $doc->wa->inline), '--pf-slide') === false, 'a speed over 2000 is ignored');
    [$p, $doc] = plugin(['pause_media' => 0]);
    t_true(strpos(run_p($p, 'com_content.article', $tag), 'data-pf-nopause="1"') !== false, 'the pause setting reaches the markup');
    [$p, $doc] = plugin(['style_mode' => 'sheet', 'accent' => '']);
    $out = run_p($p, 'com_content.article', '{accordion a:accent=teal}{panel One}x{/accordion}');
    t_true(strpos($out, ' style=') === false && strpos(implode('', $doc->wa->inline), '[data-pf-s="') !== false, 'style block mode puts the rules in the page style block');
    t_true(strpos(implode('', $doc->tags), '<noscript><link') !== false && strpos(implode('', $doc->tags), '<style>') === false, 'style block mode uses a file for the no-script rules');
    [$p, $doc] = plugin([]);
    run_p($p, 'com_content.article', $tag);
    t_true(strpos(implode('', $doc->tags), '<noscript><style>') !== false, 'attribute mode keeps the inline no-script rules');
    [$p, $doc] = plugin(['icon' => 'fa', 'fa_closed' => 'fa-solid fa-plus', 'fa_open' => 'fa-solid fa-minus', 'fa_load' => 'joomla']);
    $out = run_p($p, 'com_content.article', $tag);
    t_true(strpos($out, 'fa-solid fa-plus pf-ic-c') !== false && strpos($out, 'fa-solid fa-minus pf-ic-o') !== false, 'site FontAwesome icons reach the markup');
    t_true(in_array('style:joomla-fontawesome', $doc->wa->used, true), "Joomla's FontAwesome is loaded when asked for");
    [$p, $doc] = plugin(['icon' => 'fa', 'fa_closed' => 'fa-solid fa-plus']);
    run_p($p, 'com_content.article', $tag);
    t_true(!in_array('style:joomla-fontawesome', $doc->wa->used, true), 'FontAwesome is not loaded when the template provides it');
    [$p, $doc] = plugin(['icon' => 'image', 'img_closed' => 'images/icons/a.svg#joomlaImage://local-images/icons/a.svg?width=24&height=24']);
    $out = run_p($p, 'com_content.article', $tag);
    t_true(strpos($out, 'pf-ico-img') !== false && strpos($out, '/images/icons/a.svg') !== false && strpos($out, 'joomlaImage') === false, 'site image icon drops the media field suffix');
    [$p, $doc] = plugin(['icon' => 'fa']);
    t_true(strpos(run_p($p, 'com_content.article', $tag), 'pf-ico-chevron') !== false, 'FontAwesome default with no classes falls back to the chevron');

    // --- fun effects script
    $fxs = 'script:plg_content_pufferfish.fx';
    [$p, $doc] = plugin();
    $out = run_p($p, 'com_content.article', $tag);
    t_true(in_array($fxs, $doc->wa->used, true), 'fx: the effects script loads with a block, by default');
    [$p, $doc] = plugin(['fx_allow' => 0]);
    $out = run_p($p, 'com_content.article', $tag);
    t_true(!in_array($fxs, $doc->wa->used, true) && strpos($out, 'data-pf-fx') === false, 'fx: master off loads nothing and adds nothing');
    [$p, $doc] = plugin();
    run_p($p, 'com_content.article', '<p>{tip RTO|text}</p>');
    t_true(!in_array($fxs, $doc->wa->used, true), 'fx: a tip alone does not load it');
    run_p($p, 'com_content.article', $tag);
    t_true(in_array($fxs, $doc->wa->used, true) && count(array_keys($doc->wa->used, $fxs, true)) === 1, 'fx: a block later on the page loads it once');
    [$p, $doc] = plugin(['fx_puff' => 0, 'fx_konami' => 0]);
    t_true(strpos(run_p($p, 'com_content.article', $tag), 'data-pf-fx-off="puff konami"') !== false, 'fx: single switches become the block list');
    [$p, $doc] = plugin(['anim' => 'sparkles']);
    t_true(strpos(run_p($p, 'com_content.article', $tag), 'data-pf-anim="sparkles"') !== false, 'fx: a site effect of sparkles is kept');

    // --- tag checker endpoint
    class FakeQuery {
        public string $table = ''; public string $kind = 'rows'; public int $after = 0;
        public function select($c) { if (is_string($c) && stripos($c, 'COUNT') !== false) { $this->kind = 'count'; } return $this; }
        public function from($t) { $this->table = $t; return $this; }
        public function where($w) { if (preg_match('/id` > (\d+)|id > (\d+)/', (string) $w, $m)) { $this->after = (int) (($m[1] ?? "") ?: ($m[2] ?? 0)); } return $this; }
        public function order($o) { return $this; }
        public function clear($c) { return $this; }
    }
    class FakeDb implements \Joomla\Database\DatabaseInterface {
        public ?FakeQuery $q = null; public array $limits = [];
        public function getQuery($n = false) { return new FakeQuery(); }
        public function quoteName($n, $as = null) { return is_array($n) ? $n : '`' . $n . '`'; }
        public function quote($v) { return "'" . $v . "'"; }
        public function setQuery($q, $o = 0, $l = 0) { $this->q = $q; $this->limits = [$o, $l]; return $this; }
        public function loadResult() { return 3; }
        public function loadObjectList() {
            if (strpos($this->q->table, 'content') !== false) {
                return array_values(array_filter([
                    (object) ['id' => 1, 'title' => 'Bad one', 'introtext' => '{accordion a}{panel A}x', 'fulltext' => ''],
                    (object) ['id' => 2, 'title' => 'Fine', 'introtext' => '{accordion a}{panel A}x{/accordion}', 'fulltext' => ''],
                ], fn ($r) => $r->id > $this->q->after));
            }
            return [(object) ['id' => 7, 'title' => 'Mod', 'content' => '{panel Z}z']];
        }
    }
    function ajax(Pufferfish $p, FakeApp $app, array $in): array {
        $app->in = $in;
        $e = new \Joomla\CMS\Event\Plugin\AjaxEvent();
        try { $p->onAjaxPufferfish($e); } catch (\RuntimeException $x) { return ['error' => $x->getCode()]; }
        return $e->result[0] ?? [];
    }
    function checker_plugin(bool $manage, bool $site = false): array {
        $doc = new FakeDoc('json');
        $p = new Pufferfish(['params' => []]);
        $app = new FakeApp($doc, $site, $manage);
        $p->setApplication($app);
        $p->setDatabase(new FakeDb());
        return [$p, $app];
    }
    \Joomla\CMS\Session\Session::$ok = true;
    [$p, $app] = checker_plugin(true);
    $r = ajax($p, $app, ['phase' => 'article', 'after' => 0]);
    t_true(isset($r['items']) && $r['phase'] === 'module' && !$r['done'], 'checker: articles done, modules next');
    t_eq(array_column($r['items'], 'id'), [1], 'checker: only the article with a note is listed');
    t_true(strpos($r['items'][0]['notes'][0]['text'], 'never closed') !== false, 'checker: the note is a sentence');
    t_eq($r['items'][0]['edit'], 'index.php?option=com_content&task=article.edit&id=1', 'checker: edit address for an article');
    $r = ajax($p, $app, ['phase' => 'module', 'after' => 0]);
    t_true($r['done'] && $r['items'][0]['edit'] === 'index.php?option=com_modules&task=module.edit&id=7', 'checker: modules end the scan');
    // --- migration scan: same endpoint, task=migrate
    class FakeMigDb extends FakeDb {
        public function loadObjectList() {
            if (strpos($this->q->table, 'content') !== false) {
                return [(object) ['id' => 4, 'title' => 'Old tabs', 'introtext' => '{tab=One}a{/tabs} <div class="accordion"><button data-bs-toggle="collapse">x</button></div>', 'fulltext' => ''],
                        (object) ['id' => 5, 'title' => 'Plain', 'introtext' => 'nothing here', 'fulltext' => '']];
            }
            return [];
        }
    }
    [$p, $app] = checker_plugin(true);
    $p->setDatabase(new FakeMigDb());
    $r = ajax($p, $app, ['phase' => 'article', 'after' => 0, 'task' => 'migrate']);
    t_eq(array_column($r['items'], 'id'), [4], 'migrate: only the article with other tools\' markup is listed');
    $txt = implode(' ', array_column($r['items'][0]['notes'], 'text'));
    t_true(strpos($txt, 'tabs markup') !== false && strpos($txt, 'Bootstrap toggle') !== false && strpos($txt, 'Bootstrap accordion') !== false, 'migrate: notes name each kind found');
    [$p, $app] = checker_plugin(false);
    t_eq(ajax($p, $app, ['task' => 'migrate'])['error'] ?? 0, 403, 'migrate: refused without permission');
    [$p, $app] = checker_plugin(false);
    t_eq(ajax($p, $app, [])['error'] ?? 0, 403, 'checker: refused without permission');
    [$p, $app] = checker_plugin(true, true);
    t_eq(ajax($p, $app, [])['error'] ?? 0, 403, 'checker: refused on the site side');
    [$p, $app] = checker_plugin(true);
    \Joomla\CMS\Session\Session::$ok = false;
    t_eq(ajax($p, $app, [])['error'] ?? 0, 403, 'checker: refused without a good token');
    \Joomla\CMS\Session\Session::$ok = true;
    $keys = array_keys(Pufferfish::getSubscribedEvents());
    t_true(in_array('onAjaxPufferfish', $keys, true), 'checker: the plugin listens for the ajax event');

    t_done();
}
