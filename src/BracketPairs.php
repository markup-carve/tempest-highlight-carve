<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The brackets that pair in one inline content, outside escapes, code spans and comments.
 */
final class BracketPairs
{
    /**
     * The offset of each closing bracket, by the offset of its opening one.
     *
     * @return array<int, int>
     */
    public static function closers(string $content): array
    {
        $stack = $closers = [];
        $states = LineShape::states($content);
        $comments = array_column(LineShape::inline($content)->comments, 0, 1);
        $joined = LineShape::joinedLines($content);
        $length = strlen($content);
        $end = $comment = -1;
        $runs = $next = [];
        for ($i = 0; $i < $length; $i++) {
            $i += strcspn($content, '\\`{%[]', $i);
            if ($i > $end) {
                $stack = $next = [];
                $newline = $i === 0 ? false : strrpos($content, "\n", $i - $length - 1);
                $end = self::contentEnd($content, $i, $joined);
                if ($states[$newline === false ? 0 : $newline + 1]['opaque']) {
                    $i = $end;

                    continue;
                }
                $runs = self::backtickRuns(substr($content, $i, $end - $i), $i);
            }
            $char = $content[$i] ?? '';
            if ($char === '\\') {
                $i++;
            } elseif ($char === '`') {
                $run = strspn($content, '`', $i);
                $next[$run] ??= 0;
                while (($runs[$run][$next[$run]] ?? $length) <= $i) {
                    $next[$run]++;
                }
                $close = $runs[$run][$next[$run]] ?? $length;
                $i = ($close < $end ? $close : $i) + $run - 1;
            } elseif ($char === '{' && ($content[$i + 1] ?? '') === '%') {
                if ($comment < $i + 2) {
                    $comment = strpos($content, '%}', $i + 2) ?: $length;
                }
                $i = $comment < $end ? $comment + 1 : $i + 1;
            } elseif ($char === '%' && isset($comments[$i])) {
                $i += strlen($comments[$i]) - 1;
                if (($content[$i + 1] ?? '') === '|') {
                    $stack = [];
                }
            } elseif ($char === '[') {
                $stack[] = $i;
            } elseif ($char === ']' && $stack !== []) {
                $closers[array_pop($stack)] = $i;
            }
        }

        return $closers;
    }

    /**
     * @return array<int, list<int>>
     */
    private static function backtickRuns(string $text, int $start): array
    {
        $runs = [];
        preg_match_all('/`++/', $text, $found, PREG_OFFSET_CAPTURE);
        foreach ($found[0] as [$run, $at]) {
            $runs[strlen($run)][] = $start + $at;
        }

        return $runs;
    }

    /**
     * The end of the inline content that holds the byte at `$at`.
     *
     * @param string $content
     * @param int $at
     * @param array<int, true> $joined
     */
    private static function contentEnd(string $content, int $at, array $joined): int
    {
        do {
            $end = strpos($content, "\n", min($at, strlen($content)));
            $at = (int)$end + 1;
        } while ($end !== false && isset($joined[$at]));

        return $end === false ? strlen($content) : $end;
    }
}
