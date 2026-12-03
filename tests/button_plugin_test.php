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
namespace Joomla\Event { interface SubscriberInterface { public static function getSubscribedEvents(): array; } }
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
    class FakeApp { public function __construct(public FakeDoc $doc, public ?FakeUser $user) {} public function getDocument() { return $this->doc; } public function getIdentity() { return $this->user; } }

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

    t_eq(array_keys(Pufferfish::getSubscribedEvents()), ['onEditorButtonsSetup'], 'subscribes to the button setup event');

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

    echo "{$GLOBALS['t_pass']} passed, {$GLOBALS['t_fail']} failed\n";
    exit($GLOBALS['t_fail'] ? 1 : 0);
}
