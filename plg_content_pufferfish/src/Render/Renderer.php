<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.2.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Render;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Container;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Item;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * Turns the parser's tree into HTML.
 *
 * Modes:
 *  - html:  the interactive widgets (accordions and tabs)
 *  - plain: headings plus text, no widgets (Smart Search indexer, feeds, JSON, raw)
 */
final class Renderer
{
    /** Looks that exist in this version. */
    public const LOOKS = ['boxed', 'simple', 'line', 'cards', 'pills', 'chaos', 'dark', 'bare'];

    private const ICONS = ['chevron', 'plus', 'caret', 'none'];

    private const DENSITIES = ['compact', 'cozy', 'roomy'];

    private const ROUNDS = ['none', 'sm', 'md', 'pill'];

    private const ALIGNS = ['start', 'center', 'end', 'fill', 'justify'];

    private const POSITIONS = ['top', 'start', 'end'];

    private const PHONES = ['accordion', 'scroll', 'menu', 'stack'];

    /** Options every block understands. */
    private const COMMON = ['open', 'h', 'class', 'accent', 'density', 'round', 'anim', 'print', 'label', 'id', 'icon'];

    /** Options only an accordion uses. */
    private const ONLY_ACCORDION = ['multi', 'single'];

    /** Options only tabs use. */
    private const ONLY_TABS = ['pos', 'align', 'manual', 'phone', 'bp'];

    /** Options on the roadmap that later versions will use; accepted now, ignored with a note. */
    private const LATER = [
        'remember', 'noremember', 'controls', 'nocontrols', 'hash', 'nohash',
        'numbered', 'copylink', 'iconpos', 'search', 'wayfin', 'from', 'fields', 'order', 'limit',
        'badge', 'disabled',
    ];

    private const CFD_COLORS = [
        'orange' => 'var(--cf-orange,#f77605)',
        'purple' => 'var(--cf-purple,#721a82)',
        'teal'   => 'var(--cf-teal,#05b5c3)',
        'yellow' => 'var(--cf-yellow,#fcd602)',
    ];

    private const BS_COLORS = [
        'primary'   => '#0d6efd',
        'secondary' => '#6c757d',
        'success'   => '#198754',
        'danger'    => '#dc3545',
        'warning'   => '#ffc107',
        'info'      => '#0dcaf0',
        'dark'      => '#212529',
        'light'     => '#f8f9fa',
    ];

    /** Set once any widget was written, so the plugin knows to load the CSS and script. */
    public bool $usedWidgets = false;

    /** @var array<string, true> ids handed out so far on this page */
    private array $ids = [];

    private int $counter = 0;

    /** @var array<string, string|bool> */
    private array $d;

    /** @var callable|null  fn(string $code, array $args): string, returns badge HTML (or '' for visitors) */
    private $noteFormatter;

    /** @var array<string, true> option names already reported as "later" */
    private array $laterSeen = [];

    /**
     * @param array<string, mixed> $defaults look, tabs_look, density, round, heading, mode, anim, icon, phone, bp, align, menu_label
     */
    public function __construct(array $defaults, ?callable $noteFormatter = null)
    {
        $this->d = $defaults + [
            'look'       => 'boxed',
            'tabs_look'  => 'boxed',
            'phone'      => 'accordion',
            'bp'         => 768,
            'align'      => 'start',
            'menu_label' => 'Choose a section',
            'density'    => 'cozy',
            'round'      => 'md',
            'heading'    => 3,
            'mode'       => 'single',
            'anim'       => true,
            'icon'       => 'chevron',
            'print_open' => true,
        ];

        $this->noteFormatter = $noteFormatter;
    }

    /**
     * @param array<int, string|Container> $parts
     */
    public function render(array $parts, string $mode = 'html'): string
    {
        return $this->parts($parts, $mode, '');
    }

    /**
     * @param array<int, string|Container> $parts
     */
    private function parts(array $parts, string $mode, string $parentLook): string
    {
        $out = '';

        foreach ($parts as $p) {
            if (\is_string($p)) {
                $out .= $p;
                continue;
            }

            if ($mode === 'plain') {
                $out .= $this->sections($p, $mode, $parentLook);
            } elseif ($p->type === 'tabs') {
                $out .= $this->tabs($p, $parentLook);
            } else {
                $out .= $this->accordion($p, $parentLook);
            }
        }

        return $out;
    }

