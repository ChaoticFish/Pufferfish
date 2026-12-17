<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Render;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Container;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Item;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\ArticleSource;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\Fields;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * Turns the parser's tree into HTML.
 *
 * Tips ({tip word|text}) are replaced in every piece of text, inside blocks or not (see TipsTrait).
 *
 * Modes:
 *  - html:  the interactive widgets (accordions and tabs)
 *  - plain: headings plus text, no widgets (Smart Search indexer, feeds, JSON, raw)
 */
final class Renderer
{
    use TipsTrait;
    use FaqTrait;

    /** Looks that exist in this version. */
    public const LOOKS = ['boxed', 'simple', 'line', 'cards', 'pills', 'cleanchaos', 'appropriatechaos', 'dark', 'bare'];

    /** Old names that still work (saved settings, tags already in articles): the look they became. */
    public const LOOK_ALIASES = ['chaos' => 'cleanchaos', 'chaotic' => 'cleanchaos'];

    /** The look a name stands for, in lower case; names this version doesn't know come back unchanged. */
    public static function lookName(string $name): string
    {
        $name = strtolower(trim($name));

        return self::LOOK_ALIASES[$name] ?? $name;
    }

    private const ICONS = ['chevron', 'plus', 'caret', 'fish', 'none'];

    private const ICON_POSITIONS = ['start', 'end'];

    private const DENSITIES = ['compact', 'cozy', 'roomy'];

    private const ROUNDS = ['none', 'sm', 'md', 'pill'];

    private const ALIGNS = ['start', 'center', 'end', 'fill', 'justify'];

    private const POSITIONS = ['top', 'start', 'end'];

    private const PHONES = ['accordion', 'scroll', 'menu', 'stack'];

    /** Options every block understands. */
    private const COMMON = [
        'open', 'h', 'class', 'accent', 'density', 'round', 'anim', 'print', 'label', 'id', 'icon', 'iconopen', 'iconpos',
        'rotate', 'norotate', 'offset', 'slidespeed', 'fadespeed', 'pause', 'nopause',
        'remember', 'noremember', 'hash', 'nohash', 'numbered', 'nonumbered', 'search', 'nosearch', 'wayfin',
        'from', 'fields', 'order', 'limit', 'fx',
    ];

    /** Options only an accordion uses. */
    private const ONLY_ACCORDION = ['multi', 'single', 'controls', 'nocontrols', 'copylink', 'nocopylink', 'schema'];

    /** Options only tabs use. */
    private const ONLY_TABS = ['pos', 'align', 'manual', 'phone', 'bp'];

    /** Options on the roadmap that later versions will use; accepted now, ignored with a note. */
    private const LATER = [
        'disabled',
    ];

    /** Wayfin menu choices (tabs is for tab sets only). */
    private const WAYFIN = ['on', 'group', 'off', 'tabs'];

    /** Longest panel badge, in characters. */
    private const BADGE_MAX = 24;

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

    /** True once an accordion or tab set (not just a tip) has been drawn: the fun-effects script is only for those. */
    public bool $usedBlocks = false;

    /** True once a block asked for FontAwesome icons, so the plugin can load the font. */
    public bool $usedFa = false;

    /** @var array<string, string> style declarations waiting for the style block (style block mode) */
    private array $sheet = [];

    /** @var array<string, true> ids handed out so far on this page */
    private array $ids = [];

    private int $counter = 0;

    /** @var array<string, string|bool> */
    private array $d;

    /** @var callable|null  fn(string $code, array $args): string, returns badge HTML (or '' for visitors) */
    private $noteFormatter;

    /** @var array<string, true> option names already reported as "later" */
    private array $laterSeen = [];

    private ?ArticleSource $source = null;

    /** Where articles come from for from= (none: the tags are noted and left empty). */
    public function setSource(?ArticleSource $source): void
    {
        $this->source = $source;
    }

