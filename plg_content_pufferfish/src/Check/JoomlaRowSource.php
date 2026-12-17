<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.13.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Check;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Articles (introtext and fulltext, not in the trash) and Custom HTML modules, narrowed in the database to rows that
 * mention one of our tags. Only syntax-checked outside Joomla: there is no database here to run it on.
 */
final class JoomlaRowSource implements RowSource
{
    private const LIKES = ['{accordion', '{tabs', '{panel', '{tab ', '{tip ', '{/accordion', '{/tabs'];

    /** @param string[]|null $likes words a row must contain to be read; the Pufferfish tag words when left out */
    public function __construct(private DatabaseInterface $db, private ?array $likes = null)
    {
    }

    public function phases(): array
    {
        return ['article', 'module'];
    }

    public function count(string $phase): int
    {
        $query = $this->base($phase)->clear('select')->select('COUNT(*)');

        $this->db->setQuery($query);

        return (int) $this->db->loadResult();
    }

    public function rows(string $phase, int $after, int $limit): array
    {
        $db    = $this->db;
        $query = $this->base($phase)
            ->where($db->quoteName('id') . ' > ' . (int) $after)
            ->order($db->quoteName('id') . ' ASC');

        $db->setQuery($query, 0, $limit);

        $out = [];

        foreach ((array) $db->loadObjectList() as $r) {
            $out[] = [
                'id'    => (int) $r->id,
                'title' => (string) $r->title,
                'text'  => $phase === 'article' ? (string) $r->introtext . "\n" . (string) $r->fulltext : (string) $r->content,
            ];
        }

        return $out;
    }

    public function editUrl(string $phase, int $id): string
    {
        return $phase === 'article'
            ? 'index.php?option=com_content&task=article.edit&id=' . $id
            : 'index.php?option=com_modules&task=module.edit&id=' . $id;
    }

    private function base(string $phase)
    {
        $db    = $this->db;
        $query = $db->getQuery(true);
        $likes = [];

        if ($phase === 'article') {
            $query->select($db->quoteName(['id', 'title', 'introtext', 'fulltext']))
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('state') . ' != -2');

            foreach ($this->likes ?? self::LIKES as $like) {
                $likes[] = $db->quoteName('introtext') . ' LIKE ' . $db->quote('%' . $like . '%');
                $likes[] = $db->quoteName('fulltext') . ' LIKE ' . $db->quote('%' . $like . '%');
            }
        } else {
            $query->select($db->quoteName(['id', 'title', 'content']))
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote('mod_custom'))
                ->where($db->quoteName('published') . ' != -2');

            foreach ($this->likes ?? self::LIKES as $like) {
                $likes[] = $db->quoteName('content') . ' LIKE ' . $db->quote('%' . $like . '%');
            }
        }

        return $query->where('(' . implode(' OR ', $likes) . ')');
    }
}