    /** Headings plus text, no widget: the indexer, feeds and other non-HTML output. */
    private function sections(Container $c, string $mode, string $parentLook): string
    {
        $out = '';

        $out .= $this->parts($c->pre, $mode, $parentLook);

        $level = $this->headingLevel($c->opts);

        foreach ($c->items as $item) {
            $title = $item->title !== '' ? $item->title : Text::esc('Untitled');
            $out  .= '<h' . $level . '>' . $title . '</h' . $level . '>' . $this->parts($item->parts, $mode, $parentLook);
        }

        return $out;
    }

    /** Notes for options that are unknown, belong to the other block type, or are planned for later. */
    private function checkOptions(Container $c, string &$out): void
    {
        $own   = $c->type === 'tabs' ? self::ONLY_TABS : self::ONLY_ACCORDION;
        $other = $c->type === 'tabs' ? self::ONLY_ACCORDION : self::ONLY_TABS;

        foreach (array_keys($c->opts) as $k) {
            if (\in_array($k, self::COMMON, true) || \in_array($k, $own, true)) {
                continue;
            }

            if (\in_array($k, $other, true)) {
                $out .= $this->note('NOT_FOR_TYPE', [$k, $c->type]);
                continue;
            }

            if (\in_array($k, self::LATER, true)) {
                if (!isset($this->laterSeen[$k])) {
                    $this->laterSeen[$k] = true;
                    $out .= $this->note('NOT_YET', [$k]);
                }

                continue;
            }

            $out .= $this->note('UNKNOWN_OPTION', [$k]);
        }
    }

    /** The look: the tag's, else the parent's, else the default for this block type. */
    private function resolveLook(Container $c, string $parentLook, string &$out): string
    {
        $default = (string) ($c->type === 'tabs' ? $this->d['tabs_look'] : $this->d['look']);

        if (!\in_array($default, self::LOOKS, true)) {
            $default = 'boxed';
        }

        $look = $c->style !== '' ? $c->style : ($parentLook !== '' ? $parentLook : $default);

        if (!\in_array($look, self::LOOKS, true)) {
            $out .= $this->note('BAD_STYLE', [$look]);
            $look = $default;
        }

        return $look;
    }

    /** The block's id: its name, or a counter. */
    private function wrapId(Container $c, string &$out): string
    {
        $wrapId = $c->name !== '' ? $this->unique($c->name) : $this->unique('pf' . (++$this->counter));

        if ($c->name !== '' && $wrapId !== $c->name) {
            $out .= $this->note('DUP_NAME', [$c->name]);
        }

        return $wrapId;
    }

    /**
     * Panel ids: an id the author gave, or the block id plus the title.
     *
     * @return array<int, string>
     */
    private function panelIds(Container $c, string $wrapId, string &$out): array
    {
        $ids = [];

        foreach ($c->items as $i => $item) {
            $own = isset($item->opts['id']) && \is_string($item->opts['id']) ? $item->opts['id'] : '';

            if ($own !== '' && !Text::validId($own)) {
                $out .= $this->note('BAD_ID', [$own]);
                $own = '';
            }

            if ($own !== '') {
                $ids[$i] = $this->unique($own);
            } else {
                $slug    = Text::slug(Text::plain($item->title));
                $ids[$i] = $this->unique($wrapId . '-' . ($slug !== '' ? $slug : 'panel-' . ($i + 1)));
            }
        }

        return $ids;
    }

    /**
     * Classes and inline style shared by accordions and tabs.
     *
     * @return array{0: string[], 1: string[], 2: bool, 3: bool}  classes, style parts, animation off, print off
     */
    private function wrapperBits(Container $c, string $look, string &$out): array
    {
        $o       = $c->opts;
        $classes = ['pf', 'pf-' . $c->type, 'pf-look-' . $look, 'pf-depth-' . $c->depth];

        if ($c->depth > 1) {
            $classes[] = 'pf-nested';
        }

        $dens = $this->choice($o['density'] ?? null, self::DENSITIES, (string) $this->d['density'], 'density', $out);
        $rnd  = $this->choice($o['round'] ?? null, self::ROUNDS, (string) $this->d['round'], 'round', $out);

        $iconDefault = (string) $this->d['icon'];

        if ($iconDefault === 'chevron' && $look === 'line') {
            $iconDefault = 'plus';
        }

        $icon = $this->choice($o['icon'] ?? null, self::ICONS, $iconDefault, 'icon', $out);

        $classes[] = 'pf-dens-' . $dens;
        $classes[] = 'pf-round-' . $rnd;
        $classes[] = 'pf-ico-' . $icon;

        if (isset($o['class']) && \is_string($o['class'])) {
            $extra = Text::classes($o['class']);

            if ($extra !== '') {
                $classes[] = $extra;
            }
        }

        $style  = ['--pf-depth:' . $c->depth];
        $accent = $this->accent($o['accent'] ?? null, $out);

        if ($accent !== '') {
            $style[]   = '--pf-accent:' . $accent;
            $classes[] = 'pf-has-accent';
        }

        return [
            $classes,
            $style,
            (isset($o['anim']) && $o['anim'] === 'off') || !$this->d['anim'],
            isset($o['print']) && $o['print'] === 'off',
        ];
    }