    /**
     * @param array<string, mixed> $defaults look, tabs_look, density, round, heading, mode, anim, tabs_anim, icon, phone, bp, align,
     *                                       menu_label, remember, remember_days, controls, hash, copylink, numbered, and the strings
     *                                       controls_open, controls_close, said_open, said_closed, link_label, link_copied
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
            'anim'          => 'slide',
            'tabs_anim'     => 'snap',
            'icon'          => 'chevron',
            'iconpos'       => 'end',
            'rotate'        => true,
            'fa_closed'     => '',
            'fa_open'       => '',
            'img_closed'    => '',
            'img_open'      => '',
            'media_base'    => '/',
            'offset'        => 0,
            'style_mode'    => 'attr',
            'pause_media'   => true,
            'faq_markup'    => false,
            'fx'            => true,
            'fx_off'        => [],
            'source_fields' => '',
            'print_open'    => true,
            'remember'      => false,
            'remember_days' => 30,
            'controls'      => false,
            'hash'          => false,
            'copylink'      => false,
            'numbered'      => false,
            'find'           => true,
            'highlight'      => true,
            'highlight_mode' => 'first',
            'expand'         => false,
            'controls_open'  => 'Open all',
            'controls_close' => 'Close all',
            'said_open'      => 'All sections opened',
            'said_closed'    => 'All sections closed',
            'link_label'     => 'Copy link to %s',
            'link_copied'    => 'Link copied',
            'wayfin'         => 'on',
            'wayfin_label'   => 'Sections',
            'tip_look'       => 'boxed',
            'tip_pos'        => 'top',
        ];

        // Older settings stored the slide animation as on or off.
        if (\is_bool($this->d['anim']) || $this->d['anim'] === 1 || $this->d['anim'] === 0 || $this->d['anim'] === '1' || $this->d['anim'] === '0') {
            $this->d['anim'] = $this->d['anim'] ? 'slide' : 'snap';
        }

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
                $out .= $this->tips($p, $mode);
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

        // Articles pulled in are left out of the index and of feeds: their access can't be judged there.
        $c = $this->withoutSources($c);

        foreach ($c->items as $item) {
            $title = $item->title !== '' ? $item->title : Text::esc('Untitled');
            $out  .= '<h' . $level . '>' . $title . '</h' . $level . '>' . $this->parts($item->parts, $mode, $parentLook);
        }

        return $out;
    }

    /**
     * Panels from articles: the whole block's from= list, and any panel's own from=. Returns a copy with real panels.
     * A panel the visitor may not see is left out (editors get a note). The article text is already HTML and is not parsed for tags.
     */
    private function expand(Container $c, string &$out): Container
    {
        $whole = isset($c->opts['from']) && \is_string($c->opts['from']) ? $c->opts['from'] : null;
        $own   = false;

        foreach ($c->items as $item) {
            if (isset($item->opts['from'])) {
                $own = true;
                break;
            }
        }

        if (isset($c->opts['from']) && $whole === null) {
            $out .= $this->note('BAD_VALUE', ['from', '']);
        }

        if ($whole === null && !$own) {
            return $c;
        }

        $n        = clone $c;
        $n->items = [];

        $defaults = $this->fieldList($c->opts['fields'] ?? null, $this->defaultFields(), $out);

        if ($whole !== null) {
            foreach ($this->wholeRefs($c, $whole, $out) as $ref) {
                $it = $this->pull($ref, $defaults, null, $out);

                if ($it !== null) {
                    $n->items[] = $it;
                }
            }
        }

        foreach ($c->items as $item) {
            if (!isset($item->opts['from'])) {
                $n->items[] = $item;
                continue;
            }

            $v   = \is_string($item->opts['from']) ? Fields::parseOne($item->opts['from']) : null;

            if ($v === null) {
                $out .= $this->note('FROM_BAD', [\is_string($item->opts['from']) ? $item->opts['from'] : '']);
                continue;
            }

            $fields = $v['fields'] !== '' ? $this->fieldList($v['fields'], $defaults, $out) : $defaults;
            $it     = $this->pull($v['ref'], $fields, $item, $out);

            if ($it !== null) {
                $n->items[] = $it;
            }
        }

        return $n;
    }

