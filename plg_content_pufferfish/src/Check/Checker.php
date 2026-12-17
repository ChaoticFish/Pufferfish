<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Check;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\TagParser;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Render\Renderer;

\defined('_JEXEC') or die;

/**
 * Finds what the editor notes would say about a piece of text, without a visitor or a page: unclosed blocks, stray
 * closing tags, unknown options, bad values and so on. Contains no Joomla classes.
 *
 * Notes that depend on who is looking (articles pulled in with from=, which need the database and the visitor's
 * access) are left out; so is the missing article source.
 */
final class Checker implements NoteSource
{
    /** Notes that can't be judged here. */
    private const SKIP = ['NO_SOURCE', 'ART_NOT_FOUND', 'ART_UNPUBLISHED', 'ART_CAT_UNPUBLISHED', 'ART_RESTRICTED', 'ART_CAT_RESTRICTED', 'ART_LOOP', 'ART_AMBIGUOUS', 'ART_CAT_NOT_FOUND', 'TIP_EMPTY_ARTICLE'];

    /** @var array<string, mixed> */
    private array $defaults;

    /** @param array<string, mixed> $defaults the site's settings, so values are judged against them */
    public function __construct(array $defaults = [])
    {
        $this->defaults = $defaults;
    }

    /** True when the text has any Pufferfish tag at all (a quick test before the real parse). */
    public static function mightHaveTags(string $html): bool
    {
        return (bool) preg_match('/\{(?:accordion|tabs|panel|tab|tip)\b|\{\/(?:accordion|tabs)/i', $html);
    }

    /**
     * @return array<int, array{code: string, args: array<int, string>}> each distinct note once, in order
     */
    public function notes(string $html): array
    {
        if (!self::mightHaveTags($html)) {
            return [];
        }

        $found = [];
        $keep  = static function (array &$list, string $code, array $args): void {
            if (\in_array($code, self::SKIP, true)) {
                return;
            }

            $args = array_map(static fn ($a): string => mb_substr((string) $a, 0, 80), array_values($args));
            $key  = $code . "\0" . implode("\0", $args);
            $list[$key] = ['code' => $code, 'args' => $args];
        };

        $parsed = (new TagParser())->parse($html);

        foreach ($parsed['notes'] as $n) {
            $keep($found, $n['code'], $n['args']);
        }

        $renderer = new Renderer(
            $this->defaults,
            static function (string $code, array $args) use (&$found, $keep): string {
                $keep($found, $code, $args);

                return '';
            }
        );

        $renderer->render($parsed['found'] ? $parsed['parts'] : [$html], 'html');
    

        return array_values($found);
    }
}
