<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Support;

\defined('_JEXEC') or die;

/**
 * Small text helpers. No Joomla classes here, so the parser tests run on plain PHP.
 */
final class Text
{
    /** Inline tags a panel title may keep. Everything else is stripped. */
    private const TITLE_TAGS = ['em', 'strong', 'b', 'i', 'span'];

    public static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Text from inside a {tag}: editors can leave <br>, <span> and entities in
     * there. Drop the markup, decode the entities, turn non-breaking spaces
     * into spaces.
     */
    public static function tagText(string $s): string
    {
        $s = strip_tags($s);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $s));
    }

    /** Plain text of an HTML snippet (for labels and ids). */
    public static function plain(string $html): string
    {
        $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $t)));
    }

    /**
     * A panel title as safe HTML: plain text plus em, strong, b, i and span
     * (no attributes). Input is already entity-decoded text that may contain
     * those tags; anything else, including attributes, is dropped.
     */
    public static function title(string $decoded): string
    {
        $parts = preg_split('~(</?[a-z][a-z0-9]*(?:\s[^<>]*)?>)~i', $decoded, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out   = '';
        $open  = [];

        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                // Text: a stray "<" or ">" is just text.
                $out .= self::esc($part);
                continue;
            }

            if (!preg_match('~^<(/?)([a-z][a-z0-9]*)~i', $part, $m)) {
                continue;
            }

            $tag = strtolower($m[2]);

            if (!\in_array($tag, self::TITLE_TAGS, true)) {
                continue;
            }

            if ($m[1] === '/') {
                if (($k = array_search($tag, array_reverse($open, true), true)) !== false) {
                    // Close anything left open above it, then it.
                    while (($top = array_pop($open)) !== null) {
                        $out .= '</' . $top . '>';

                        if ($top === $tag) {
                            break;
                        }
                    }
                }

                continue;
            }

            $open[] = $tag;
            $out   .= '<' . $tag . '>';
        }

        while (($top = array_pop($open)) !== null) {
            $out .= '</' . $top . '>';
        }

        return trim($out);
    }

    /** Tags a tooltip's text may keep. Links keep href only. */
    private const TIP_TAGS = ['em', 'strong', 'b', 'i', 'a'];

    /**
     * A tooltip's text as safe HTML: plain text plus em, strong, b, i and a (href only, and only a web, mail, phone, same-page or
     * relative address). Input is entity-decoded text that may contain those tags. Anything else is dropped, a link with an
     * unsafe address keeps its words but loses the link. Returns [html, hasLink].
     *
     * @return array{0: string, 1: bool}
     */
    public static function tipHtml(string $decoded): array
    {
        $parts = preg_split('~(</?[a-z][a-z0-9]*(?:\s[^<>]*)?/?>)~i', $decoded, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out   = '';
        $open  = [];
        $link  = false;

        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $out .= self::esc($part);
                continue;
            }

            if (!preg_match('~^<(/?)([a-z][a-z0-9]*)~i', $part, $m)) {
                continue;
            }

            $tag = strtolower($m[2]);

            if (!\in_array($tag, self::TIP_TAGS, true)) {
                if ($tag === 'br' || $tag === 'p') {
                    $out .= ' ';
                }

                continue;
            }

            if ($m[1] === '/') {
                if (array_search($tag, $open, true) !== false) {
                    while (($top = array_pop($open)) !== null) {
                        $out .= $top === 'a-skip' ? '' : '</' . $top . '>';

                        if ($top === $tag) {
                            break;
                        }
                    }
                } elseif ($tag === 'a' && array_search('a-skip', $open, true) !== false) {
                    while (($top = array_pop($open)) !== null) {
                        $out .= $top === 'a-skip' ? '' : '</' . $top . '>';

                        if ($top === 'a-skip') {
                            break;
                        }
                    }
                }

                continue;
            }

            if ($tag === 'a') {
                $href = self::safeHref($part);

                if ($href === null || array_search('a', $open, true) !== false) {
                    $open[] = 'a-skip';
                    continue;
                }

                $link   = true;
                $open[] = 'a';
                $out   .= '<a href="' . self::esc($href) . '">';
                continue;
            }

            $open[] = $tag;
            $out   .= '<' . $tag . '>';
        }

        while (($top = array_pop($open)) !== null) {
            $out .= $top === 'a-skip' ? '' : '</' . $top . '>';
        }

        return [trim($out), $link];
    }

    /** The href of an <a ...> tag if it is a safe address, else null. */
    private static function safeHref(string $tag): ?string
    {
        if (!preg_match('~\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))~i', $tag, $m)) {
            return null;
        }

        $v = ($m[1] ?? '') !== '' ? $m[1] : (($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? ''));
        $v = trim(html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $c = preg_replace('/[\x00-\x20\x7f]+/', '', $v) ?? '';

        if ($c === '') {
            return null;
        }

        if (preg_match('~^([a-z][a-z0-9+.-]*):~i', $c, $s)) {
            return \in_array(strtolower($s[1]), ['http', 'https', 'mailto', 'tel'], true) ? $v : null;
        }

        return $v;
    }

    /** A lowercase, URL-safe id fragment from text. */
    public static function slug(string $s): string
    {
        if (\function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);

            if (\is_string($t) && $t !== '') {
                $s = $t;
            }
        }

        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        $s = trim((string) $s, '-');
        $s = substr($s, 0, 40);
        $s = rtrim($s, '-');

        return $s;
    }

    /** True for an id we allow: starts with a letter, then letters, digits, - and _. */
    public static function validId(string $s): bool
    {
        return (bool) preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $s);
    }

    /** Space-separated class names, each limited to [A-Za-z0-9_-]. */
    public static function classes(string $s): string
    {
        $out = [];

        foreach (preg_split('/\s+/', trim($s)) as $c) {
            if ($c !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $c)) {
                $out[] = $c;
            }
        }

        return implode(' ', \array_slice($out, 0, 8));
    }

    /**
     * Make a chunk of HTML that was cut out of the middle of a paragraph
     * stand on its own: add the missing <p> in front and the missing </p>
     * behind, and drop empty paragraphs.
     */
    public static function balanceParagraphs(string $html): string
    {
        $depth  = 0;
        $prefix = '';

        preg_match_all('~<p\b[^>]*>|</p\s*>~i', $html, $m, PREG_OFFSET_CAPTURE);

        foreach ($m[0] as $hit) {
            if ($hit[0][1] === '/') {
                if ($depth === 0) {
                    $prefix .= '<p>';
                } else {
                    $depth--;
                }
            } else {
                $depth++;
            }
        }

        $html = $prefix . $html . str_repeat('</p>', $depth);

        // Empty paragraphs (only spaces, &nbsp; or <br>) are leftovers from tag-only lines.
        $html = preg_replace('~<p\b[^>]*>(?:\s|&nbsp;|\x{00A0}|<br\s*/?>)*</p>~iu', '', $html);

        return $html;
    }

    /** Strip line breaks and spaces an editor leaves right next to a tag. */
    public static function trimEdges(string $html, bool $start, bool $end): string
    {
        $gap = '(?:\s|&nbsp;|\x{00A0}|<br\s*/?>)*';

        if ($start) {
            $html = preg_replace('~^' . $gap . '~iu', '', $html);
        }

        if ($end) {
            $html = preg_replace('~' . $gap . '$~iu', '', $html);
        }

        return $html;
    }
}
