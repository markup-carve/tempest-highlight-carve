<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * A table row (C2-B-166, C2-B-167, C2-B-169): it ends with a pipe, row attributes glued to that pipe or one space
 * behind it, or a trailing comment. An escaped pipe and one in a code span separate no cells.
 */
final class TableRow
{
    private const string TAIL = '/\G(?: ?(?:' . LineShape::ATTRIBUTE_BLOCK . ')+)?(?:[ \t]+%%[^|]*)?[ \t]*\r?$/';

    /**
     * The offsets of the cell separators in `$line`, the closing one included, or null where it is no row.
     *
     * @return list<int>|null
     */
    public static function separators(string $line): ?array
    {
        $start = strspn($line, " \t");
        if (($line[$start] ?? '') !== '|') {
            return null;
        }
        $separators = [$start];
        $length = strlen($line);
        $at = $start;
        while (true) {
            $at++;
            $at += strcspn($line, '|\\`', $at);
            if ($at >= $length) {
                break;
            }
            if ($line[$at] === '\\') {
                $at++;
            } elseif ($line[$at] === '`') {
                $run = strspn($line, '`', $at);
                $at = (LineShape::codeSpanEnd($line, $at + $run, $run) ?? $at + $run) - 1;
            } else {
                $separators[] = $at;
                if (preg_match('/\G ?\{/', $line, $match, 0, $at + 1) && preg_match(self::TAIL, $line, $match, 0, $at + 1)) {
                    return $separators;
                }
            }
        }

        return count($separators) > 1 && preg_match(self::TAIL, $line, $match, 0, end($separators) + 1) ? $separators : null;
    }
}
