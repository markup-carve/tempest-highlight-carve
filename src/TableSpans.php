<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The span marks of tables that join a cell (C2-B-172 to C2-B-174).
 */
final class TableSpans
{
    private const string CELL = '/^(?<header>=(?=[ \t{<>?~]|$))?(?:' . LineShape::CELL_ALIGNMENT . ')?(?:' . LineShape::ATTRIBUTE_BLOCK . ')*+[ \t]*(?:(?<mark>[<^])[ \t]*$)?/';

    /**
     * @return list<int>
     */
    public static function marks(string $content): array
    {
        $marks = [];
        foreach (LineShape::tables($content) as ['attributes' => $attributes, 'rows' => $separators]) {
            $rows = array_map(static fn (array $row): array => self::cells($content, $row), $separators);
            $groups = self::groups($rows, $attributes);
            $above = [];
            foreach ($rows as $index => $cells) {
                [$above, $found] = self::place($cells, isset($groups[$index]) ? [] : $above);
                array_push($marks, ...array_values($found));
            }
        }

        return $marks;
    }

    /**
     * @param string $content
     * @param list<int> $separators
     *
     * @return list<array{header: bool, mark: string, at: int}>
     */
    private static function cells(string $content, array $separators): array
    {
        $cells = [];
        $last = array_pop($separators);
        foreach ($separators as $index => $separator) {
            $end = $separators[$index + 1] ?? $last;
            preg_match(self::CELL, substr($content, $separator + 1, $end - $separator - 1), $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
            $cells[] = ['header' => isset($match['header'][0]), 'mark' => $match['mark'][0] ?? '', 'at' => $separator + 1 + ($match['mark'][1] ?? 0)];
        }

        return $cells;
    }

    /**
     * Each column of a row as the column its cell starts in, the width of that cell and whether the row above holds it,
     * and the marks that join, by column.
     *
     * @param list<array{header: bool, mark: string, at: int}> $cells
     * @param array<int, array{start: int, width: int, above: bool}> $above
     *
     * @return array{array<int, array{start: int, width: int, above: bool}>, array<int, int>}
     */
    private static function place(array $cells, array $above): array
    {
        $row = $marks = [];
        foreach ($cells as $column => ['mark' => $mark, 'at' => $at]) {
            $left = $row[$column - 1] ?? null;
            if ($mark === '<' && $left !== null && !$left['above']) {
                $marks[$column] = $at;
                $row[$column] = $left;
                $first = $left['start'];
                $row[$first] = ['start' => $first, 'width' => $column - $first + 1, 'above' => false];
            } elseif ($mark === '^' && isset($above[$column]) && $above[$column]['start'] === $column && $above[$column]['width'] === 1) {
                $marks[$column] = $at;
                $row[$column] = ['start' => $column, 'width' => 1, 'above' => true];
            } else {
                $row[$column] = ['start' => $column, 'width' => 1, 'above' => false];
            }
        }

        return [$row, $marks];
    }

    /**
     * The rows that start a body or foot, as keys. `body-rows` is not read: it takes a list of counts.
     *
     * @param list<list<array{header: bool, mark: string, at: int}>> $rows
     * @param string $attributes
     *
     * @return array<int, true>
     */
    private static function groups(array $rows, string $attributes): array
    {
        $total = count($rows);
        $head = min($total, self::count($attributes, 'header') ?? self::headRows($rows));

        return [$head => true, $total - min(self::count($attributes, 'footer') ?? 0, $total - $head) => true];
    }

    private static function count(string $attributes, string $group): ?int
    {
        if (preg_match('/[{ ]' . $group . '-rows(?:=(["\']?)([0-9]*)\1)?(?=[ }])/', $attributes, $match) !== 1) {
            return null;
        }

        return ($match[2] ?? '') === '' ? 1 : (int)$match[2];
    }

    /**
     * The leading rows with a header cell and no data cell (C2-B-178).
     *
     * @param list<list<array{header: bool, mark: string, at: int}>> $rows
     */
    private static function headRows(array $rows): int
    {
        $above = [];
        foreach ($rows as $index => $cells) {
            [$above, $marks] = self::place($cells, $above);
            $data = array_filter($cells, static fn (array $cell, int $column): bool => !$cell['header'] && !isset($marks[$column]), ARRAY_FILTER_USE_BOTH);
            if ($data !== [] || !in_array(true, array_column($cells, 'header'), true)) {
                return $index;
            }
        }

        return count($rows);
    }
}
