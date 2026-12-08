<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.2
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

/** The "Check my tags" button and results area on the plugin's settings page. */
class CheckerField extends FormField
{
    protected $type = 'Checker';

    protected function getLabel()
    {
        return '';
    }

    protected function getInput()
    {
        // The administrator only registers assets for the open component and template, so the plugin's file is added first.
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('plg_content_pufferfish');
        $wa->useScript('plg_content_pufferfish.checker');

        $url = 'index.php?option=com_ajax&plugin=pufferfish&group=content&format=json&' . Session::getFormToken() . '=1';
        $s   = static fn (string $k): string => htmlspecialchars(Text::_('PLG_CONTENT_PUFFERFISH_CHECK_' . $k), ENT_QUOTES, 'UTF-8');

        return '<div class="pf-check" data-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-s-working="' . $s('WORKING') . '" data-s-clean="' . $s('CLEAN') . '" data-s-found="' . $s('FOUND') . '"'
            . ' data-s-error="' . $s('ERROR') . '" data-s-edit="' . $s('EDIT') . '" data-s-article="' . $s('ARTICLE') . '" data-s-module="' . $s('MODULE') . '">'
            . '<p>' . Text::_('PLG_CONTENT_PUFFERFISH_CHECK_INTRO') . '</p>'
            . '<button type="button" class="btn btn-primary pf-check-go">' . $s('BUTTON') . '</button>'
            . '<div class="pf-check-out mt-3" role="status" aria-live="polite"></div>'
            . '</div>';
    }
}
