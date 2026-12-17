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
 * Goes through the site's text a batch at a time so one request never takes long. Each call checks one batch and
 * says where to start next. Contains no Joomla classes.
 */
final class Scanner
{
    /** @var callable(string, array): string turns a note into a sentence */
    private $message;

    public function __construct(private RowSource $rows, private NoteSource $checker, callable $message, private int $limit = 100)
    {
        $this->message = $message;
    }

    /**
     * @return array{done: bool, phase: string, after: int, scanned: int, total: int, items: array<int, array<string, mixed>>}
     */
    public function step(string $phase = '', int $after = 0): array
    {
        $phases = $this->rows->phases();
        $phase  = \in_array($phase, $phases, true) ? $phase : $phases[0];
        $after  = max(0, $after);
        $total  = 0;

        if ($after === 0 && $phase === $phases[0]) {
            foreach ($phases as $ph) {
                $total += $this->rows->count($ph);
            }
        }

        $rows  = $this->rows->rows($phase, $after, $this->limit);
        $items = [];

        foreach ($rows as $row) {
            $notes = $this->checker->notes($row['text']);

            if (!$notes) {
                continue;
            }

            $items[] = [
                'phase' => $phase,
                'id'    => $row['id'],
                'title' => $row['title'],
                'edit'  => $this->rows->editUrl($phase, $row['id']),
                'notes' => array_map(fn (array $n): array => ['code' => $n['code'], 'text' => (string) ($this->message)($n['code'], $n['args'])], $notes),
            ];
        }

        $next  = $phase;
        $cursor = $after;
        $done  = false;

        if (\count($rows) >= $this->limit) {
            $cursor = (int) end($rows)['id'];
        } else {
            $i = array_search($phase, $phases, true);

            if (isset($phases[$i + 1])) {
                $next   = $phases[$i + 1];
                $cursor = 0;
            } else {
                $done = true;
            }
        }

        return ['done' => $done, 'phase' => $next, 'after' => $cursor, 'scanned' => \count($rows), 'total' => $total, 'items' => $items];
    }
}
