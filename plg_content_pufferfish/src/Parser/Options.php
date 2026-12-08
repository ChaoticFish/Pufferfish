<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Parser;

\defined('_JEXEC') or die;

/**
 * The option grammar shared by every tag:
 *
 *   flag, key=value, key="value, with spaces", key='value'
 *
 * Keys are case-insensitive and come back lowercase. A flag comes back as true.
 */
final class Options
{
    /**
     * Split $s on $sep, ignoring separators inside single or double quotes.
     *
     * @return string[]
     */
    public static function split(string $s, string $sep): array
    {
        $parts = [];
        $buf   = '';
        $quote = '';
        $len   = \strlen($s);

        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];

            if ($quote !== '') {
                $buf .= $c;

                if ($c === $quote) {
                    $quote = '';
                }

                continue;
            }

            if (($c === '"' || $c === "'") && ($buf === '' || preg_match('/[=\s]$/', $buf))) {
                $quote = $c;
                $buf  .= $c;
                continue;
            }

            if ($c === $sep) {
                $parts[] = $buf;
                $buf     = '';
                continue;
            }

            $buf .= $c;
        }

        $parts[] = $buf;

        return $parts;
    }

    /**
     * @return array{opts: array<string, string|true>, bad: string[]}
     */
    public static function parse(string $s): array
    {
        $opts = [];
        $bad  = [];

        foreach (self::split($s, ',') as $raw) {
            $raw = trim($raw);

            if ($raw === '') {
                continue;
            }

            if (!preg_match('/^([A-Za-z][A-Za-z0-9_-]*)(?:\s*=\s*(.*))?$/s', $raw, $m)) {
                $bad[] = $raw;
                continue;
            }

            $key = strtolower($m[1]);

            if (!isset($m[2])) {
                $opts[$key] = true;
                continue;
            }

            $val = trim($m[2]);

            if (\strlen($val) >= 2 && ($val[0] === '"' || $val[0] === "'") && substr($val, -1) === $val[0]) {
                $val = substr($val, 1, -1);
            }

            $opts[$key] = $val;
        }

        return ['opts' => $opts, 'bad' => $bad];
    }
}