    private function accordion(Container $c, string $parentLook): string
    {
        $o   = $c->opts;
        $out = '';

        $this->usedWidgets = true;

        $this->checkOptions($c, $out);

        $look  = $this->resolveLook($c, $parentLook, $out);
        $level = $this->headingLevel($o);

        // Open one at a time, or several.
        $multi = isset($o['multi']) ? true : (isset($o['single']) ? false : $this->d['mode'] === 'multi');

        $wrapId = $this->wrapId($c, $out);
        $ids    = $this->panelIds($c, $wrapId, $out);
        $open   = $this->openSet($c, $ids, $multi, $out);

        [$classes, $style, $animOff, $printOff] = $this->wrapperBits($c, $look, $out);

        $attrs = ' id="' . Text::esc($wrapId) . '" class="' . Text::esc(implode(' ', $classes)) . '"'
            . ' data-pf="accordion"' . ($multi ? ' data-pf-multi="1"' : '')
            . ($animOff ? ' data-pf-anim="off"' : '')
            . ($printOff ? ' data-pf-print="off"' : '')
            . ' style="' . Text::esc(implode(';', $style)) . '"';

        if (isset($o['label']) && \is_string($o['label'])) {
            $label = mb_substr(Text::plain($o['label']), 0, 80);

            if ($label !== '') {
                $attrs .= ' role="group" aria-label="' . Text::esc($label) . '"';
            }
        }

        $html = $out . '<div' . $attrs . '>';
        $html .= $this->parts($c->pre, 'html', $look);

        $useRegion = \count($c->items) <= 6;

        foreach ($c->items as $i => $item) {
            $html .= $this->item($item, $ids[$i], $level, isset($open[$i]), $useRegion, $look);
        }

        return $html . '</div>';
    }

    private function item(Item $item, string $id, int $level, bool $isOpen, bool $region, string $look): string
    {
        $btn  = $id . '-btn';
        $title = $item->title !== '' ? $item->title : Text::esc('Untitled');

        $accent = $this->accent($item->opts['accent'] ?? null, $unused);
        $cls    = 'pf-item' . ($isOpen ? ' pf-open' : '');

        if (isset($item->opts['class']) && \is_string($item->opts['class'])) {
            $extra = Text::classes($item->opts['class']);
            $cls  .= $extra !== '' ? ' ' . $extra : '';
        }

        $html  = '<div class="' . Text::esc($cls) . '"' . ($accent !== '' ? ' style="--pf-accent:' . Text::esc($accent) . '"' : '') . '>';
        $html .= '<h' . $level . ' class="pf-head">'
            . '<button type="button" class="pf-btn" id="' . Text::esc($btn) . '" aria-expanded="' . ($isOpen ? 'true' : 'false') . '"'
            . ' aria-controls="' . Text::esc($id) . '">'
            . '<span class="pf-title">' . $title . '</span><span class="pf-icon" aria-hidden="true"></span></button></h' . $level . '>';
        $html .= '<div class="pf-body" id="' . Text::esc($id) . '"' . ($region ? ' role="region" aria-labelledby="' . Text::esc($btn) . '"' : '')
            . ($isOpen ? '' : ' hidden') . '><div class="pf-inner">'
            . $this->parts($item->parts, 'html', $look) . '</div></div>';

        return $html . '</div>';
    }

