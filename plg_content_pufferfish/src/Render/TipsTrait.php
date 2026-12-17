<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Render;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Options;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Source\Fields;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * {tip word|text|options}: inline tooltips and toggletips. Used by the Renderer, which hands every piece of article text to tips().
 *
 *   {tip RTO|Recovery time objective}
 *   {tip RTO|Text with <em>emphasis</em> and a <a href="/glossary#rto">link</a>}   (a link makes it a toggletip)
 *   {tip RTO|Recovery time objective|pos=bottom,click,look=dark,class=term}
 *   {tip RTO|from=glossary/rto:excerpt}                                              (text from an article)
 *   {tip RTO}                                                                        (text from the resolve hook, if one answers)
 *
 * A tip with no link and no click is a tooltip (hover and keyboard focus; a tap on touch). A tip with a link, or with click, is a
 * toggletip: the word is a real button, it opens on click, Enter or Space, and Tab can reach the link inside.
 */
trait TipsTrait
{
    /** Looks a tip can wear: the accordion looks, plus bubble (a tip only). */
    public const TIP_LOOKS = ['boxed', 'simple', 'line', 'cards', 'pills', 'cleanchaos', 'appropriatechaos', 'dark', 'bare', 'bubble'];

    private const TIP_POS = ['top', 'bottom', 'start', 'end'];

    private const TIP_OPTS = ['pos', 'click', 'class', 'accent', 'look', 'from', 'fields'];

    private const TIP_SKIP = '#(<pre\b[^>]*>.*?</pre\s*>|<code\b[^>]*>.*?</code\s*>)#is';

    private const TIP_PATTERN = '~(\\\\?)\{tip(?=[\s|}])([^{}]*)\}~iu';

    /** @var callable|null  fn(string $word): ?string, answers a {tip word} that has no text of its own (HTML as the tip text, or null) */
    private $tipResolver = null;

    /** A hook for tips with no text: an auto-glossary can answer here. The answer is cleaned like any other tip text. */
    public function setTipResolver(?callable $resolver): void
    {
        $this->tipResolver = $resolver;
    }

    /** True when the text may hold a tip. */
    public static function hasTips(string $html): bool
    {
        return stripos($html, '{tip') !== false;
    }

    /** Replace every {tip} in a piece of article text. Tags inside <pre> and <code> are left alone; \{tip} prints the tag. */
    public function tips(string $html, string $mode): string
    {
        if (!self::hasTips($html)) {
            return $html;
        }

        $skipped = [];
        $html    = preg_replace_callback(self::TIP_SKIP, static function (array $m) use (&$skipped): string {
            $skipped[] = $m[1];

            return "\x1A" . (\count($skipped) - 1) . "\x1A";
        }, $html) ?? $html;

        $html = preg_replace_callback(self::TIP_PATTERN, function (array $m) use ($mode): string {
            if ($m[1] !== '') {
                return substr($m[0], 1);
            }

            return $this->oneTip($m[2], $mode, $m[0]);
        }, $html) ?? $html;

        if ($skipped !== []) {
            $html = preg_replace_callback('/\x1A(\d+)\x1A/', static fn (array $m): string => $skipped[(int) $m[1]] ?? '', $html) ?? $html;
        }

        return $html;
    }

