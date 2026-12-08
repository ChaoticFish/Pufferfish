<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Source;

\defined('_JEXEC') or die;

/**
 * Where panel text from an article comes from. The renderer asks; Joomla's article table answers
 * (JoomlaSource), and the tests answer with a fake.
 */
interface ArticleSource
{
    /**
     * One article's chosen fields, as HTML, if the visitor may see it.
     *
     * @param  string[] $fields  checked field names (see Fields::parse)
     * @return array{ok: bool, id: int, title: string, alias: string, html: string, note: string, args: string[]}
     *         note is '' or a note code for editors (NOT_FOUND, UNPUBLISHED, RESTRICTED, LOOP, ...)
     */
    public function fetch(string $ref, array $fields): array;

    /**
     * The published articles in a category the visitor may see, as references (ids).
     *
     * @return array{refs: string[], note: string, args: string[]}
     */
    public function category(string $alias, string $order, int $limit): array;
}
