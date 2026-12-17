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

/**
 * The migration helper's eyes: looks through a piece of text for markup that other accordion, tab, slider and tooltip tools
 * leave behind, so you know what is left to move over. It only reports; it never changes anything. It is a short list of
 * well-known patterns, not a promise to find everything. Contains no Joomla classes.
 */
final class Migrator implements NoteSource
{
    /** Each kind of find: code (for the language string), the pattern, and the LIKE words the database uses to narrow the search. */
    public const TERMS = [
        'ACCORDIONFAQ' => ['/\{accordionfaq\b/i', ['{accordionfaq']],
        'SLIDER'       => ['/\{\/?sliders?\b/i', ['{slider']],
        'TABEQ'        => ['/\{\/?tabs?\s*=|\{tab\s+name\s*=/i', ['{tab=', '{tabs=', '{tab name=']],
        'TOOLTIP'      => ['/\{\/?tooltip\b/i', ['{tooltip', '{/tooltip']],
        'BS_TOGGLE'    => ['/\bdata-(?:bs-)?toggle\s*=\s*["\']?(?:collapse|tab|pill|tooltip|popover)/i', ['data-bs-toggle', 'data-toggle']],
        'BS_CLASSES'   => ['/\bclass\s*=\s*["\'][^"\']*(?<![\w-])(?:nav-tabs|nav-pills|accordion|accordion-item|accordion-button|accordion-collapse|tab-pane|tab-content|collapse)(?![\w-])/i', ['nav-tabs', 'nav-pills', 'accordion', 'tab-pane', 'tab-content', 'collapse']],
        'JOOMLATAB'    => ['/<joomla-tab\b/i', ['<joomla-tab']],
        'DETAILS'      => ['/<details\b/i', ['<details']],
    ];

    /** @return string[] every LIKE word, for the database to narrow the rows */
    public static function likes(): array
    {
        $out = [];

        foreach (self::TERMS as $t) {
            foreach ($t[1] as $w) {
                $out[$w] = $w;
            }
        }

        return array_values($out);
    }

    /** @return array<int, array{code: string, args: array<int, string>}> each kind found once, with how many times */
    public function notes(string $html): array
    {
        $out = [];

        foreach (self::TERMS as $code => $t) {
            $n = preg_match_all($t[0], $html);

            if ($n) {
                $out[] = ['code' => $code, 'args' => [(string) $n]];
            }
        }

        return $out;
    }
}