    /** The references a whole block pulls: its list, with categories expanded (duplicates dropped, capped). */
    private function wholeRefs(Container $c, string $value, string &$out): array
    {
        $list = Fields::parseList($value);

        foreach ($list['bad'] as $b) {
            $out .= $this->note('FROM_BAD', [$b]);
        }

        $refs = [];

        foreach ($list['refs'] as $r) {
            if (strncmp($r, 'cat:', 4) !== 0) {
                $refs[] = $r;
                continue;
            }

            if ($this->source === null) {
                $out .= $this->note('NO_SOURCE', []);
                continue;
            }

            $order = $this->choice($c->opts['order'] ?? null, ['ordering', 'date', 'title'], 'ordering', 'order', $out);
            $limit = isset($c->opts['limit']) && \is_string($c->opts['limit']) && ctype_digit($c->opts['limit']) ? (int) $c->opts['limit'] : 20;
            $res   = $this->source->category(substr($r, 4), $order, max(1, min($limit, Fields::MAX_PANELS)));

            if ($res['note'] !== '') {
                $out .= $this->note($res['note'], $res['args']);
            }

            foreach ($res['refs'] as $x) {
                $refs[] = (string) $x;
            }
        }

        return \array_slice(array_values(array_unique($refs)), 0, Fields::MAX_PANELS);
    }

    /**
     * @param  mixed    $value    a fields= value
     * @param  string[] $default
     * @return string[]
     */
    /** The site's default fields for pulled articles (body when none are set or they don't parse). */
    private function defaultFields(): array
    {
        $v = trim((string) $this->d['source_fields']);

        if ($v === '') {
            return ['body'];
        }

        $p = Fields::parse($v);

        return $p['fields'] ?: ['body'];
    }

    private function fieldList($value, array $default, string &$out): array
    {
        if (!\is_string($value) || trim($value) === '') {
            return $default;
        }

        $p = Fields::parse($value);

        foreach ($p['bad'] as $b) {
            $out .= $this->note('FIELD_BAD', [$b]);
        }

        return $p['fields'] ?: $default;
    }

    /** One panel from one article, or null when nothing should show. */
    private function pull(string $ref, array $fields, ?Item $own, string &$out): ?Item
    {
        if ($this->source === null) {
            $out .= $this->note('NO_SOURCE', []);

            return null;
        }

        $r = $this->source->fetch($ref, $fields);

        if ($r['note'] !== '') {
            $out .= $this->note($r['note'], $r['args']);
        }

        if (!$r['ok']) {
            return null;
        }

        $it        = new Item();
        $it->opts  = $own !== null ? $own->opts : [];
        unset($it->opts['from']);
        $it->title = $own !== null && $own->title !== '' ? $own->title : Text::esc($r['title']);
        $it->parts = array_merge($r['html'] !== '' ? [$r['html']] : [], $own !== null ? $own->parts : []);

        if (!isset($it->opts['id']) && $r['alias'] !== '' && Text::validId($r['alias'])) {
            $it->opts['id'] = $r['alias'];
        }

        return $it;
    }

