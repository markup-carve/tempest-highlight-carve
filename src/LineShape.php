<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Line checks the flat 0.2 line-shape patterns share.
 */
final class LineShape
{
    /**
     * The offset in `$rest`, the text after an opening `[`, of the `]` that closes it: brackets nest, a backslash
     * escapes one, and a code span hides them (C2-B-238).
     */
    public static function closingBracket(string $rest): ?int
    {
        $depth = 0;
        $length = strlen($rest);
        for ($i = 0; $i < $length; $i++) {
            $char = $rest[$i];
            if ($char === '\\') {
                $i++;
            } elseif ($char === '`') {
                $run = strspn($rest, '`', $i);
                $close = self::codeSpanEnd($rest, $i + $run, $run);
                $i = $close === null ? $i + $run - 1 : $close - 1;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            }
        }

        return null;
    }

    /**
     * Whether the line that starts at `$lineStart` would be a lazy line of a paragraph on the line above: that line,
     * after the same quote markers, holds text that is no heading, attribute line or fence.
     */
    public static function continuesParagraph(string $content, int $lineStart, string $prefix): bool
    {
        if ($lineStart === 0) {
            return false;
        }
        $before = substr($content, 0, $lineStart - 1);
        $newline = strrpos($before, "\n");
        $previous = $newline === false ? $before : substr($before, $newline + 1);
        $quotes = substr_count($prefix, '>');
        $previous = (string)preg_replace('/^[ \\t]*(?:>[ \\t]?){0,' . $quotes . '}/', '', $previous);

        return trim($previous) !== ''
            && preg_match('/^[ \\t]*(?:#{1,6}|={1,6})[ \\t]/', $previous) !== 1
            && preg_match('/^[ \\t]*\\{[^}\\n]*\\}[ \\t]*$/', $previous) !== 1
            && preg_match('/^[ \\t]*(?:`{3,}|:{3,}|%{3,})/', $previous) !== 1;
    }

    private static function codeSpanEnd(string $text, int $from, int $run): ?int
    {
        $needle = str_repeat('`', $run);
        while (($at = strpos($text, $needle, $from)) !== false) {
            $after = $at + $run;
            if (($at === 0 || $text[$at - 1] !== '`') && ($after >= strlen($text) || $text[$after] !== '`')) {
                return $after;
            }
            $from = $after;
        }

        return null;
    }
}
