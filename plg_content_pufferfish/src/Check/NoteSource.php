<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Check;

\defined('_JEXEC') or die;

/** Anything that can read a piece of text and say what it found, as notes the scanner can list. */
interface NoteSource
{
    /** @return array<int, array{code: string, args: array<int, string>}> */
    public function notes(string $html): array;
}
