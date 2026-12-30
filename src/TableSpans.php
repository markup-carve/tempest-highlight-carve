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
            $rows = array_map(static fn (array|int $row): array|int => is_int($row) ? $row : self::cells($content, $row), $separators);
            $groups = self::groups($rows, self::values($attributes));
            $above = [];
            $index = 0;
            foreach ($rows as $cells) {
                if (is_int($cells)) {
                    $above = self::extend($above, $cells);

                    continue;
                }
                [$above, $found] = self::place($cells, isset($groups[$index++]) ? [] : $above);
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
     * The row above with the cells that a continuation row adds past its last column (C2-B-176).
     *
     * @param array<int, array{start: int, width: int, above: bool}> $row
     * @param int $width
     *
     * @return array<int, array{start: int, width: int, above: bool}>
     */
    private static function extend(array $row, int $width): array
    {
        for ($column = count($row); $column < $width; $column++) {
            $row[$column] = ['start' => $column, 'width' => 1, 'above' => false];
        }

        return $row;
    }

    /**
     * @return array<string, string>
     */
    private static function values(string $attributes): array
    {
        $values = [];
        preg_match_all('/' . LineShape::ATTRIBUTE_PART . '/', $attributes, $parts);
        foreach ($parts[0] as $part) {
            [$key, $value] = explode('=', $part, 2) + [1 => ''];
            $values[$key] = trim($value, '"\'');
        }

        return $values;
    }

    /**
     * The rows that start a body or foot, as keys (C2-B-174, C2-B-210).
     *
     * @param list<list<array{header: bool, mark: string, at: int}>|int> $rows
     * @param array<string, string> $values
     *
     * @return array<int, true>
     */
    private static function groups(array $rows, array $values): array
    {
        $total = count(array_filter($rows, is_array(...)));
        $head = min($total, self::count($values['header-rows'] ?? null) ?? self::headRows($rows));
        $foot = min(self::count($values['footer-rows'] ?? null) ?? 0, $total - $head);

        return [$head => true, $total - $foot => true] + self::bodies($values, $head, $total - $head - $foot);
    }

    private static function count(?string $value): ?int
    {
        return $value === null || ($value !== '' && !ctype_digit($value)) ? null : (int)($value === '' ? 1 : $value);
    }

    /**
     * The rows that start a declared body. Counts that do not add up to `$rows` declare none.
     *
     * @param array<string, string> $values
     * @param int $start
     * @param int $rows
     *
     * @return array<int, true>
     */
    private static function bodies(array $values, int $start, int $rows): array
    {
        $counts = self::counts($values['body-rows'] ?? '');
        $headers = isset($values['body-header-rows']) ? self::counts($values['body-header-rows']) : array_fill(0, count($counts), 0);
        if ($counts === [] || count($headers) !== count($counts) || array_sum($counts) + array_sum($headers) !== $rows) {
            return [];
        }
        $starts = [];
        foreach ($counts as $body => $count) {
            $starts[$start] = true;
            $start += $count + $headers[$body];
        }

        return $starts;
    }

    /**
     * @return list<int>
     */
    private static function counts(string $list): array
    {
        return preg_match('/^ *[0-9]+ *(?:, *[0-9]+ *)*$/', $list) === 1 ? array_map(intval(...), explode(',', $list)) : [];
    }

    /**
     * The leading rows with a header cell and no data cell (C2-B-178).
     *
     * @param list<list<array{header: bool, mark: string, at: int}>|int> $rows
     */
    private static function headRows(array $rows): int
    {
        $above = [];
        $head = 0;
        foreach ($rows as $cells) {
            if (is_int($cells)) {
                $above = self::extend($above, $cells);

                continue;
            }
            [$above, $marks] = self::place($cells, $above);
            $data = array_filter($cells, static fn (array $cell, int $column): bool => !$cell['header'] && !isset($marks[$column]), ARRAY_FILTER_USE_BOTH);
            if ($data !== [] || !in_array(true, array_column($cells, 'header'), true)) {
                break;
            }
            $head++;
        }

        return $head;
    }
}
