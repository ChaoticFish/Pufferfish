<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.10.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Parser;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * Turns article HTML containing {accordion}, {tabs}, {panel} and {tab} tags
 * into a tree of text, Container and Item nodes.
 *
 * - Stack-based: {/accordion} closes the nearest open accordion (or the one
 *   with the named name); inner blocks left open are closed with a note.
 * - Tags inside <pre> and <code> are left alone; \{accordion} prints the tag.
 * - Tags past the depth cap are printed as text, with a note.
 * - WYSIWYG leftovers are cleaned up: a tag alone in a paragraph loses the
 *   paragraph, a tag in the middle of one splits it cleanly.
 *
 * Contains no Joomla classes. Problems come back as notes: ['code', 'args'].
 */
final class TagParser
{
    public const MAX_DEPTH = 3;

    private const SKIP_PATTERN = '#(<pre\b[^>]*>.*?</pre\s*>|<code\b[^>]*>.*?</code\s*>)#is';

    private const TAG_PATTERN = '~(\\\\?)\{(/?)(accordion|tabs|panel|tab)(?=[\s:|}/])([^{}]*)\}~iu';

    private const ALONE_PATTERN = '~<p\b[^>]*>(?:\s|&nbsp;|\x{00A0})*((?:\{/?(?:accordion|tabs|panel|tab)(?=[\s:|}/])[^{}]*\}(?:\s|&nbsp;|\x{00A0}|<br\s*/?>)*)+)</p>~iu';

    private const SENTINEL = "\x1A";

    /** @var array<int, array{code: string, args: array<int, string>}> */
    private array $notes = [];

    /** @var string[] Text blocks held back while the tags are parsed (pre, code). */
    private array $skipped = [];

    /** @var array<int, array{c: ?Container, item: ?Item, type: string, literal: bool, name: string}> */
    private array $stack = [];

    /** @var array<int, string|Container> */
    private array $root = [];

    private string $buf = '';

    /** True once a tag has been handled, so the next text starts right after one. */
    private bool $afterTag = false;

    /** True once any text has been placed. */
    private bool $started = false;

