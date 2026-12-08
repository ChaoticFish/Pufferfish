<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.2
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Source;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * The parts of pulling an article that need no Joomla: reading the references and field lists,
 * deciding whether a visitor may see an article, and turning an article row into panel HTML.
 */
final class Fields
{
    public const NAMED = ['title', 'intro', 'fulltext', 'body', 'excerpt', 'image', 'link'];

    /** Most panels one tag can pull in, however many a category holds. */
    public const MAX_PANELS = 50;

    /**
     * `intro+fulltext`, `body`, `excerpt+field:price` (also with commas inside quotes) into a list of names.
     *
     * @return array{fields: string[], bad: string[]}
     */
    public static function parse(string $spec): array
    {
        $fields = [];
        $bad    = [];

        foreach (preg_split('/[+,\s]+/', trim($spec), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $f) {
            $f = strtolower($f);

            if (\in_array($f, self::NAMED, true) || preg_match('/^field:[a-z0-9_-]+$/', $f)) {
                if (!\in_array($f, $fields, true)) {
                    $fields[] = $f;
                }
            } else {
                $bad[] = $f;
            }
        }

        return ['fields' => $fields, 'bad' => $bad];
    }

    /**
     * A reference: a number, an alias, or category-alias/article-alias.
     */
    public static function validRef(string $ref): bool
    {
        return (bool) preg_match('~^(?:\d+|[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)?)$~', $ref);
    }

    /**
     * The list in a whole-block `from=`: references and `cat:ALIAS` entries, split on commas.
     *
     * @return array{refs: string[], bad: string[]}
     */
    public static function parseList(string $value): array
    {
        $refs = [];
        $bad  = [];

        foreach (explode(',', $value) as $r) {
            $r = trim($r);

            if ($r === '') {
                continue;
            }

            if (stripos($r, 'cat:') === 0) {
                $alias = substr($r, 4);

                if (preg_match('/^[A-Za-z0-9_-]+$/', $alias)) {
                    $refs[] = 'cat:' . $alias;
                } else {
                    $bad[] = $r;
                }

                continue;
            }

            if (self::validRef($r)) {
                $refs[] = $r;
            } else {
                $bad[] = $r;
            }
        }

        return ['refs' => $refs, 'bad' => $bad];
    }

    /**
     * A panel's `from=`: `REF` or `REF:fields`.
     *
     * @return array{ref: string, fields: string}|null  null when the reference is not valid
     */
    public static function parseOne(string $value): ?array
    {
        $value = trim($value);
        $colon = strpos($value, ':');
        $ref   = $colon === false ? $value : substr($value, 0, $colon);
        $spec  = $colon === false ? '' : substr($value, $colon + 1);

        return self::validRef($ref) ? ['ref' => $ref, 'fields' => $spec] : null;
    }

    /**
     * Why a visitor may not see an article, or '' if they may.
     *
     * @param array<string, mixed> $r       state, publish_up, publish_down, access, category_published, category_access
     * @param int[]                $levels  the visitor's view levels
     */
    public static function blocked(array $r, string $now, array $levels): string
    {
        if ((int) ($r['state'] ?? 0) !== 1) {
            return 'UNPUBLISHED';
        }

        $up   = (string) ($r['publish_up'] ?? '');
        $down = (string) ($r['publish_down'] ?? '');

        if (($up !== '' && $up > $now) || ($down !== '' && $down < $now)) {
            return 'UNPUBLISHED';
        }

        if ((int) ($r['category_published'] ?? 0) <= 0) {
            return 'CAT_UNPUBLISHED';
        }

        if (!\in_array((int) ($r['access'] ?? 0), $levels, true)) {
            return 'RESTRICTED';
        }

        if (!\in_array((int) ($r['category_access'] ?? 0), $levels, true)) {
            return 'CAT_RESTRICTED';
        }

        return '';
    }

    /**
     * An article's text for a panel.
     *
     * @param array<string, mixed> $r    id, title, introtext, fulltext, images (JSON)
     * @param string[]             $fields
     * @param array{url?: string, base?: string, limit?: int, more?: string, custom?: callable, process?: callable} $ctx
     */
    public static function render(array $r, array $fields, array $ctx): string
    {
        $process = $ctx['process'] ?? static fn (string $h): string => $h;
        $out     = '';

        foreach ($fields as $f) {
            $html = '';

            switch ($f) {
                case 'title':
                    $html = '<p>' . Text::esc((string) ($r['title'] ?? '')) . '</p>';
                    break;
                case 'intro':
                    $html = $process((string) ($r['introtext'] ?? ''));
                    break;
                case 'fulltext':
                    $html = $process((string) ($r['fulltext'] ?? ''));
                    break;
                case 'body':
                    $html = $process((string) ($r['introtext'] ?? '') . (string) ($r['fulltext'] ?? ''));
                    break;
                case 'excerpt':
                    $t = self::excerpt((string) ($r['introtext'] ?? ''), (int) ($ctx['limit'] ?? 40));
                    $html = $t !== '' ? '<p>' . Text::esc($t) . '</p>' : '';
                    break;
                case 'image':
                    $html = self::image((string) ($r['images'] ?? ''), (string) ($r['title'] ?? ''), (string) ($ctx['base'] ?? ''));
                    break;
                case 'link':
                    $url  = (string) ($ctx['url'] ?? '');
                    $html = $url !== '' ? '<p><a href="' . Text::esc($url) . '">' . Text::esc((string) ($ctx['more'] ?? 'Read more')) . '</a></p>' : '';
                    break;
                default:
                    if (strncmp($f, 'field:', 6) === 0 && isset($ctx['custom'])) {
                        $html = (string) ($ctx['custom'])(substr($f, 6));
                    }
            }

            if (trim($html) !== '') {
                $name = preg_replace('/[^a-z0-9_-]+/', '-', $f);
                $out .= '<div class="pf-src pf-src-' . $name . '">' . $html . '</div>';
            }
        }

        return $out;
    }

    /** Plain text of the intro, cut to a number of words (0 or less keeps it all). */
    public static function excerpt(string $html, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if ($text === '' || $limit < 1) {
            return $text;
        }

        $words = preg_split('/\s+/u', $text) ?: [];

        return \count($words) > $limit ? implode(' ', \array_slice($words, 0, $limit)) . '…' : $text;
    }

    /** The intro image (else the full-text image) from an article's images JSON, as a lazy img. */
    public static function image(string $json, string $fallbackAlt, string $base = ''): string
    {
        $img = json_decode($json, true);

        if (!\is_array($img)) {
            return '';
        }

        foreach (['image_intro', 'image_fulltext'] as $k) {
            $src = trim((string) ($img[$k] ?? ''));

            if ($src === '') {
                continue;
            }

            // Joomla keeps size details after a # in the media field value.
            $src = explode('#', $src, 2)[0];

            if (!preg_match('~^(?:https?://|/|[A-Za-z0-9_][^:]*$)~', $src)) {
                continue;
            }

            // A path like images/a.jpg is relative to the page, so it breaks on any page below the site root. Anchor it there.
            if ($base !== '' && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $src)) {
                $src = rtrim($base, '/') . '/' . ltrim($src, '/');
            }

            $alt = trim((string) ($img[$k . '_alt'] ?? ''));

            if ($alt === '' && empty($img[$k . '_alt_empty'])) {
                $alt = $fallbackAlt;
            }

            return '<img src="' . Text::esc($src) . '" alt="' . Text::esc($alt) . '" loading="lazy">';
        }

        return '';
    }
}
