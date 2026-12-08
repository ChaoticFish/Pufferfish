<?php

/**
 * @package     Pufferfish
 * @subpackage  plg_content_pufferfish
 * @version     0.12.1
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 */

namespace ChaoticFishDesign\Plugin\Content\Pufferfish\Source;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Articles from Joomla's own tables, with the same visibility rules Chaos Filet uses: published,
 * inside its publish dates, category published, and article and category open to the visitor's view levels.
 * An article that is the page being shown, or one already being pulled, is never pulled again.
 */
final class JoomlaSource implements ArticleSource
{
    /** Most nested pulls when the text is passed through content plugins. */
    private const MAX_DEPTH = 3;

    private int $hostId = 0;

    /** @var int[] */
    private array $stack = [];

    /** @var array<int, array<string, mixed>|null> */
    private array $rows = [];

    /** @var array<string, array{0: int|null, 1: int}> */
    private array $aliases = [];

    /** @var array<int, array<string, \stdClass>> */
    private array $customFields = [];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly CMSApplicationInterface $app,
        private readonly Registry $params
    ) {
    }

    /** The article being shown, so a panel can't pull the page into itself. */
    public function setHost(int $id): void
    {
        $this->hostId = $id;
    }

    public function host(): int
    {
        return $this->hostId;
    }

    public function fetch(string $ref, array $fields): array
    {
        $none = ['ok' => false, 'id' => 0, 'title' => '', 'alias' => '', 'html' => '', 'note' => '', 'args' => []];

        [$id, $count] = $this->resolve($ref);
        $row          = $id !== null ? $this->row($id) : null;

        if ($row === null) {
            return ['note' => 'ART_NOT_FOUND', 'args' => [$ref]] + $none;
        }

        $id = (int) $row['id'];

        if ($id === $this->hostId || \in_array($id, $this->stack, true) || \count($this->stack) >= self::MAX_DEPTH) {
            return ['note' => 'ART_LOOP', 'args' => [(string) $id]] + $none;
        }

        $why = Fields::blocked($row, Factory::getDate()->toSql(), $this->levels());

        if ($why !== '') {
            return ['note' => 'ART_' . $why, 'args' => [(string) $id]] + $none;
        }

        $this->stack[] = $id;

        try {
            $html = Fields::render($row, $fields, [
                'url'     => $this->url($row),
                'base'    => Uri::root(true) . '/',
                'limit'   => (int) $this->params->get('excerpt_limit', 40),
                'more'    => Text::_('PLG_CONTENT_PUFFERFISH_READ_MORE'),
                'custom'  => fn (string $alias): string => $this->customField($row, $alias),
                'process' => fn (string $h): string => $this->process($h, $row),
            ]);
        } finally {
            array_pop($this->stack);
        }

        return [
            'ok'    => true,
            'id'    => $id,
            'title' => (string) $row['title'],
            'alias' => (string) $row['alias'],
            'html'  => $html,
            'note'  => $count > 1 ? 'ART_AMBIGUOUS' : '',
            'args'  => $count > 1 ? [$ref, (string) $count, (string) $id] : [],
        ];
    }

    public function category(string $alias, string $order, int $limit): array
    {
        $db     = $this->db;
        $levels = $this->levels();
        $now    = Factory::getDate()->toSql();

        $query = $db->createQuery()
            ->select($db->quoteName('c.id'))
            ->from($db->quoteName('#__categories', 'c'))
            ->where($db->quoteName('c.alias') . ' = :alias')
            ->where($db->quoteName('c.extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('c.published') . ' = 1')
            ->whereIn($db->quoteName('c.access'), $levels)
            ->bind(':alias', $alias)
            ->order($db->quoteName('c.id') . ' ASC');

        $catId = (int) $db->setQuery($query, 0, 1)->loadResult();

        if ($catId === 0) {
            return ['refs' => [], 'note' => 'ART_CAT_NOT_FOUND', 'args' => [$alias]];
        }

        $query = $db->createQuery()
            ->select($db->quoteName('a.id'))
            ->from($db->quoteName('#__content', 'a'))
            ->where($db->quoteName('a.catid') . ' = :cat')
            ->where($db->quoteName('a.state') . ' = 1')
            ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :now1)')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :now2)')
            ->whereIn($db->quoteName('a.access'), $levels)
            ->bind(':cat', $catId, ParameterType::INTEGER)
            ->bind(':now1', $now)
            ->bind(':now2', $now);

        if (Multilanguage::isEnabled()) {
            $query->whereIn($db->quoteName('a.language'), [$this->app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        if ($order === 'date') {
            $query->order($db->quoteName('a.publish_up') . ' DESC')->order($db->quoteName('a.id') . ' DESC');
        } elseif ($order === 'title') {
            $query->order($db->quoteName('a.title') . ' ASC');
        } else {
            $query->order($db->quoteName('a.ordering') . ' ASC')->order($db->quoteName('a.id') . ' ASC');
        }

        $ids = $db->setQuery($query, 0, max(1, $limit))->loadColumn() ?: [];

        return ['refs' => array_map('strval', $ids), 'note' => '', 'args' => []];
    }

    /** @return int[] */
    private function levels(): array
    {
        return array_map('intval', $this->app->getIdentity()->getAuthorisedViewLevels());
    }

    /**
     * A reference to an article id: a number, an alias, or category-alias/article-alias. Aliases are only unique
     * within a category, so several can match; the lowest id wins and editors are told.
     *
     * @return array{0: int|null, 1: int}
     */
    private function resolve(string $ref): array
    {
        if (ctype_digit($ref)) {
            return [(int) $ref > 0 ? (int) $ref : null, 1];
        }

        return $this->aliases[$ref] ??= $this->lookupAlias($ref);
    }

    /** @return array{0: int|null, 1: int} */
    private function lookupAlias(string $ref): array
    {
        $catAlias = null;
        $alias    = $ref;

        if (strpos($ref, '/') !== false) {
            [$catAlias, $alias] = explode('/', $ref, 2);
        }

        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName('a.id'))
            ->from($db->quoteName('#__content', 'a'))
            ->where($db->quoteName('a.alias') . ' = :alias')
            ->bind(':alias', $alias)
            ->order($db->quoteName('a.id') . ' ASC');

        if ($catAlias !== null) {
            $query->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
                ->where($db->quoteName('c.alias') . ' = :calias')
                ->bind(':calias', $catAlias);
        }

        if (Multilanguage::isEnabled()) {
            $query->whereIn($db->quoteName('a.language'), [$this->app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        $ids = $db->setQuery($query)->loadColumn() ?: [];

        return [$ids ? (int) $ids[0] : null, \count($ids)];
    }

    /** @return array<string, mixed>|null */
    private function row(int $id): ?array
    {
        if (\array_key_exists($id, $this->rows)) {
            return $this->rows[$id];
        }

        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName([
                'a.id', 'a.title', 'a.alias', 'a.introtext', 'a.fulltext', 'a.images', 'a.attribs', 'a.state',
                'a.access', 'a.catid', 'a.publish_up', 'a.publish_down', 'a.language', 'a.created_by',
            ]))
            ->select($db->quoteName('c.published', 'category_published'))
            ->select($db->quoteName('c.access', 'category_access'))
            ->from($db->quoteName('#__content', 'a'))
            ->join('LEFT', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
            ->where($db->quoteName('a.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $obj = $db->setQuery($query)->loadObject();

        return $this->rows[$id] = $obj ? (array) $obj : null;
    }

    /** @param array<string, mixed> $row */
    private function url(array $row): string
    {
        try {
            return Route::_(RouteHelper::getArticleRoute($row['id'] . ':' . $row['alias'], (int) $row['catid'], (string) $row['language']));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** @param array<string, mixed> $row */
    private function customField(array $row, string $alias): string
    {
        $id = (int) $row['id'];

        if (!isset($this->customFields[$id])) {
            $this->customFields[$id] = [];
            $item                    = (object) $row;

            foreach (FieldsHelper::getFields('com_content.article', $item, true) as $field) {
                $this->customFields[$id][(string) $field->name] = $field;
            }
        }

        $f = $this->customFields[$id][$alias] ?? null;

        return $f !== null ? (string) ($f->value ?? '') : '';
    }

    /** Pulled text goes through the other content plugins only when the setting allows it. */
    private function process(string $html, array $row): string
    {
        if ($html === '' || !(bool) $this->params->get('process_plugins', 0)) {
            return $html;
        }

        $item           = new \stdClass();
        $item->id       = (int) $row['id'];
        $item->catid    = (int) $row['catid'];
        $item->title    = (string) $row['title'];
        $item->alias    = (string) $row['alias'];
        $item->language = (string) $row['language'];
        $item->access   = (int) $row['access'];
        $item->text     = $html;

        $this->app->getDispatcher()->dispatch(
            'onContentPrepare',
            new ContentPrepareEvent('onContentPrepare', [
                'context' => 'com_content.article',
                'subject' => $item,
                'params'  => new Registry((string) ($row['attribs'] ?? '')),
                'page'    => 0,
            ])
        );

        return (string) $item->text;
    }
}