    /**
     * @return array{parts: array<int, string|Container>, notes: array<int, array{code: string, args: array<int, string>}>, found: bool}
     */
    public function parse(string $html): array
    {
        $this->notes   = [];
        $this->skipped = [];
        $this->stack   = [];
        $this->root    = [];
        $this->buf     = '';
        $this->afterTag = false;
        $this->started  = false;

        // Hold back <pre> and <code> so their contents are never read as tags.
        $html = preg_replace_callback(self::SKIP_PATTERN, function (array $m): string {
            $this->skipped[] = $m[1];

            return self::SENTINEL . (\count($this->skipped) - 1) . self::SENTINEL;
        }, $html) ?? $html;

        // A paragraph holding only tags loses the paragraph.
        $html = preg_replace_callback(self::ALONE_PATTERN, static fn (array $m): string => $m[1], $html) ?? $html;

        $found      = false;
        $structural = false;
        $pos        = 0;

        if (preg_match_all(self::TAG_PATTERN, $html, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($all as $m) {
                $whole  = $m[0][0];
                $offset = $m[0][1];

                $this->buf .= substr($html, $pos, $offset - $pos);
                $pos        = $offset + \strlen($whole);

                $escaped = $m[1][0] !== '';
                $closing = $m[2][0] === '/';
                $kind    = strtolower($m[3][0]);
                $inner   = $m[4][0];

                $found = true;

                if ($escaped) {
                    // \{accordion ...} prints the tag, without the backslash.
                    $this->buf .= substr($whole, 1);
                    continue;
                }

                $structural = true;
                $this->handle($closing, $kind, $inner, $whole);
            }
        }

        $this->buf .= substr($html, $pos);

        if (!$found) {
            return ['parts' => [], 'notes' => [], 'found' => false];
        }

        // Only escaped tags: print them, and leave the rest of the HTML exactly as it was.
        if (!$structural) {
            return ['parts' => [$this->restoreText($this->buf)], 'notes' => [], 'found' => true];
        }

        // Anything still open is closed at the end of the text.
        $this->flush(false);

        while ($this->stack) {
            $frame = array_pop($this->stack);

            if (!$frame['literal']) {
                $this->note('UNCLOSED', [$frame['type'], $frame['name']]);
            }
        }

        return ['parts' => $this->restore($this->root), 'notes' => $this->notes, 'found' => true];
    }

    private function handle(bool $closing, string $kind, string $inner, string $whole): void
    {
        $isContainer = $kind === 'accordion' || $kind === 'tabs';

        if ($closing) {
            if ($isContainer) {
                $this->closeContainer($kind, $inner, $whole);
            } else {
                // {/panel} and {/tab} are not tags; they print as text.
                $this->buf .= $whole;
                $this->note('STRAY_CLOSE', [$whole]);
            }

            return;
        }

        if ($isContainer) {
            $this->openContainer($kind, $inner, $whole);

            return;
        }

        $this->openItem($inner, $whole);
    }

    private function literalDepth(): bool
    {
        foreach ($this->stack as $f) {
            if ($f['literal']) {
                return true;
            }
        }

        return false;
    }

    private function realDepth(): int
    {
        $n = 0;

        foreach ($this->stack as $f) {
            if (!$f['literal']) {
                $n++;
            }
        }

        return $n;
    }

    private function openContainer(string $type, string $inner, string $whole): void
    {
        // Past the depth cap (or inside something already printed as text): print as text.
        if ($this->literalDepth() || $this->realDepth() >= self::MAX_DEPTH) {
            if (!$this->literalDepth()) {
                $this->note('TOO_DEEP', [$type]);
            }

            $this->stack[] = ['c' => null, 'item' => null, 'type' => $type, 'literal' => true, 'name' => ''];
            $this->buf    .= $whole;

            return;
        }

        $c = new Container($type);
        $s = $this->normalizeQuotes(trim(Text::tagText($inner)));

        if (!preg_match('/^([A-Za-z0-9_-]*)\s*(.*)$/s', $s, $m)) {
            $this->buf .= $whole;
            $this->note('BAD_TAG', [$whole]);

            return;
        }

        $name = $m[1];
        $rest = trim($m[2]);
        $opts = '';
        $style = '';

        if ($rest !== '') {
            if ($rest[0] === ':') {
                $bits = Options::split(substr($rest, 1), '|');
                $opts = $bits[0];
                $style = isset($bits[1]) ? trim($bits[1]) : '';

                if (\count($bits) > 2) {
                    $this->buf .= $whole;
                    $this->note('BAD_TAG', [$whole]);

                    return;
                }
            } elseif ($rest[0] === '|') {
                $style = trim(substr($rest, 1));
            } else {
                $this->buf .= $whole;
                $this->note('BAD_TAG', [$whole]);

                return;
            }
        }

        if ($style !== '' && !preg_match('/^[A-Za-z0-9_-]+$/', $style)) {
            $this->note('BAD_STYLE', [$style]);
            $style = '';
        }

        $parsed = Options::parse($opts);

        foreach ($parsed['bad'] as $b) {
            $this->note('BAD_OPTION', [$b]);
        }

        $c->name  = $name;
        $c->opts  = $parsed['opts'];
        $c->style = strtolower($style);
        $c->depth = $this->realDepth() + 1;

        $this->flush(true);
        $this->place($c);
        $this->afterTag = true;

        // A block with from= is made of articles: one tag, no panels, no closing tag.
        if (isset($c->opts['from'])) {
            return;
        }

        $this->stack[] = ['c' => $c, 'item' => null, 'type' => $type, 'literal' => false, 'name' => $name];
    }

    private function closeContainer(string $type, string $inner, string $whole): void
    {
        $name = trim(Text::tagText($inner));

        if ($name !== '' && !preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
            $this->buf .= $whole;
            $this->note('BAD_TAG', [$whole]);

            return;
        }

        // The top frame is a printed-as-text block of this type: this close belongs to it.
        $top = end($this->stack);

        if ($top !== false && $top['literal'] && $top['type'] === $type) {
            array_pop($this->stack);
            $this->buf .= $whole;

            return;
        }

        if ($top !== false && $top['literal']) {
            $this->buf .= $whole;

            return;
        }

        // Nearest open block of this type (and name, when the close names one).
        $found = -1;

        for ($i = \count($this->stack) - 1; $i >= 0; $i--) {
            $f = $this->stack[$i];

            if (!$f['literal'] && $f['type'] === $type && ($name === '' || $f['name'] === $name)) {
                $found = $i;
                break;
            }
        }

        if ($found < 0) {
            $this->buf .= $whole;
            $this->note('STRAY_CLOSE', [$whole]);

            return;
        }

        $this->flush(true);

        while (\count($this->stack) - 1 > $found) {
            $inner = array_pop($this->stack);

            if (!$inner['literal']) {
                $this->note('UNCLOSED', [$inner['type'], $inner['name']]);
            }
        }

        array_pop($this->stack);
        $this->afterTag = true;
    }

    private function openItem(string $inner, string $whole): void
    {
        $top = end($this->stack);

        if ($top === false || $top['literal']) {
            // Not inside a block we're rendering: print the tag as text.
            $this->buf .= $whole;

            if ($top === false) {
                $this->note('ORPHAN_ITEM', [$whole]);
            }

            return;
        }

        // Title runs to the first | that isn't \| .
        $parts = preg_split('/(?<!\\\\)\|/', $inner, 2);
        $title = str_replace('\\|', '|', $parts[0]);
        $rest  = $parts[1] ?? '';

        $item = new Item();

        $title = preg_replace('~<br\s*/?>~i', ' ', $title) ?? $title;
        $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title = trim(str_replace("\u{00A0}", ' ', $title));

        $item->title = Text::title($title);

        $parsed = Options::parse($this->normalizeQuotes(Text::tagText($rest)));
        $item->opts = $parsed['opts'];

        foreach ($parsed['bad'] as $b) {
            $this->note('BAD_OPTION', [$b]);
        }

        $this->flush(true);

        $idx = \count($this->stack) - 1;

        $this->stack[$idx]['c']->items[] = $item;
        $this->stack[$idx]['item']       = $item;
        $this->afterTag                  = true;
    }

    /** Add a finished container to whatever is open (a panel, a block's lead-in, or the page). */
    private function place(Container $c): void
    {
        $top = end($this->stack);

        if ($top === false) {
            $this->root[] = $c;
        } elseif ($top['item'] !== null) {
            $top['item']->parts[] = $c;
        } else {
            $top['c']->pre[] = $c;
        }
    }

    /**
     * Move the text collected so far to where it belongs. $tagFollows says a
     * tag comes next, so the line breaks an editor leaves there are trimmed;
     * the start is trimmed when a tag came just before.
     */
    private function flush(bool $tagFollows): void
    {
        $text      = $this->buf;
        $this->buf = '';

        if ($text === '') {
            return;
        }

        $text = Text::trimEdges($text, $this->afterTag, $tagFollows);
        $text = Text::balanceParagraphs($text);

        if (!preg_match('/\S/', strip_tags($text, '<img><iframe><video><audio><svg><hr><table><picture>'))) {
            return;
        }

        $top = end($this->stack);

        if ($top === false) {
            $this->root[] = $text;
        } elseif ($top['item'] !== null) {
            $top['item']->parts[] = $text;
        } else {
            $top['c']->pre[] = $text;
        }

        $this->started = true;
    }

    private function note(string $code, array $args = []): void
    {
        $this->notes[] = ['code' => $code, 'args' => $args];
    }

    private function normalizeQuotes(string $s): string
    {
        return str_replace(["\u{201C}", "\u{201D}", "\u{201E}", "\u{2018}", "\u{2019}"], ['"', '"', '"', "'", "'"], $s);
    }

    /**
     * Put the held-back <pre> and <code> blocks back.
     *
     * @param  array<int, string|Container>  $parts
     * @return array<int, string|Container>
     */
    private function restore(array $parts): array
    {
        $out = [];

        foreach ($parts as $p) {
            if (\is_string($p)) {
                $out[] = $this->restoreText($p);
                continue;
            }

            $p->pre = $this->restore($p->pre);

            foreach ($p->items as $item) {
                $item->parts = $this->restore($item->parts);
            }

            $out[] = $p;
        }

        return $out;
    }

    private function restoreText(string $s): string
    {
        if ($this->skipped === []) {
            return $s;
        }

        return preg_replace_callback('/' . self::SENTINEL . '(\d+)' . self::SENTINEL . '/', fn (array $m): string => $this->skipped[(int) $m[1]] ?? '', $s) ?? $s;
    }
}
