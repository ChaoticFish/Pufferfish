<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.1.0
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
 *  - html:  the interactive widgets (0.1: accordions; tabs print as plain sections until 0.2)
 *  - plain: headings plus text, no widgets (Smart Search indexer, feeds, JSON, raw)
 */
final class Renderer
{
    /** Looks that exist in this version. */
    public const LOOKS = ['boxed', 'simple', 'line'];

    /** Looks on the roadmap that are not built yet. */
    private const LOOKS_LATER = ['cards', 'pills', 'chaos', 'dark', 'bare'];

    private const ICONS = ['chevron', 'plus', 'caret', 'none'];

    private const DENSITIES = ['compact', 'cozy', 'roomy'];

    private const ROUNDS = ['none', 'sm', 'md', 'pill'];

    /** Options that are understood and used in this version. */
    private const KNOWN = ['multi', 'single', 'open', 'h', 'class', 'accent', 'density', 'round', 'anim', 'print', 'label', 'id', 'icon'];

    /** Options on the roadmap that later versions will use; accepted now, ignored with a note. */
    private const LATER = [
        'remember', 'noremember', 'controls', 'nocontrols', 'hash', 'nohash', 'phone', 'bp', 'pos', 'align',
        'manual', 'numbered', 'copylink', 'iconpos', 'search', 'wayfin', 'from', 'fields', 'order', 'limit',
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
     * @param array<string, mixed> $defaults look, density, round, heading, mode, anim, icon, print_open
     */
    public function __construct(array $defaults, ?callable $noteFormatter = null)
    {
        $this->d = $defaults + [
            'look'       => 'boxed',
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

            if ($mode === 'plain' || $p->type === 'tabs') {
                $out .= $this->sections($p, $mode, $parentLook);
            } else {
                $out .= $this->accordion($p, $parentLook);
            }
        }

        return $out;
    }

    /** Headings plus text, no widget: the indexer, feeds, and (until 0.2) tabs. */
    private function sections(Container $c, string $mode, string $parentLook): string
    {
        $out = '';

        if ($mode === 'html') {
            $out .= $this->note('TABS_LATER', []);
        }

        $out .= $this->parts($c->pre, $mode, $parentLook);

        $level = $this->headingLevel($c->opts);

        foreach ($c->items as $item) {
            $title = $item->title !== '' ? $item->title : Text::esc('Untitled');
            $out  .= '<h' . $level . '>' . $title . '</h' . $level . '>' . $this->parts($item->parts, $mode, $parentLook);
        }

        return $out;
    }

    private function accordion(Container $c, string $parentLook): string
    {
        $o   = $c->opts;
        $out = '';

        $this->usedWidgets = true;

        // Options: check, report, ignore what isn't used yet.
        foreach (array_keys($o) as $k) {
            if (\in_array($k, self::KNOWN, true)) {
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

        // Look: the tag's, else the parent's, else the default.
        $look = $c->style !== '' ? $c->style : ($parentLook !== '' ? $parentLook : (string) $this->d['look']);

        if (\in_array($look, self::LOOKS_LATER, true)) {
            $out .= $this->note('LOOK_LATER', [$look]);
            $look = (string) $this->d['look'];
        } elseif (!\in_array($look, self::LOOKS, true)) {
            $out .= $this->note('BAD_STYLE', [$look]);
            $look = (string) $this->d['look'];
        }

        if (!\in_array($look, self::LOOKS, true)) {
            $look = 'boxed';
        }

        $level = $this->headingLevel($o);

        // Open one at a time, or several.
        $multi = isset($o['multi']) ? true : (isset($o['single']) ? false : $this->d['mode'] === 'multi');

        // The block's id: its name, or a counter.
        $wrapId = $c->name !== '' ? $this->unique($c->name) : $this->unique('pf' . (++$this->counter));

        if ($c->name !== '' && $wrapId !== $c->name) {
            $out .= $this->note('DUP_NAME', [$c->name]);
        }

        // Panel ids and who starts open.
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

        $open = $this->openSet($c, $ids, $multi, $out);

        $classes = ['pf', 'pf-accordion', 'pf-look-' . $look, 'pf-depth-' . $c->depth];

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

        $animOff = (isset($o['anim']) && $o['anim'] === 'off') || !$this->d['anim'];
        $printOff = isset($o['print']) && $o['print'] === 'off';

        if (isset($o['class']) && \is_string($o['class'])) {
            $extra = Text::classes($o['class']);

            if ($extra !== '') {
                $classes[] = $extra;
            }
        }

        $style = ['--pf-depth:' . $c->depth];
        $accent = $this->accent($o['accent'] ?? null, $out);

        if ($accent !== '') {
            $style[] = '--pf-accent:' . $accent;
        }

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
