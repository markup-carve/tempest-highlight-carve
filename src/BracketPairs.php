<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The brackets that pair on one line, outside escapes and code spans.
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
        $stack = [];
        $closers = [];
        $length = strlen($content);
        for ($i = 0; $i < $length; $i++) {
            $i += strcspn($content, "\\`\n[]", $i);
            $char = $content[$i] ?? '';
            if ($char === '\\' && $i + 1 < $length && $content[$i + 1] !== "\n") {
                $i++;
            } elseif ($char === '`') {
                $run = strspn($content, '`', $i);
                $needle = str_repeat('`', $run);
                $next = $i + $run;
                $lineEnd = strpos($content, "\n", $next);
                $lineEnd = $lineEnd === false ? $length : $lineEnd;
                while (($close = strpos($content, $needle, $next)) !== false && $close < $lineEnd) {
                    $after = $close + $run;
                    if (
                        ($close === 0 || $content[$close - 1] !== '`')
                        && ($after >= $length || $content[$after] !== '`')
                    ) {
                        $i = $after - 1;

                        continue 2;
                    }
                    $next = $after;
                }
                $i += $run - 1;
            } elseif ($char === "\n") {
                $stack = [];
            } elseif ($char === '[') {
                $stack[] = $i;
            } elseif ($char === ']' && $stack !== []) {
                $closers[array_pop($stack)] = $i;
            }
        }

        return $closers;
    }
}