    /**
     * A tab set: a tab strip, then one pane per tab. Below the breakpoint the script
     * turns it into an accordion, a swipe row, a menu or a plain stack (data-pf-phone).
     */
    private function tabs(Container $c, string $parentLook): string
    {
        $o   = $c->opts;
        $out = '';

        $this->usedWidgets = true;

        $this->checkOptions($c, $out);

        $look  = $this->resolveLook($c, $parentLook, $out);
        $level = $this->headingLevel($o);

        $wrapId = $this->wrapId($c, $out);
        $ids    = $this->panelIds($c, $wrapId, $out);
        $open   = $this->openSet($c, $ids, false, $out);
        $active = $open ? (int) array_key_first($open) : 0;

        $pos    = $this->choice($o['pos'] ?? null, self::POSITIONS, 'top', 'pos', $out);
        $align  = $this->choice($o['align'] ?? null, self::ALIGNS, (string) $this->d['align'], 'align', $out);
        $phone  = $this->choice($o['phone'] ?? null, self::PHONES, (string) $this->d['phone'], 'phone', $out);
        $bp     = $this->breakpoint($o['bp'] ?? null, $out);
        $manual = isset($o['manual']) && $o['manual'] !== false;

        [$classes, $style, $animOff, $printOff] = $this->wrapperBits($c, $look, $out);

        $classes[] = 'pf-pos-' . $pos;
        $classes[] = 'pf-align-' . $align;

        $menu = (string) $this->d['menu_label'];

        if (isset($o['label']) && \is_string($o['label'])) {
            $menu = mb_substr(Text::plain($o['label']), 0, 80) ?: $menu;
        }

        $attrs = ' id="' . Text::esc($wrapId) . '" class="' . Text::esc(implode(' ', $classes)) . '"'
            . ' data-pf="tabs" data-pf-phone="' . $phone . '" data-pf-bp="' . $bp . '" data-pf-h="' . $level . '"'
            . ' data-pf-menu-label="' . Text::esc($menu) . '"'
            . ($manual ? ' data-pf-manual="1"' : '')
            . ($animOff ? ' data-pf-anim="off"' : '')
            . ($printOff ? ' data-pf-print="off"' : '')
            . ' style="' . Text::esc(implode(';', $style)) . '"';

        $listLabel = '';

        if (isset($o['label']) && \is_string($o['label'])) {
            $label = mb_substr(Text::plain($o['label']), 0, 80);

            if ($label !== '') {
                $listLabel = ' aria-label="' . Text::esc($label) . '"';
            }
        }

        $html = $out . '<div' . $attrs . '>';
        $html .= $this->parts($c->pre, 'html', $look);
        $html .= '<div class="pf-nav" role="tablist" aria-orientation="' . ($pos === 'top' ? 'horizontal' : 'vertical') . '"' . $listLabel . '>';

        $panes = '';

        foreach ($c->items as $i => $item) {
            $id     = $ids[$i];
            $isOn   = $i === $active;
            $title  = $item->title !== '' ? $item->title : Text::esc('Untitled');
            $accent = $this->accent($item->opts['accent'] ?? null, $unused);
            $extra  = '';

            if (isset($item->opts['class']) && \is_string($item->opts['class'])) {
                $extra = Text::classes($item->opts['class']);
            }

            $st = $accent !== '' ? ' style="--pf-accent:' . Text::esc($accent) . '"' : '';

            $html .= '<button type="button" role="tab" class="pf-tab' . ($isOn ? ' pf-active' : '') . ($extra !== '' ? ' ' . Text::esc($extra) : '') . '"'
                . ' id="' . Text::esc($id) . '-btn" aria-selected="' . ($isOn ? 'true' : 'false') . '" aria-controls="' . Text::esc($id) . '"'
                . ' tabindex="' . ($isOn ? '0' : '-1') . '"' . $st . '>'
                . '<span class="pf-title">' . $title . '</span><span class="pf-icon" aria-hidden="true"></span></button>';

            $panes .= '<div class="pf-pane' . ($isOn ? ' pf-active' : '') . ($extra !== '' ? ' ' . Text::esc($extra) : '') . '" id="' . Text::esc($id) . '"'
                . ' role="tabpanel" aria-labelledby="' . Text::esc($id) . '-btn"' . ($isOn ? '' : ' hidden') . $st . '>'
                . '<h' . $level . ' class="pf-pane-title">' . $title . '</h' . $level . '>'
                . '<div class="pf-inner">' . $this->parts($item->parts, 'html', $look) . '</div></div>';
        }

        return $html . '</div><div class="pf-panes">' . $panes . '</div></div>';
    }

