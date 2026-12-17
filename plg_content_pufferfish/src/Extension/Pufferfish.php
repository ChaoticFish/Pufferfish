<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Extension;

\defined('_JEXEC') or die;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Checker;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\JoomlaRowSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Migrator;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Check\Scanner;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\JoomlaSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text as T;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

/**
 * Accordions, tabs and tooltips from short tags:
 *
 *   {accordion faq:multi|boxed}
 *   {panel Shipping}…
 *   {/accordion}
 *
 * Works in com_content views and in Custom HTML modules with Prepare Content on.
 * Needs no Bootstrap: the markup, styles and script are all ours.
 */
final class Pufferfish extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    private ?JoomlaSource $source = null;

    /** Contexts we process. Everything else is left alone. */
    private const ALLOWED_CONTEXT_PREFIXES = ['com_content.', 'mod_custom'];

    private ?Renderer $renderer = null;

    private bool $assetsLoaded = false;

    private ?bool $isEditor = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'onContentPrepare',
            'onAjaxPufferfish' => 'onAjaxPufferfish',
        ];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!\is_object($item) || !isset($item->text) || !\is_string($item->text)) {
            return;
        }

        // Cheap check first: most articles have no tag at all.
        if (stripos($item->text, '{accordion') === false && stripos($item->text, '{tabs') === false
            && stripos($item->text, '{panel') === false && stripos($item->text, '{tab') === false && !Renderer::hasTips($item->text)) {
            return;
        }

        $context = $event->getContext();

        // Smart Search: plain headings and text, so closed panels are indexed and no tags are left in the index.
        $indexer = $context === 'com_finder.indexer';

        if (!$indexer) {
            if (!$this->getApplication()->isClient('site') || !$this->isAllowedContext($context)) {
                return;
            }
        }

        $mode = 'html';

        if ($indexer || $this->getApplication()->getDocument()->getType() !== 'html') {
            $mode = 'plain';
        }

        $parsed = (new TagParser())->parse($item->text);

        // Tips (and nothing else) in this text: the renderer swaps them in place.
        if (!$parsed['found'] && Renderer::hasTips($item->text)) {
            $parsed = ['parts' => [$item->text], 'notes' => [], 'found' => true];
        }

        if (!$parsed['found']) {
            return;
        }

        $renderer = $this->renderer();

        // Panels pulled from articles: tell the source which article this text belongs to, so a panel can't pull its own page.
        $source = $mode === 'html' && stripos($item->text, 'from') !== false ? $this->source() : null;
        $before = $source !== null ? $source->host() : 0;

        $renderer->setSource($source);
        $renderer->setTipResolver(function (string $word): ?string {
            return $this->resolveTip($word);
        });

        if ($source !== null) {
            $source->setHost(isset($item->id) ? (int) $item->id : 0);
        }

        try {
            $html = $renderer->render($parsed['parts'], $mode);
        } finally {
            if ($source !== null) {
                $source->setHost($before);
            }
        }

        if ($mode === 'html') {
            $notes = '';

            foreach ($parsed['notes'] as $n) {
                $notes .= $renderer->note($n['code'], $n['args']);
            }

            $item->text = $notes . $html;

            if ($renderer->usedWidgets) {
                $this->loadAssets($renderer->usedBlocks);
            }

            $sheet = $renderer->styleSheet();

            if ($sheet !== '') {
                $this->getApplication()->getDocument()->getWebAssetManager()->addInlineStyle($sheet);
            }

            if ($renderer->usedFa) {
                $this->loadFontAwesome();
            }

            return;
        }

        $item->text = $html;
    }

    private function source(): JoomlaSource
    {
        return $this->source ??= new JoomlaSource($this->getDatabase(), $this->getApplication(), $this->params);
    }

    private function renderer(): Renderer
    {
        if ($this->renderer === null) {
            $this->renderer = new Renderer($this->settings(), function (string $code, array $args): string {
                return $this->noteHtml($code, $args);
            });
        }

        return $this->renderer;
    }

    /**
     * The hook for {tip word} with no text of its own: a plugin can answer onPufferfishResolveTip (arguments: word in, html out).
     * An auto-glossary is the planned user. Nothing listens by default.
     */
    private function resolveTip(string $word): ?string
    {
        try {
            $event = new \Joomla\Event\Event('onPufferfishResolveTip', ['word' => $word, 'html' => '']);
            $this->getDispatcher()->dispatch('onPufferfishResolveTip', $event);
            $html = $event->getArgument('html', '');

            return \is_string($html) && $html !== '' ? $html : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** The animation setting; the old on/off switch (1 and 0) maps to slide and snap. */
    private function effectParam(string $v, string $default): string
    {
        if ($v === '1') {
            return 'slide';
        }

        if ($v === '0') {
            return 'snap';
        }

        return \in_array($v, ['slide', 'fade', 'snap', 'sparkles'], true) ? $v : $default;
    }

    /** A button label set on the settings page, else the language string. */
    private function labelParam(string $name, string $key): string
    {
        $v = trim((string) $this->params->get($name, ''));

        return $v !== '' ? mb_substr($v, 0, 40) : Text::_($key);
    }

    /**
     * FontAwesome for icon=\"fa-...\" markers, only when the settings ask Pufferfish to bring it (VERIFY on the live site:
     * the asset name differs between Joomla versions, so the first one that exists is used).
     */
    private function loadFontAwesome(): void
    {
        if ($this->params->get('fa_load', 'template') !== 'joomla') {
            return;
        }

        $wa = $this->getApplication()->getDocument()->getWebAssetManager();

        foreach (['joomla-fontawesome', 'fontawesome'] as $name) {
            if ($wa->assetExists('style', $name)) {
                $wa->useStyle($name);

                return;
            }
        }
    }

    /** Fun effects (the little eggs): the master switch, default on. */
    private function fxOn(): bool
    {
        return (bool) $this->params->get('fx_allow', 1);
    }

    /** Single effects switched off in the settings. */
    private function fxOff(): array
    {
        $off = [];

        foreach (['puff', 'poke', 'sparks', 'cameo', 'chaos', 'console', 'konami'] as $name) {
            if (!(bool) $this->params->get('fx_' . $name, 1)) {
                $off[] = $name;
            }
        }

        return $off;
    }

    private bool $fxLoaded = false;

    /** The fun-effects script: only when the switch is on and the page has an accordion or tab set. */
    private function loadFx(bool $blocks): void
    {
        if ($blocks && !$this->fxLoaded && $this->fxOn()) {
            $this->fxLoaded = true;
            $this->getApplication()->getDocument()->getWebAssetManager()->useScript('plg_content_pufferfish.fx');
        }
    }

    private function loadAssets(bool $blocks = false): void
    {
        if ($this->assetsLoaded) {
            $this->loadFx($blocks);

            return;
        }

        $this->assetsLoaded = true;

        $doc = $this->getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();

        $wa->getRegistry()->addExtensionRegistryFile('plg_content_pufferfish');
        $wa->useStyle('plg_content_pufferfish.pufferfish')->useScript('plg_content_pufferfish.pufferfish');
        $this->loadFx($blocks);

        // Without JavaScript every panel is shown, each tab pane under its own title, and the tab strip is hidden.
        if ($this->params->get('style_mode', 'attr') === 'sheet') {
            // A strict Content-Security-Policy would block the inline rules below, so the same rules come from a file.
            $doc->addCustomTag('<noscript><link rel="stylesheet" href="' . htmlspecialchars(Uri::root(true) . '/media/plg_content_pufferfish/css/pufferfish-noscript.css', ENT_QUOTES) . '"></noscript>');
        } else {
            $doc->addCustomTag('<noscript><style>.pf-body[hidden],.pf-pane[hidden]{content-visibility:visible!important;display:block!important}.pf-pane-title{display:block!important}.pf-nav{display:none!important}.pf-tip[hidden]{display:inline!important}.pf-tip::before{content:\' (\'}.pf-tip::after{content:\')\'}</style></noscript>');
        }

        $css = '';
        $accent = Renderer::accentCss((string) $this->params->get('accent', ''));

        if ($accent !== '') {
            $css .= ':where(.pf,.pf-tipw){--pf-accent:' . $accent . '}';
        }

        $offset = (int) $this->params->get('offset', 0);

        if ($offset > 0 && $offset <= 500) {
            $css .= ':where(.pf){--pf-offset:' . $offset . 'px}';
        }

        foreach (['slide_speed' => ['--pf-slide', 220], 'fade_speed' => ['--pf-fade', 200]] as $param => [$prop, $built]) {
            $ms = (int) $this->params->get($param, $built);

            if ($ms !== $built && $ms >= 0 && $ms <= 2000) {
                $css .= ':where(.pf){' . $prop . ':' . $ms . 'ms}';
            }
        }

        $custom = trim(str_replace('<', '', (string) $this->params->get('custom_css', '')));

        if ($custom !== '') {
            $css .= $custom;
        }

        if ($css !== '') {
            $wa->addInlineStyle($css);
        }
    }

    private function isAllowedContext(string $context): bool
    {
        $prefixes = self::ALLOWED_CONTEXT_PREFIXES;

        foreach (explode(',', (string) $this->params->get('extra_contexts', '')) as $extra) {
            $extra = trim($extra);

            if ($extra !== '' && preg_match('/^[A-Za-z0-9_.]+$/', $extra)) {
                $prefixes[] = $extra;
            }
        }

        foreach ($prefixes as $prefix) {
            if (strpos($context, $prefix) === 0) {
                return true;
            }
        }

        return false;
    }

    /** A note for people who can edit articles; nothing for visitors. */
    private function noteHtml(string $code, array $args): string
    {
        if (!(bool) $this->params->get('editor_notes', 1) || !$this->isEditor()) {
            return '';
        }

        $text = $this->noteText($code, $args);

        return $text === '' ? '' : '<span class="pf-note">Pufferfish: ' . T::esc($text) . '</span>';
    }

    /** A note as a plain sentence; '' when the code has no string. */
    private function noteText(string $code, array $args): string
    {
        $key = 'PLG_CONTENT_PUFFERFISH_NOTE_' . $code;
        $msg = Text::_($key);

        if ($msg === $key) {
            return '';
        }

        $args = array_map(static fn ($a): string => mb_substr((string) $a, 0, 80), $args);

        return vsprintf($msg, array_pad($args, 2, ''));
    }

    /**
     * The tag checker's endpoint: index.php?option=com_ajax&plugin=pufferfish&group=content&format=json
     *   &phase=article&after=0&PUFFERFISH_TOKEN=1   (the token is Joomla's form token, sent as its name=1)
     * Administrator only, and only for people allowed to manage plugins. Reads, never writes.
     */
    public function onAjaxPufferfish(AjaxEvent $event): void
    {
        $app  = $this->getApplication();
        $user = $app->getIdentity();

        if (!$app->isClient('administrator') || !$user || !$user->authorise('core.manage', 'com_plugins')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!Session::checkToken('get')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'), 403);
        }

        $input = $app->getInput();

        // task=migrate is the report-only migration scan; anything else is the tag check.
        if ($input->getCmd('task', '') === 'migrate') {
            $scanner = new Scanner(
                new JoomlaRowSource($this->getDatabase(), Migrator::likes()),
                new Migrator(),
                static fn (string $code, array $args): string => Text::sprintf('PLG_CONTENT_PUFFERFISH_MIGRATE_' . $code, ...$args),
                50
            );
        } else {
            $scanner = new Scanner(
                new JoomlaRowSource($this->getDatabase()),
                new Checker($this->settings()),
                fn (string $code, array $args): string => $this->noteText($code, $args),
                50
            );
        }

        // Joomla's AjaxEvent only has addResult() (setResult() is protected); com_ajax sends the list of results, so the answer is data[0].
        $event->addResult($scanner->step($input->getString('phase', ''), $input->getInt('after', 0)));
    }

    /** The site's settings as the renderer's defaults. */
    private function settings(): array
    {
        $p = $this->params;

        return [
                'look'    => (string) $p->get('look', 'boxed'),
                'tabs_look' => (string) $p->get('tabs_look', 'boxed'),
                'phone'   => (string) $p->get('phone', 'accordion'),
                'bp'      => (int) $p->get('bp', 768),
                'align'   => (string) $p->get('align', 'start'),
                'menu_label' => Text::_('PLG_CONTENT_PUFFERFISH_MENU_LABEL'),
                'density' => (string) $p->get('density', 'cozy'),
                'round'   => (string) $p->get('round', 'md'),
                'heading' => (int) $p->get('heading', 3),
                'mode'    => (string) $p->get('mode', 'single'),
                'anim'    => $this->effectParam((string) $p->get('anim', 'slide'), 'slide'),
                'tabs_anim' => $this->effectParam((string) $p->get('tabs_anim', 'snap'), 'snap'),
                'icon'    => (string) $p->get('icon', 'chevron'),
                'iconpos' => $p->get('iconpos', 'end') === 'start' ? 'start' : 'end',
                'rotate'  => (bool) $p->get('rotate', 1),
                'fa_closed'  => (string) $p->get('fa_closed', ''),
                'fa_open'    => (string) $p->get('fa_open', ''),
                'img_closed' => (string) $p->get('img_closed', ''),
                'img_open'   => (string) $p->get('img_open', ''),
                'media_base' => Uri::root(true) . '/',
                'offset'     => max(0, min(500, (int) $p->get('offset', 0))),
                'source_fields' => (string) $p->get('source_fields', ''),
                'remember'      => (bool) $p->get('remember', 0),
                'remember_days' => (int) $p->get('remember_days', 30),
                'controls'      => (bool) $p->get('controls', 0),
                'hash'          => (bool) $p->get('hash', 0),
                'copylink'      => (bool) $p->get('copylink', 0),
                'numbered'      => (bool) $p->get('numbered', 0),
                'find'           => (bool) $p->get('find', 1),
                'highlight'      => (bool) $p->get('highlight', 1),
                'highlight_mode' => $p->get('highlight_mode', 'first') === 'all' ? 'all' : 'first',
                'expand'         => (bool) $p->get('expand', 0),
                'controls_open'  => $this->labelParam('controls_open', 'PLG_CONTENT_PUFFERFISH_CONTROLS_OPEN'),
                'controls_close' => $this->labelParam('controls_close', 'PLG_CONTENT_PUFFERFISH_CONTROLS_CLOSE'),
                'said_open'      => Text::_('PLG_CONTENT_PUFFERFISH_SAID_OPEN'),
                'said_closed'    => Text::_('PLG_CONTENT_PUFFERFISH_SAID_CLOSED'),
                'link_label'     => Text::_('PLG_CONTENT_PUFFERFISH_LINK_LABEL'),
                'link_copied'    => Text::_('PLG_CONTENT_PUFFERFISH_LINK_COPIED'),
                'wayfin'         => \in_array($p->get('wayfin', 'on'), ['on', 'group', 'off'], true) ? (string) $p->get('wayfin', 'on') : 'on',
                'wayfin_label'   => Text::_('PLG_CONTENT_PUFFERFISH_WAYFIN_LABEL'),
                'style_mode'     => (string) $p->get('style_mode', 'attr') === 'sheet' ? 'sheet' : 'attr',
                'pause_media'    => (bool) $p->get('pause_media', 1),
            'faq_markup'     => (bool) $p->get('faq_markup', 0),
            'fx'             => $this->fxOn(),
            'fx_off'         => $this->fxOff(),
                'tip_look'       => (string) $p->get('tip_look', 'boxed'),
                'tip_pos'        => (string) $p->get('tip_pos', 'top')
        ];
    }

    private function isEditor(): bool
    {
        if ($this->isEditor === null) {
            $user           = $this->getApplication()->getIdentity();
            $this->isEditor = (bool) ($user && ($user->authorise('core.edit', 'com_content')
                || $user->authorise('core.create', 'com_content')
                || $user->authorise('core.edit.own', 'com_content')));
        }

        return $this->isEditor;
    }
}
