<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_editors-xtd_pufferfish
 * @version     0.12.2
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\EditorsXtd\Pufferfish\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

/**
 * "Pufferfish" editor button: opens a dialog to build an accordion or a set
 * of tabs (a list of sections, a look, options) and inserts the tags for the
 * Content - Pufferfish plugin. It also offers Copy for the same tags.
 *
 * The popup follows the shared CFD editor style (prefix pfp-); its CSS is
 * injected by the script, so there is no stylesheet asset. Nothing here
 * talks to the server after the page loads: the button needs no com_ajax.
 *
 * Like the Chaos Filet button, the script is attached with
 * registerAndUseScript() through an explicit media/ path, and the settings it
 * reads travel as script options.
 */
final class Pufferfish extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /** Strings the script reads with Joomla.Text._() (English fallbacks live in the script). Kept in step with the language file by tests. */
    public const JS_STRINGS = [
        'TITLE', 'CLOSE', 'INTRO', 'TYPE', 'TYPE_ACCORDION', 'TYPE_TABS', 'TYPE_TIP', 'SEC_TIP', 'TIP_WORD', 'TIP_WORD_HINT', 'TIP_TEXT', 'TIP_TEXT_HINT', 'TIP_FROM', 'TIP_FROM_HINT', 'TIP_POS', 'TIP_POS_TOP', 'TIP_POS_BOTTOM', 'TIP_POS_START', 'TIP_POS_END', 'TIP_CLICK', 'TIP_CLICK_HINT', 'ERR_TIPWORD', 'ERR_TIPTEXT', 'ERR_TIPFROM', 'ERR_TIPBOTH', 'TIP_FIRST', 'SEC_PANELS', 'SEC_BLOCK', 'SEC_STYLE',
        'SEC_BEHAVIOR', 'SECTION_DEFAULT', 'PANEL_TITLE', 'TAB_TITLE', 'TITLE_HINT', 'PANEL_ID', 'PANEL_ID_HINT',
        'PANEL_ACCENT', 'PANEL_OPEN', 'ADD_PANEL', 'ADD_TAB', 'UPDATE_PANEL', 'UPDATE_TAB', 'CANCEL_EDIT', 'EDIT',
        'REMOVE', 'MOVE_UP', 'MOVE_DOWN', 'OPEN_MARK', 'LIST_EMPTY', 'NAME', 'NAME_HINT', 'LOOK', 'SITE_DEFAULT',
        'SITE_DEFAULT_OF', 'DENSITY', 'ROUND', 'ICON', 'ACCENT', 'ACCENT_HINT', 'CLASS', 'CLASS_HINT', 'D_COMPACT',
        'D_COZY', 'D_ROOMY', 'R_NONE', 'R_SM', 'R_MD', 'R_PILL', 'I_CHEVRON', 'I_PLUS', 'I_CARET', 'I_FISH', 'I_NONE', 'ICONCUSTOM', 'ICONCUSTOM_HINT', 'ICONPOS', 'ICONPOS_START', 'ICONPOS_END', 'ROTATE', 'OFFSET', 'OFFSET_HINT', 'ERR_ICONCUSTOM', 'ERR_OFFSET', 'MODE',
        'MODE_SINGLE', 'MODE_MULTI', 'OPEN', 'OPEN_AS_SET', 'OPEN_NONE', 'OPEN_ALL', 'HEADING', 'POS', 'POS_TOP',
        'POS_START', 'POS_END', 'ALIGN', 'ALIGN_START', 'ALIGN_CENTER', 'ALIGN_END', 'ALIGN_FILL', 'MANUAL',
        'MANUAL_HINT', 'PHONE', 'PHONE_ACCORDION', 'PHONE_SCROLL', 'PHONE_MENU', 'PHONE_STACK', 'BP', 'BP_HINT',
        'LABEL', 'LABEL_HINT', 'ANIM', 'ANIM_SLIDE', 'ANIM_FADE', 'ANIM_SNAP', 'ANIM_SPARKLES', 'SEC_ARTICLES', 'FROM', 'FROM_HINT', 'FIELDS', 'FIELDS_HINT', 'ORDER', 'ORDER_ORDERING', 'ORDER_DATE', 'ORDER_TITLE', 'LIMIT', 'PANEL_FROM', 'PANEL_FROM_HINT', 'ERR_FROM', 'ERR_FIELDS', 'ERR_LIMIT', 'ERR_PANEL_FROM', 'WAYFIN', 'W_ON', 'W_GROUP', 'W_OFF', 'W_TABS', 'REMEMBER', 'HASH', 'SEARCH',
        'NUMBERED', 'CONTROLS', 'CONTROLS_HINT', 'COPYLINK', 'FLAG_ON', 'FLAG_OFF', 'BADGE', 'BADGE_HINT',
        'ERR_BADGE', 'PRINT_OFF', 'ERR_NAME', 'ERR_ACCENT', 'ERR_CLASS', 'ERR_LABEL', 'ERR_BP', 'ERR_TITLE_EMPTY',
        'ERR_TITLE_CHARS', 'ERR_ID', 'ERR_ID_DUP', 'PLACEHOLDER', 'YOUR_TAG', 'ADD_FIRST', 'COPY', 'COPIED',
        'COPY_FAILED', 'RESET', 'CANCEL', 'INSERT', 'PLUGIN_OFF', 'INSERT_COPIED', 'INSERT_FAILED',
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            'onEditorButtonsSetup' => 'onEditorButtonsSetup',
        ];
    }

    public function onEditorButtonsSetup(EditorButtonsSetupEvent $event): void
    {
        if (\in_array('pufferfish', $event->getDisabledButtons(), true) || !$this->canUse()) {
            return;
        }

        $doc = $this->getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();

        $wa->registerAndUseScript(
            'editor-button.pufferfish-insert',
            'media/plg_editors_xtd_pufferfish/js/insert.min.js',
            ['version' => '0.12.2'],
            ['type' => 'module'],
            ['editors']
        );

        $doc->addScriptOptions('plg_editors_xtd_pufferfish', [
            'pluginEnabled' => PluginHelper::isEnabled('content', 'pufferfish'),
            'defaults'      => $this->siteDefaults(),
        ]);

        foreach (self::JS_STRINGS as $key) {
            Text::script('PLG_EDITORS-XTD_PUFFERFISH_JS_' . $key);
        }

        $event->getButtonsRegistry()->add(new Button(
            'pufferfish',
            [
                'text'   => Text::_('PLG_EDITORS-XTD_PUFFERFISH_BUTTON_TEXT'),
                'icon'   => 'list',
                'action' => 'pufferfish-insert',
            ]
        ));
    }

    /** People who can write in articles or Custom HTML modules. */
    private function canUse(): bool
    {
        $user = $this->getApplication()->getIdentity();

        return $user && $user->id && (
            $user->authorise('core.create', 'com_content')
            || $user->authorise('core.edit', 'com_content')
            || $user->authorise('core.edit.own', 'com_content')
            || $user->authorise('core.edit', 'com_modules')
        );
    }

    /**
     * The content plugin's settings, so the popup can say what "site default" means.
     * Empty values when the content plugin isn't installed.
     *
     * @return array<string, string>
     */
    private function siteDefaults(): array
    {
        $plugin = PluginHelper::getPlugin('content', 'pufferfish');
        $p      = new Registry(\is_object($plugin) ? ($plugin->params ?? '') : '');
        $out    = [];

        foreach (
            [
                'look'     => 'look',
                'tabsLook' => 'tabs_look',
                'mode'     => 'mode',
                'heading'  => 'heading',
                'density'  => 'density',
                'round'    => 'round',
                'icon'     => 'icon',
                'iconpos'  => 'iconpos',
                'offset'   => 'offset',
                'fields'   => 'source_fields',
                'accent'   => 'accent',
                'phone'    => 'phone',
                'bp'       => 'bp',
                'align'    => 'align',
                'anim'     => 'anim',
                'tabsAnim' => 'tabs_anim',
                'tipLook'  => 'tip_look',
                'tipPos'   => 'tip_pos',
            ] as $key => $param
        ) {
            $out[$key] = (string) $p->get($param, '');
        }

        $out['rotate'] = $p->get('rotate', 1) ? 'on' : 'off';

        // The yes/no settings, shown as on or off.
        foreach (['remember', 'hash', 'numbered', 'controls', 'copylink'] as $flag) {
            $out[$flag] = $p->get($flag, 0) ? 'on' : 'off';
        }

        $out['wayfin'] = \in_array($p->get('wayfin', 'on'), ['on', 'group', 'off'], true) ? (string) $p->get('wayfin', 'on') : 'on';

        // Search is on when either of its layers is.
        $out['search'] = ($p->get('find', 1) || $p->get('highlight', 1)) ? 'on' : 'off';

        return $out;
    }
}
