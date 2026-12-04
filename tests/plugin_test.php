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
namespace Joomla\CMS\Language {
    class Text {
        public static array $strings = [];
        public static function _(string $k): string { return self::$strings[$k] ?? $k; }
        public static function sprintf(string $k, ...$a): string { return vsprintf(self::_($k), $a); }
    }
}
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
    t_eq($doc->wa->used, ['style:plg_content_pufferfish.pufferfish', 'script:plg_content_pufferfish.pufferfish'], 'assets loaded once a widget is rendered');
    t_eq($doc->wa->reg->files, ['plg_content_pufferfish'], 'asset registry file added');
    t_true(count($doc->tags) === 1 && strpos($doc->tags[0], '<noscript>') === 0, 'no-JS rule added');
    run_p($p, 'com_content.article', $tag);
    t_eq(count($doc->wa->used), 2, 'assets are not added twice');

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
    t_eq($doc->wa->inline, [':where(.pf){--pf-accent:var(--cf-purple,#721a82)}.pf{--pf-radius:0}script>'], 'admin accent and custom CSS added, "<" removed');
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

    t_done();
}
