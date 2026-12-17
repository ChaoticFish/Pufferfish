<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Field;

\defined('_JEXEC') or die;

/** The Migrate tab: the same button-and-list box as the tag check, pointed at the migration scan. */
class MigrateField extends CheckerField
{
    protected $type = 'Migrate';

    protected const STRINGS = 'MIGRATE';
    protected const TASK    = 'migrate';
}