    /** The phone breakpoint in pixels: the tag's, else the default. */
    private function breakpoint($value, string &$out): int
    {
        $d = (int) $this->d['bp'];

        if ($d < 320 || $d > 1920) {
            $d = 768;
        }

        if ($value === null) {
            return $d;
        }

        if (\is_string($value) && ctype_digit($value) && (int) $value >= 320 && (int) $value <= 1920) {
            return (int) $value;
        }

        $out .= $this->note('BAD_VALUE', ['bp', \is_string($value) ? $value : '']);

        return $d;
    }

    /**
     * Which panels start open: a set of item indexes.
     *
     * @param  string[]  $ids
     * @return array<int, true>
     */
    private function openSet(Container $c, array $ids, bool $multi, string &$out): array
    {
        $open = [];
        $n    = \count($c->items);
        $want = $c->opts['open'] ?? null;

        if ($want === 'all') {
            for ($i = 0; $i < $n; $i++) {
                $open[$i] = true;
            }
        } elseif (\is_string($want) && $want !== 'none' && $want !== '') {
            if (ctype_digit($want)) {
                $k = (int) $want - 1;

                if ($k >= 0 && $k < $n) {
                    $open[$k] = true;
                } else {
                    $out .= $this->note('BAD_OPEN', [$want]);
                }
            } else {
                $k = array_search($want, $ids, true);

                if ($k === false) {
                    // An id the author gave without the block prefix.
                    foreach ($c->items as $i => $item) {
                        if (isset($item->opts['id']) && $item->opts['id'] === $want) {
                            $k = $i;
                        }
                    }
                }

                if ($k === false) {
                    $out .= $this->note('BAD_OPEN', [$want]);
                } else {
                    $open[(int) $k] = true;
                }
            }
        }

        foreach ($c->items as $i => $item) {
            if (isset($item->opts['open']) && $item->opts['open'] !== false) {
                $open[$i] = true;
            }
        }

        if (!$multi && \count($open) > 1) {
            ksort($open);
            $first = array_key_first($open);
            $open  = [$first => true];
            $out  .= $this->note('OPEN_SINGLE', []);
        }

        return $open;
    }

    private function headingLevel(array $o): int
    {
        $h = $o['h'] ?? null;

        if (\is_string($h) && preg_match('/^[2-6]$/', $h)) {
            return (int) $h;
        }

        $d = (int) $this->d['heading'];

        return $d >= 2 && $d <= 6 ? $d : 3;
    }

    /** @param array<int, string> $allowed */
    private function choice($value, array $allowed, string $default, string $option, string &$out): string
    {
        if ($value === null) {
            return \in_array($default, $allowed, true) ? $default : $allowed[0];
        }

        if (\is_string($value) && \in_array(strtolower($value), $allowed, true)) {
            return strtolower($value);
        }

        // icon=fa-... and icon=img:... arrive in 0.8.
        if ($option === 'icon' && \is_string($value) && (strncmp($value, 'fa', 2) === 0 || strncmp($value, 'img:', 4) === 0)) {
            $out .= $this->note('NOT_YET', ['icon=' . $value]);
        } else {
            $out .= $this->note('BAD_VALUE', [$option, \is_string($value) ? $value : '']);
        }

        return \in_array($default, $allowed, true) ? $default : $allowed[0];
    }

    /** A CSS color for --pf-accent, or '' (nothing set or rejected). */
    private function accent($value, ?string &$out): string
    {
        if ($value === null) {
            return '';
        }

        $css = self::accentCss(\is_string($value) ? $value : '');

        if ($css === '' && $out !== null) {
            $out .= $this->note('BAD_ACCENT', [\is_string($value) ? strtolower(trim($value)) : '']);
        }

        return $css;
    }

    /** Accent value to CSS: #rgb, #rrggbb, a CFD color name or a Bootstrap color name. '' if it isn't one. */
    public static function accentCss(string $value): string
    {
        $v = strtolower(trim($value));

        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $v)) {
            return $v;
        }

        if (isset(self::CFD_COLORS[$v])) {
            return self::CFD_COLORS[$v];
        }

        if (isset(self::BS_COLORS[$v])) {
            return 'var(--bs-' . $v . ',' . self::BS_COLORS[$v] . ')';
        }

        return '';
    }

    private function unique(string $id): string
    {
        $base = $id;
        $n    = 2;

        while (isset($this->ids[$id])) {
            $id = $base . '-' . $n++;
        }

        $this->ids[$id] = true;

        return $id;
    }

    /** Editor note badge, or '' when the formatter hides it. */
    public function note(string $code, array $args): string
    {
        return $this->noteFormatter ? (string) ($this->noteFormatter)($code, $args) : '';
    }
}
