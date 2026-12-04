<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.11.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Parser;

\defined('_JEXEC') or die;

/** One {accordion} or {tabs} block, as the parser found it. */
final class Container
{
    /** 'accordion' or 'tabs' */
    public string $type;

    /** Optional name from the tag (letters, digits, - and _). */
    public string $name = '';

    /** @var array<string, string|true> */
    public array $opts = [];

    /** Look name from the |style part, lowercase, or ''. */
    public string $style = '';

    /** @var array<int, string|Container> Content between the open tag and the first panel. */
    public array $pre = [];

    /** @var Item[] */
    public array $items = [];

    /** 1 for a top-level block, up to the depth cap. */
    public int $depth = 1;

    public function __construct(string $type)
    {
        $this->type = $type;
    }
}