    private function oneTip(string $inner, string $mode, string $whole): string
    {
        // Editors leave entities, <br> and spans in a tag. Decode them; the text is cleaned again below.
        $s = str_replace(["\u{201C}", "\u{201D}", "\u{201E}", "\u{2018}", "\u{2019}"], ['"', '"', '"', "'", "'"], $inner);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = str_replace("\u{00A0}", ' ', $s);

        $segs = preg_split('/(?<!\\\\)\|/', ltrim($s), -1) ?: [''];
        $segs = array_map(static fn (string $x): string => str_replace('\\|', '|', $x), $segs);

        $word = Text::plain(array_shift($segs));
        $note = '';

        if ($word === '') {
            return $this->note('BAD_TAG', [$whole]) . $whole;
        }

        $opts = [];
        $text = '';

        // The last segment is options only if all of it reads as options; anything else is part of the text.
        if ($segs !== []) {
            $last = trim(Text::plain((string) end($segs)));

            if ($last !== '' && $this->tipOptionsOnly($last, \count($segs) >= 2)) {
                $parsed = Options::parse($last);
                $opts   = $parsed['opts'];
                array_pop($segs);
            }

            $text = trim(implode('|', $segs));
        }

        foreach (array_keys($opts) as $k) {
            if (!\in_array($k, self::TIP_OPTS, true)) {
                $note .= $this->note('UNKNOWN_OPTION', [$k]);
            }
        }

        $link = false;
        $from = isset($opts['from']) && \is_string($opts['from']) ? $opts['from'] : null;

        if ($from !== null) {
            $got  = $this->tipFromArticle($from, $opts['fields'] ?? null, $mode, $note);
            if ($got === null) {
                return $note . Text::esc($word);
            }

            [$html, $link] = Text::tipHtml($got);
        } elseif ($text !== '') {
            [$html, $link] = Text::tipHtml($text);
        } else {
            $html = '';
        }

        if ($html === '' && $from === null && $this->tipResolver !== null) {
            $answer = ($this->tipResolver)($word);

            if (\is_string($answer) && $answer !== '') {
                [$html, $link] = Text::tipHtml(html_entity_decode($answer, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }

        if ($html === '') {
            return $note . $this->note('TIP_NO_TEXT', [$word]) . Text::esc($word);
        }

        // No widget in the indexer, feeds or JSON: the word with its text in brackets, so the text is still searchable.
        if ($mode === 'plain') {
            return Text::esc($word) . ' (' . Text::esc(Text::plain($html)) . ')';
        }

        return $note . $this->tipMarkup($word, $html, $link, $opts);
    }

    /** True when every comma piece is a flag or key=value (so the text isn't mistaken for options). */
    private function tipOptionsOnly(string $s, bool $pairsToo = false): bool
    {
        if (preg_match('/[<>]/', $s)) {
            return false;
        }

        $parsed = Options::parse($s);

        if ($parsed['bad'] !== [] || $parsed['opts'] === []) {
            return false;
        }

        // Plain sentences with commas ("Recovery, time") parse as flags; real options use known names. After a text segment,
        // a segment made only of key=value pairs is a misspelled option, so it is read as options (and noted) and not shown as text.
        $known = true;

        foreach (array_keys($parsed['opts']) as $k) {
            if (!\in_array($k, self::TIP_OPTS, true)) {
                $known = false;
            }
        }

        if ($known) {
            return true;
        }

        return $pairsToo && !array_filter($parsed['opts'], static fn ($v): bool => $v === true);
    }

    /**
     * The text of a tip from an article, as HTML for tipHtml(), or null when there is none to show (a note says why).
     *
     * @param mixed $fields
     */
    private function tipFromArticle(string $from, $fields, string $mode, string &$note): ?string
    {
        if ($mode === 'plain') {
            return null;
        }

        $v = Fields::parseOne($from);

        if ($v === null) {
            $note .= $this->note('FROM_BAD', [$from]);

            return null;
        }

        if ($this->source === null) {
            $note .= $this->note('NO_SOURCE', []);

            return null;
        }

        $spec = $v['fields'] !== '' ? $v['fields'] : (\is_string($fields) && trim($fields) !== '' ? $fields : 'excerpt');
        $list = $this->fieldList($spec, ['excerpt'], $note);
        $r    = $this->source->fetch($v['ref'], $list);

        if ($r['note'] !== '') {
            $note .= $this->note($r['note'], $r['args']);
        }

        if (!$r['ok']) {
            return null;
        }

        // Block tags and the field wrappers become spaces; the text stays inline.
        $r['html'] = preg_replace('~<(script|style)\b.*?</\1>~is', '', $r['html']) ?? $r['html'];
        $h = preg_replace('~</?(?:p|div|h[1-6]|li|ul|ol|br|blockquote)\b[^>]*>~i', ' ', $r['html']) ?? $r['html'];
        $h = preg_replace('~<(?!/?(?:em|strong|b|i|a)\b)[^>]*>~i', '', $h) ?? $h;
        $h = trim(preg_replace('/\s+/u', ' ', html_entity_decode($h, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $h);

        if ($h === '') {
            $note .= $this->note('TIP_EMPTY_ARTICLE', [$from]);

            return null;
        }

        return $h;
    }

    /** @param array<string, string|true> $opts */
    private function tipMarkup(string $word, string $html, bool $link, array $opts): string
    {
        $this->usedWidgets = true;

        $out    = '';
        $toggle = $link || isset($opts['click']);
        $tipDef = Renderer::lookName((string) $this->d['tip_look']);
        $look   = $this->choice(isset($opts['look']) && \is_string($opts['look']) ? Renderer::lookName($opts['look']) : ($opts['look'] ?? null), self::TIP_LOOKS, \in_array($tipDef, self::TIP_LOOKS, true) ? $tipDef : 'boxed', 'look', $out);
        $pos    = $this->tipPos($opts['pos'] ?? null, $out);
        $accent = $this->accent($opts['accent'] ?? null, $unused);
        $id     = $this->unique('pft-' . ++$this->counter);

        $cls = 'pf-tipw pf-tl-' . $look . ($look === 'cleanchaos' ? ' pf-tl-chaos' : '') . ' pf-tp-' . $pos . ($toggle ? ' pf-tgl' : '');

        if (isset($opts['class']) && \is_string($opts['class'])) {
            $extra = Text::classes($opts['class']);
            $cls  .= $extra !== '' ? ' ' . $extra : '';
        }

        $style = $accent !== '' ? $this->styleAttr('--pf-accent:' . $accent) : '';
        $w     = Text::esc($word);

        if ($toggle) {
            return $out . '<span class="' . Text::esc($cls) . '" data-pf-tip="toggle"' . $style . '>'
                . '<button type="button" class="pf-tipt" aria-expanded="false" aria-controls="' . $id . '">' . $w . '</button>'
                . '<span class="pf-tip" id="' . $id . '" hidden>' . $html . '</span>'
                . '<span class="pf-live" role="status" aria-live="polite"></span></span>';
        }

        return $out . '<span class="' . Text::esc($cls) . '" data-pf-tip="tip"' . $style . '>'
            . '<span class="pf-tipt" tabindex="0" aria-describedby="' . $id . '">' . $w . '</span>'
            . '<span class="pf-tip" id="' . $id . '" role="tooltip" hidden>' . $html . '</span></span>';
    }

    private function tipPos($value, string &$out): string
    {
        $default = \in_array($this->d['tip_pos'], self::TIP_POS, true) ? (string) $this->d['tip_pos'] : 'top';

        if ($value === null) {
            return $default;
        }

        $v = \is_string($value) ? strtolower(trim($value)) : '';
        $v = ['left' => 'start', 'right' => 'end'][$v] ?? $v;

        if (!\in_array($v, self::TIP_POS, true)) {
            $out .= $this->note('BAD_VALUE', ['pos', \is_string($value) ? $value : '']);

            return $default;
        }

        return $v;
    }
}
