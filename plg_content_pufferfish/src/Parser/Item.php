<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.10.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Parser;

\defined('_JEXEC') or die;

/** One {panel} or {tab}. */
final class Item
{
    /** Title as safe inline HTML (em, strong, b, i, span only). */
    public string $title = '';

    /** @var array<string, string|true> */
    public array $opts = [];

    /** @var array<int, string|Container> */
    public array $parts = [];
}
