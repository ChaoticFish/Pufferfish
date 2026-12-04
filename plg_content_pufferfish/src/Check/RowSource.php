<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Check;

\defined('_JEXEC') or die;

/** Where the tag checker gets text to look at. The real one reads the database; tests use a fake. */
interface RowSource
{
    /** The kinds of text to go through, in order. */
    public function phases(): array;

    /** How many rows might hold tags in a phase. */
    public function count(string $phase): int;

    /**
     * Up to $limit rows with an id above $after, in id order, that might hold tags.
     *
     * @return array<int, array{id: int, title: string, text: string}>
     */
    public function rows(string $phase, int $after, int $limit): array;

    /** Where an editor fixes that row (an address inside the administrator). */
    public function editUrl(string $phase, int $id): string;
}
