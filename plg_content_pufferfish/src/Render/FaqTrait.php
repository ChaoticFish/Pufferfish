<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.11.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Render;

use ChaoticFishDesign\Plugin\Content\Pufferfish\Parser\Container;
use ChaoticFishDesign\Plugin\Content\Pufferfish\Support\Text;

\defined('_JEXEC') or die;

/**
 * schema=faq: a FAQPage block of JSON-LD after an accordion, built only from the panels that are on the page (closed
 * panels are in the page text and open with one click). Off unless the site setting is on AND the tag asks for it.
 * One FAQPage per page: a second block gets a note and no markup.
 */
trait FaqTrait
{
    private bool $faqDone = false;

    /** The JSON-LD script for a block, or '' (with a note in $out when something needs saying). */
    private function faq(Container $c, string $look, string &$out): string
    {
        if (!isset($c->opts['schema'])) {
            return '';
        }

        $v = $c->opts['schema'];

        if ($v !== true && strtolower((string) $v) !== 'faq') {
            $out .= $this->note('BAD_VALUE', ['schema', (string) $v]);

            return '';
        }

        if (!$this->d['faq_markup']) {
            $out .= $this->note('FAQ_OFF', []);

            return '';
        }

        if ($this->faqDone) {
            $out .= $this->note('FAQ_SECOND', []);

            return '';
        }

        $entities = [];

        foreach ($c->items as $item) {
            $q = trim(Text::plain($item->title));
            $a = trim($this->faqAnswer($this->parts($item->parts, 'plain', $look)));

            if ($q !== '' && $a !== '' && $q !== 'Untitled') {
                $entities[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
            }
        }

        if (!$entities) {
            $out .= $this->note('FAQ_EMPTY', []);

            return '';
        }

        $this->faqDone = true;

        $json = json_encode(
            ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );

        return '<script type="application/ld+json">' . $json . '</script>';
    }

    /** Answer text with only the HTML Google accepts (headings, p, div, br, lists, b, strong, i, em, and links), no attributes but href. */
    private function faqAnswer(string $html): string
    {
        $html = (string) preg_replace('~<span class="pf-note">.*?</span>~s', '', $html);
        $html = (string) preg_replace('~<(script|style|template|noscript)\b[^>]*>.*?</\1>~is', '', $html);
        $html = strip_tags($html, '<h1><h2><h3><h4><h5><h6><p><div><br><ul><ol><li><b><strong><i><em><a>');

        $html = (string) preg_replace_callback('~<a\s[^>]*>~i', static function (array $m): string {
            if (preg_match('~\shref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $m[0], $h)) {
                $href = trim(html_entity_decode($h[1] !== '' ? $h[1] : ($h[2] ?? ''), ENT_QUOTES, 'UTF-8'));

                $scheme = preg_match('~^\s*([a-z][a-z0-9+.-]*):~i', $href, $sc) ? strtolower($sc[1]) : '';

                if ($href !== '' && ($scheme === '' || \in_array($scheme, ['http', 'https', 'mailto', 'tel'], true))) {
                    return '<a href="' . Text::esc($href) . '">';
                }
            }

            return '<a>';
        }, $html);

        $html = (string) preg_replace('~<(h[1-6]|p|div|ul|ol|li|b|strong|i|em)\b[^>]*>~i', '<$1>', $html);
        $html = (string) preg_replace('~<br\b[^>]*>~i', '<br>', $html);
        $html = (string) preg_replace('~<a>(.*?)</a>~is', '$1', $html);

        return trim((string) preg_replace('~\s+~', ' ', $html));
    }
}
