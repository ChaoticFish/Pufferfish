<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.2.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Extension;

\defined('_JEXEC') or die;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text as T;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

/**
 * Accordions and tabs (tooltips follow) from short tags:
 *
 *   {accordion faq:multi|boxed}
 *   {panel Shipping}…
 *   {/accordion}
 *
 * Works in com_content views and in Custom HTML modules with Prepare Content on.
 * Needs no Bootstrap: the markup, styles and script are all ours.
 */
final class Pufferfish extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /** Contexts we process. Everything else is left alone. */
    private const ALLOWED_CONTEXT_PREFIXES = ['com_content.', 'mod_custom'];

    private ?Renderer $renderer = null;

    private bool $assetsLoaded = false;

    private ?bool $isEditor = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'onContentPrepare',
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
            && stripos($item->text, '{panel') === false && stripos($item->text, '{tab') === false) {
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

        if (!$parsed['found']) {
            return;
        }

        $renderer = $this->renderer();
        $html     = $renderer->render($parsed['parts'], $mode);

        if ($mode === 'html') {
            $notes = '';

            foreach ($parsed['notes'] as $n) {
                $notes .= $renderer->note($n['code'], $n['args']);
            }

            $item->text = $notes . $html;

            if ($renderer->usedWidgets) {
                $this->loadAssets();
            }

            return;
        }

        $item->text = $html;
    }

    private function renderer(): Renderer
    {
        if ($this->renderer === null) {
            $p = $this->params;

            $this->renderer = new Renderer([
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
                'anim'    => (bool) $p->get('anim', 1),
                'icon'    => (string) $p->get('icon', 'chevron'),
            ], function (string $code, array $args): string {
                return $this->noteHtml($code, $args);
            });
        }

        return $this->renderer;
    }

    private function loadAssets(): void
    {
        if ($this->assetsLoaded) {
            return;
        }

        $this->assetsLoaded = true;

        $doc = $this->getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();

        $wa->getRegistry()->addExtensionRegistryFile('plg_content_pufferfish');
        $wa->useStyle('plg_content_pufferfish.pufferfish')->useScript('plg_content_pufferfish.pufferfish');

        // Without JavaScript every panel is shown, each tab pane under its own title, and the tab strip is hidden.
        $doc->addCustomTag('<noscript><style>.pf-body[hidden],.pf-pane[hidden]{content-visibility:visible!important;display:block!important}.pf-pane-title{display:block!important}.pf-nav{display:none!important}</style></noscript>');

        $css = '';
        $accent = Renderer::accentCss((string) $this->params->get('accent', ''));

        if ($accent !== '') {
            $css .= ':where(.pf){--pf-accent:' . $accent . '}';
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

        $key = 'PLG_CONTENT_PUFFERFISH_NOTE_' . $code;
        $msg = Text::_($key);

        if ($msg === $key) {
            return '';
        }

        $args = array_map(static fn ($a): string => mb_substr((string) $a, 0, 80), $args);

        return '<span class="pf-note">Pufferfish: ' . T::esc(vsprintf($msg, array_pad($args, 2, ''))) . '</span>';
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
