<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Line checks the flat 0.2 line-shape patterns share.
 */
final class LineShape
{
    /**
     * An attribute part other than an id (C2-I-029 to C2-I-033): a class, a language, a key=value pair or a bare
     * key, whose key is not `id`.
     *
     * @var string
     */
    public const NON_ID_PART = '(?:\\.[A-Za-z0-9_-]+|:(?:[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)?'
        . '|(?!(?i:id)(?:=|[\\s}]))[A-Za-z_][A-Za-z0-9_-]*=(?:"(?:\\\\.|[^"\\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\\n])*\'|[^\\s"\'\\\\|}]+)'
        . '|(?!(?i:id)(?:=|[\\s}]))[A-Za-z][A-Za-z0-9_-]*)';

    /**
     * Any attribute part, an id included.
     *
     * @var string
     */
    public const ATTRIBUTE_PART = '(?:#[A-Za-z0-9_-]+|(?i:id)=(?:"[^"\\n]*"|\'[^\'\\n]*\'|[^\\s}]+)|(?i:id)(?=[\\s}])|' . self::NON_ID_PART . ')';

    /**
     * A whole attribute block (C2-I-028).
     *
     * @var string
     */
    public const ATTRIBUTE_BLOCK = '\\{[ \\t]*' . self::ATTRIBUTE_PART . '(?:[ \\t]+' . self::ATTRIBUTE_PART . ')*[ \\t]*\\}';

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
     * after the same quote markers, holds text that is no heading, attribute line, fence, leaf extension line or
     * snippet definition. Below a list item, a line that starts a sibling item is no lazy line.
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
        // A quote marker the line above does not have starts a new block.
        if ($quotes > strspn(str_replace([' ', "\t"], '', $previous), '>')) {
            return false;
        }
        $previous = (string)preg_replace('/^[ \\t]*(?:>[ \\t]?){0,' . $quotes . '}/', '', $previous);

        $marker = '[ \\t]*(?:[-*+]|\\d+[.)]|:|\\[\\^[^\\]\\n]+\\]:)[ \\t]';
        if (preg_match('/' . $marker . '/', $prefix) === 1 && preg_match('/^' . $marker . '/', $previous) === 1) {
            return false;
        }

        return trim($previous) !== ''
            && preg_match('/^[ \\t]*(?:#{1,6}|={1,6})[ \\t]/', $previous) !== 1
            && preg_match('/^[ \\t]*\\{[^}\\n]*\\}[ \\t]*$/', $previous) !== 1
            && preg_match('/^[ \\t]*(?:`{3,}|:{3,}|%{3,})/', $previous) !== 1
            && preg_match('/^[ \\t]*::[A-Za-z_][A-Za-z0-9_-]*\\[[^\\n]*\\](?:\\{[^}\\n]*\\})*[ \\t]*$/', $previous) !== 1
            && preg_match('/^\\{\\$[A-Za-z0-9_][^}\\n]*\\}(?:\\{[^}\\n]*\\})*: \\S/', $previous) !== 1;
    }

    /**
     * Whether `$offset` stands in the body of an open line block (`::: |`), whose lines are text (C2-B-239).
     */
    public static function insideLineBlock(string $content, int $offset): bool
    {
        $open = false;
        foreach (explode("\n", substr($content, 0, $offset)) as $line) {
            if (preg_match('/^[ \\t]*(:{3,})[ \\t]*\\|/', $line) === 1) {
                $open = true;
            } elseif ($open && preg_match('/^[ \\t]*:{3,}[ \\t]*$/', $line) === 1) {
                $open = false;
            }
        }

        return $open;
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