    /** The same block with the article panels taken out (no articles in the index or in feeds). */
    private function withoutSources(Container $c): Container
    {
        $n        = clone $c;
        $n->items = [];

        if (isset($c->opts['from'])) {
            return $n;
        }

        foreach ($c->items as $item) {
            if (!isset($item->opts['from'])) {
                $n->items[] = $item;
            }
        }

        return $n;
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
        $default = self::lookName((string) ($c->type === 'tabs' ? $this->d['tabs_look'] : $this->d['look']));

        if (!\in_array($default, self::LOOKS, true)) {
            $default = 'boxed';
        }

        $look = $c->style !== '' ? $c->style : ($parentLook !== '' ? $parentLook : $default);
        $look = self::lookName($look);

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
     * @return array{classes: string[], style: string[], data: string, icon: string}  classes, style parts, the data attributes and the icon span
     *         for the effect, print, remember and hash
     */
    private function wrapperBits(Container $c, string $look, string &$out): array
    {
        $o       = $c->opts;
        $classes = ['pf', 'pf-' . $c->type, 'pf-look-' . $look, 'pf-depth-' . $c->depth];

        // The old class name stays on Clean Chaos, so a site's own CSS that used .pf-look-chaos keeps matching.
        if ($look === 'cleanchaos') {
            $classes[] = 'pf-look-chaos';
        }

        if ($c->depth > 1) {
            $classes[] = 'pf-nested';
        }

        $dens = $this->choice($o['density'] ?? null, self::DENSITIES, (string) $this->d['density'], 'density', $out);
        $rnd  = $this->choice($o['round'] ?? null, self::ROUNDS, (string) $this->d['round'], 'round', $out);

        $ico = $this->iconBits($o, $look, $out);

        $classes[] = 'pf-dens-' . $dens;
        $classes[] = 'pf-round-' . $rnd;
        $classes = array_merge($classes, $ico['classes']);

        if (isset($o['class']) && \is_string($o['class'])) {
            $extra = Text::classes($o['class']);

            if ($extra !== '') {
                $classes[] = $extra;
            }
        }

        $style  = array_merge(['--pf-depth:' . $c->depth], $ico['style']);
        $offset = $this->offset($o['offset'] ?? null, $out);

        if ($offset !== '') {
            $style[] = '--pf-offset:' . $offset;
        }

        // The class is what turns the offset on, so a block without one leaves a template's own scroll margin alone.
        if ($offset !== '' || (int) ($this->d['offset'] ?? 0) > 0) {
            $classes[] = 'pf-offs';
        }
        foreach (['slidespeed' => '--pf-slide', 'fadespeed' => '--pf-fade'] as $key => $prop) {
            $ms = $this->speed($o[$key] ?? null, $key, $out);

            if ($ms !== '') {
                $style[] = $prop . ':' . $ms;
            }
        }

        $accent = $this->accent($o['accent'] ?? null, $out);

        if ($accent !== '') {
            $style[]   = '--pf-accent:' . $accent;
            $classes[] = 'pf-has-accent';
        }

        if ($this->flag($o, 'numbered', (bool) $this->d['numbered'], $out)) {
            $classes[] = 'pf-numbered';
        }

        $data = ' data-pf-anim="' . $this->effect($o['anim'] ?? null, $c->type, $out) . '"';

        if (isset($o['print']) && $o['print'] === 'off') {
            $data .= ' data-pf-print="off"';
        }

        if ($this->flag($o, 'remember', (bool) $this->d['remember'], $out)) {
            $days  = (int) $this->d['remember_days'];
            $data .= ' data-pf-remember="' . ($days >= 1 && $days <= 365 ? $days : 30) . '"';
        }

        if ($this->flag($o, 'hash', (bool) $this->d['hash'], $out)) {
            $data .= ' data-pf-hash="1"';
        }

        if (!$this->flag($o, 'pause', (bool) $this->d['pause_media'], $out)) {
            $data .= ' data-pf-nopause="1"';
        }

        // Fun effects: the whole block off with fx=off, or single effects off from the site settings.
        if (isset($o['fx'])) {
            if (\is_string($o['fx']) && strtolower($o['fx']) === 'off') {
                $data .= ' data-pf-fx="off"';
            } elseif (!\is_string($o['fx']) || !\in_array(strtolower($o['fx']), ['on'], true)) {
                $out .= $this->note('BAD_VALUE', ['fx', \is_string($o['fx']) ? $o['fx'] : '']);
            }
        }

        if ($this->d['fx'] && (array) $this->d['fx_off'] !== [] && !str_contains($data, 'data-pf-fx="off"')) {
            $data .= ' data-pf-fx-off="' . Text::esc(implode(' ', (array) $this->d['fx_off'])) . '"';
        }

        // Search: closed panels findable by the browser, and opened by Smart Search's highlight terms.
        if ($this->flag($o, 'search', true, $out)) {
            if ($this->d['find']) {
                $data .= ' data-pf-find="1"';

                if ($c->type === 'accordion' && $this->d['expand']) {
                    $data .= ' data-pf-expand="1"';
                }
            }

            if ($this->d['highlight']) {
                $data .= ' data-pf-highlight="' . ($this->d['highlight_mode'] === 'all' ? 'all' : 'first') . '"';
            }
        }

        return ['classes' => $classes, 'style' => $style, 'data' => $data, 'icon' => $ico['html']];
    }

    /**
     * Icon set, custom icon, position and rotation for one block.
     *
     * `icon=` takes a built-in name, FontAwesome classes (`icon="fa-solid fa-star"`) or `img:images/path.svg`;
     * `iconopen=` is the optional open-state twin (FontAwesome or image, same kind as `icon=`).
     * The site default may name FontAwesome (`fa`) or an image (`image`) with the values from settings.
     *
     * @param array<string, mixed> $o
     * @return array{classes: string[], style: string[], html: string}
     */
    private function iconBits(array $o, string $look, string &$out): array
    {
        $default = (string) $this->d['icon'];
        $closed  = $o['icon'] ?? null;
        $open    = $o['iconopen'] ?? null;

        if ($closed === null) {
            if ($default === 'fa' && trim((string) $this->d['fa_closed']) !== '') {
                $closed = (string) $this->d['fa_closed'];
                $open ??= trim((string) $this->d['fa_open']) !== '' ? (string) $this->d['fa_open'] : null;
            } elseif ($default === 'image' && trim((string) $this->d['img_closed']) !== '') {
                $closed = 'img:' . ltrim(explode('#', (string) $this->d['img_closed'])[0], '/');
                $open ??= trim((string) $this->d['img_open']) !== '' ? 'img:' . ltrim(explode('#', (string) $this->d['img_open'])[0], '/') : null;
            }
        }

        $set = \in_array($default, self::ICONS, true) ? $default : 'chevron';

        if ($set === 'chevron' && $look === 'line') {
            $set = 'plus';
        }

        $classes = [];
        $style   = [];
        $html    = '<span class="pf-icon" aria-hidden="true"></span>';

        $custom = null;

        if (\is_string($closed) && \in_array(strtolower($closed), self::ICONS, true)) {
            $set = strtolower($closed);
        } elseif (\is_string($closed)) {
            $custom = $this->customIcon($closed);

            if ($custom === null) {
                $out .= $this->note('BAD_VALUE', ['icon', $closed]);
            }
        } elseif ($closed !== null) {
            $out .= $this->note('BAD_VALUE', ['icon', '']);
        }

        $second = null;

        if ($custom !== null && \is_string($open)) {
            $second = $this->customIcon($open);

            if ($second === null || $second['type'] !== $custom['type']) {
                $out .= $this->note('BAD_VALUE', ['iconopen', $open]);
                $second = null;
            }
        } elseif ($custom === null && $open !== null) {
            $out .= $this->note('BAD_VALUE', ['iconopen', \is_string($open) ? $open : '']);
        }

        if ($custom === null) {
            $classes[] = 'pf-ico-' . $set;
        } elseif ($custom['type'] === 'fa') {
            $this->usedFa = true;
            $classes[]    = 'pf-ico-fa';
            $html         = '<span class="pf-icon" aria-hidden="true"><i class="' . Text::esc($custom['value']) . ' pf-ic-c"></i>';

            if ($second !== null) {
                $classes[] = 'pf-ico-two';
                $html     .= '<i class="' . Text::esc($second['value']) . ' pf-ic-o"></i>';
            }

            $html .= '</span>';
        } else {
            // No quotes inside url(): the value sits in a style attribute, where a quote becomes &quot; and any script that
            // rewrites url() values in the page output can mangle it. The path is encoded, so it needs none.
            $classes[] = 'pf-ico-img';
            $style[]   = '--pf-img-c:url(' . $custom['value'] . ')';
            $svg       = $custom['svg'];

            if ($second !== null) {
                $classes[] = 'pf-ico-two';
                $style[]   = '--pf-img-o:url(' . $second['value'] . ')';
                $svg       = $svg && $second['svg'];
            }

            if ($svg) {
                $classes[] = 'pf-ico-mask';
            }
        }

        if ($this->choice($o['iconpos'] ?? null, self::ICON_POSITIONS, (string) $this->d['iconpos'], 'iconpos', $out) === 'start') {
            $classes[] = 'pf-icopos-start';
        }

        if (!$this->flag($o, 'rotate', (bool) $this->d['rotate'], $out)) {
            $classes[] = 'pf-norot';
        }

        return ['classes' => $classes, 'style' => $style, 'html' => $html];
    }

    /**
     * A custom icon value: FontAwesome classes, or `img:images/...` pointing into the media folder.
     *
     * @return array{type: string, value: string, svg: bool}|null  null when the value is not allowed
     */
    private function customIcon(string $v): ?array
    {
        $v = trim($v);

        if (strncasecmp($v, 'img:', 4) === 0) {
            $path = trim(explode('?', explode('#', substr($v, 4))[0])[0]);

            if (!preg_match('~^images/[A-Za-z0-9_ ./-]+\.(svg|png|webp|jpe?g|gif|avif)$~i', $path) || strpos($path, '..') !== false) {
                return null;
            }

            $url = (string) $this->d['media_base'] . implode('/', array_map('rawurlencode', explode('/', $path)));

            return ['type' => 'img', 'value' => $url, 'svg' => strtolower(substr($path, -4)) === '.svg'];
        }

        $v = strtolower(preg_replace('/\s+/', ' ', $v) ?? '');

        if (\strlen($v) > 80 || !preg_match('/^fa[a-z0-9-]*(?: [a-z0-9-]+)*$/', $v)) {
            return null;
        }

        return ['type' => 'fa', 'value' => $v, 'svg' => false];
    }

    /**
     * Where a style declaration goes. Normally an inline style attribute; with the style block mode (for a strict
     * Content-Security-Policy, which blocks inline style attributes) an attribute that a rule in one style block picks up.
     *
     * @param string|string[] $decls
     */
    protected function styleAttr($decls): string
    {
        $css = \is_array($decls) ? implode(';', $decls) : $decls;

        if ($css === '') {
            return '';
        }

        if (($this->d['style_mode'] ?? 'attr') !== 'sheet') {
            return ' style="' . Text::esc($css) . '"';
        }

        $key               = substr(md5($css), 0, 8);
        $this->sheet[$key] = $css;

        return ' data-pf-s="' . $key . '"';
    }

    /** The rules for every style declaration handed out in style block mode since the last call; '' otherwise. */
    public function styleSheet(): string
    {
        $out = '';

        foreach ($this->sheet as $key => $css) {
            $out .= '[data-pf-s="' . $key . '"]{' . $css . '}';
        }

        $this->sheet = [];

        return $out;
    }

    /** A reveal speed in milliseconds (0 to 2000) as a CSS time, or '' when none is set or it isn't allowed. */
    private function speed($value, string $name, string &$out): string
    {
        if ($value === null) {
            return '';
        }

        if (\is_string($value) && preg_match('/^\d{1,4}$/', $value) && (int) $value <= 2000) {
            return (int) $value . 'ms';
        }

        $out .= $this->note('BAD_VALUE', [$name, \is_string($value) ? $value : '']);

        return '';
    }

    /** A scroll offset in pixels (0 to 500) as a CSS length, or '' when none is set or it isn't allowed. */
    private function offset($value, string &$out): string
    {
        if ($value === null) {
            return '';
        }

        if (\is_string($value) && preg_match('/^\d{1,3}$/', $value) && (int) $value <= 500) {
            return (int) $value . 'px';
        }

        $out .= $this->note('BAD_VALUE', ['offset', \is_string($value) ? $value : '']);

        return '';
    }

    /**
     * A yes/no option: `name`, `name=on|off`, or `noname`; else the site default.
     *
     * @param array<string, mixed> $o
     */
    private function flag(array $o, string $name, bool $default, string &$out): bool
    {
        if (isset($o[$name])) {
            $v = $o[$name];

            if ($v === true) {
                return true;
            }

            $l = \is_string($v) ? strtolower($v) : '';

            if (\in_array($l, ['on', '1', 'yes', 'true'], true)) {
                return true;
            }

            if (\in_array($l, ['off', '0', 'no', 'false'], true)) {
                return false;
            }

            $out .= $this->note('BAD_VALUE', [$name, \is_string($v) ? $v : '']);
        }

        if (isset($o['no' . $name])) {
            return false;
        }

        return $default;
    }

    /** The reveal effect: slide, fade or snap (off means snap). Tabs have no slide. */
    private function effect($value, string $type, string &$out): string
    {
        $allowed = $type === 'tabs' ? ['fade', 'snap', 'sparkles'] : ['slide', 'fade', 'snap', 'sparkles'];
        $default = (string) ($type === 'tabs' ? $this->d['tabs_anim'] : $this->d['anim']);

        if (!\in_array($default, $allowed, true)) {
            $default = $type === 'tabs' ? 'snap' : 'slide';
        }

        if ($value === null) {
            return $default;
        }

        $v = \is_string($value) ? strtolower($value) : '';

        if ($v === 'off') {
            return 'snap';
        }

        if (\in_array($v, $allowed, true)) {
            return $v;
        }

        $out .= $this->note('BAD_VALUE', ['anim', \is_string($value) ? $value : '']);

        return $default;
    }

    /**
     * How this block shows in a Wayfin menu, as attributes for the wrapper: panel titles listed (on), under a group
     * label (group), left out (off), or for tab sets one item for the whole set (on, group) or one per tab (tabs).
     *
     * @return array{0: string, 1: bool}  the wrapper attributes, and whether each tab button is its own menu item
     */
    private function wayfin(Container $c, string &$out): array
    {
        $o    = $c->opts;
        $mode = $this->choice($o['wayfin'] ?? null, self::WAYFIN, (string) $this->d['wayfin'], 'wayfin', $out);

        if ($c->type === 'accordion') {
            if ($mode === 'tabs') {
                $out .= $this->note('NOT_FOR_TYPE', ['wayfin=tabs', $c->type]);
                $mode = 'on';
            }

            if ($mode === 'off') {
                return [' data-wayfin-ignore', false];
            }

            return [$mode === 'group' ? ' data-wayfin-separator="' . Text::esc($this->wayfinLabel($c)) . '"' : '', false];
        }

        if ($mode === 'off') {
            return [' data-wayfin-ignore', false];
        }

        // Tab buttons are not headings and share one height, so the set is one item (headings inside stay out of the menu).
        if ($mode === 'tabs') {
            return [' data-wayfin-ignore', true];
        }

        return [' data-wayfin-heed="' . Text::esc($this->wayfinLabel($c)) . '" data-wayfin-ignore', false];
    }

    /** The menu label for a block: its label=, else its name, else the site default. */
    private function wayfinLabel(Container $c): string
    {
        $l = isset($c->opts['label']) && \is_string($c->opts['label']) ? trim(mb_substr(Text::plain($c->opts['label']), 0, 80)) : '';

        if ($l === '' && $c->name !== '') {
            $l = ucfirst(trim(str_replace(['-', '_'], ' ', $c->name)));
        }

        return $l !== '' ? $l : (string) $this->d['wayfin_label'];
    }

    /** A panel's badge text, or '' . */
    private function badge(Item $item): string
    {
        $v = $item->opts['badge'] ?? null;

        if (!\is_string($v)) {
            return '';
        }

        $t = trim(mb_substr(Text::plain($v), 0, self::BADGE_MAX));

        return $t !== '' ? '<span class="pf-badge">' . Text::esc($t) . '</span>' : '';
    }

    /** The Open all / Close all bar. Shown by the script; without it the bar stays hidden. */
    private function controls(): string
    {
        return '<div class="pf-controls" hidden data-pf-said-open="' . Text::esc((string) $this->d['said_open']) . '"'
            . ' data-pf-said-closed="' . Text::esc((string) $this->d['said_closed']) . '">'
            . '<button type="button" class="pf-ctl" data-pf-ctl="open">' . Text::esc((string) $this->d['controls_open']) . '</button>'
            . '<button type="button" class="pf-ctl" data-pf-ctl="close">' . Text::esc((string) $this->d['controls_close']) . '</button>'
            . '<span class="pf-live" role="status"></span></div>';
    }

    private function accordion(Container $c, string $parentLook): string
    {
        $o   = $c->opts;
        $out = '';

        $this->usedWidgets = true;
        $this->usedBlocks  = true;

        $this->checkOptions($c, $out);

        $c = $this->expand($c, $out);

        if ($c->items === [] && isset($c->opts['from'])) {
            return $out;
        }

        $look  = $this->resolveLook($c, $parentLook, $out);
        $level = $this->headingLevel($o);

        // Open one at a time, or several.
        $multi = isset($o['multi']) ? true : (isset($o['single']) ? false : $this->d['mode'] === 'multi');

        $wrapId = $this->wrapId($c, $out);
        $ids    = $this->panelIds($c, $wrapId, $out);
        $open   = $this->openSet($c, $ids, $multi, $out);

        $bits   = $this->wrapperBits($c, $look, $out);
        $wayfin = $this->wayfin($c, $out);

        $controlsOn = $this->flag($o, 'controls', (bool) $this->d['controls'], $out);
        $linkOn     = $this->flag($o, 'copylink', (bool) $this->d['copylink'], $out);

        if ($controlsOn && !$multi) {
            // Open all makes no sense one panel at a time. Only a tag that asked for it gets a note.
            if (isset($o['controls'])) {
                $out .= $this->note('CONTROLS_SINGLE', []);
            }

            $controlsOn = false;
        }

        $attrs = ' id="' . Text::esc($wrapId) . '" class="' . Text::esc(implode(' ', $bits['classes'])) . '"'
            . ' data-pf="accordion"' . ($multi ? ' data-pf-multi="1"' : '')
            . $bits['data'] . $wayfin[0]
            . ($linkOn ? ' data-pf-copylink="1" data-pf-link-label="' . Text::esc((string) $this->d['link_label']) . '" data-pf-link-copied="' . Text::esc((string) $this->d['link_copied']) . '"' : '')
            . $this->styleAttr($bits['style']);

        if (isset($o['label']) && \is_string($o['label'])) {
            $label = mb_substr(Text::plain($o['label']), 0, 80);

            if ($label !== '') {
                $attrs .= ' role="group" aria-label="' . Text::esc($label) . '"';
            }
        }

        $html = $out . '<div' . $attrs . '>';
        $html .= $this->parts($c->pre, 'html', $look);
        $html .= $controlsOn ? $this->controls() : '';

        $faqNotes  = '';
        $useRegion = \count($c->items) <= 6;

        foreach ($c->items as $i => $item) {
            $html .= $this->item($item, $ids[$i], $level, isset($open[$i]), $useRegion, $look, $bits['icon']);
        }

        return $html . '</div>' . $this->faq($c, $look, $faqNotes) . $faqNotes;
    }

    private function item(Item $item, string $id, int $level, bool $isOpen, bool $region, string $look, string $icon): string
    {
        $btn  = $id . '-btn';
        $title = $item->title !== '' ? $item->title : Text::esc('Untitled');

        $accent = $this->accent($item->opts['accent'] ?? null, $unused);
        $cls    = 'pf-item' . ($isOpen ? ' pf-open' : '');

        if (isset($item->opts['class']) && \is_string($item->opts['class'])) {
            $extra = Text::classes($item->opts['class']);
            $cls  .= $extra !== '' ? ' ' . $extra : '';
        }

        $html  = '<div class="' . Text::esc($cls) . '"' . ($accent !== '' ? $this->styleAttr('--pf-accent:' . $accent) : '') . '>';
        $html .= '<h' . $level . ' class="pf-head">'
            . '<button type="button" class="pf-btn" id="' . Text::esc($btn) . '" aria-expanded="' . ($isOpen ? 'true' : 'false') . '"'
            . ' aria-controls="' . Text::esc($id) . '">'
            . '<span class="pf-title">' . $title . '</span>' . $this->badge($item) . $icon . '</button></h' . $level . '>';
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
        $this->usedBlocks  = true;

        $this->checkOptions($c, $out);

        $c = $this->expand($c, $out);

        if ($c->items === [] && isset($c->opts['from'])) {
            return $out;
        }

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

        $bits   = $this->wrapperBits($c, $look, $out);
        $wayfin = $this->wayfin($c, $out);

        $classes   = $bits['classes'];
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
            . $bits['data'] . $wayfin[0]
            . $this->styleAttr($bits['style']);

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

            $st = $accent !== '' ? $this->styleAttr('--pf-accent:' . $accent) : '';

            $html .= '<button type="button" role="tab" class="pf-tab' . ($isOn ? ' pf-active' : '') . ($extra !== '' ? ' ' . Text::esc($extra) : '') . '"'
                . ' id="' . Text::esc($id) . '-btn" aria-selected="' . ($isOn ? 'true' : 'false') . '" aria-controls="' . Text::esc($id) . '"'
                . ' tabindex="0"' . ($wayfin[1] ? ' data-wayfin-heed="' . Text::esc(trim(Text::plain($item->title)) ?: 'Untitled') . '"' : '') . $st . '>'
                . '<span class="pf-title">' . $title . '</span>' . $this->badge($item) . $bits['icon'] . '</button>';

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

        $out .= $this->note('BAD_VALUE', [$option, \is_string($value) ? $value : '']);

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
