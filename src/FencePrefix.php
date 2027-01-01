<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * C2-B-025: each quote must be present, and a line belongs to an item past its marker,
 * even when it is left of the content on the marker line.
 */
final class FencePrefix
{
    private const string MARKER = '/\G' . LineShape::ITEM_OPENER . '/';

    /**
     * Minimum indent before each quote, then before the content.
     *
     * @var list<int>
     */
    private array $columns = [];

    public private(set) int $depth = 0;

    public private(set) int $indent = 0;

    /**
     * The column of the content behind the last quote, up to which the indentation of a line is none of its data.
     */
    public private(set) int $margin = 0;

    public function __construct(string $prefix, ?ItemColumn $itemColumn = null)
    {
        $this->indent = $itemColumn?->depth === 0 ? $itemColumn->column + 1 : 0;
        $origin = 0;
        $at = 0;
        $length = strlen($prefix);
        while ($at < $length) {
            $at += strspn($prefix, " \t", $at);
            if (preg_match(self::MARKER, $prefix, $marker, 0, $at)) {
                $this->indent = self::column(substr($prefix, $origin, $at - $origin)) + 1;
                $at += strlen($marker[0]);
            } elseif (($prefix[$at] ?? '') === '>') {
                $this->columns[] = $this->indent;
                $this->depth++;
                $this->indent = $itemColumn?->depth === $this->depth ? $itemColumn->column + 1 : 0;
                $origin = $at += 2;
            } else {
                break;
            }
        }
        $this->margin = self::column(substr($prefix, $origin));
    }

    public static function indentation(string $line): int
    {
        return self::column(substr($line, 0, strspn($line, " \t")));
    }

    private static function column(string $indent): int
    {
        if (!str_contains($indent, "\t")) {
            return strlen($indent);
        }
        $column = 0;
        foreach (str_split($indent) as $char) {
            $column += $char === "\t" ? 4 - $column % 4 : 1;
        }

        return $column;
    }

    /**
     * The bytes of the indentation from $at that reaches the column $to.
     */
    public static function marginBytes(string $line, int $at, int $to): int
    {
        $end = $at + strspn($line, " \t", $at);
        $next = $at;
        for ($column = 0; $next < $end && $column < $to; $next++) {
            $column += $line[$next] === "\t" ? 4 - $column % 4 : 1;
        }

        return $next - $at;
    }

    public function body(string $line): ?string
    {
        [$depth, $at] = $this->marks($line);

        return $depth === $this->depth ? substr($line, $at) : null;
    }

    /**
     * How many of the quote marks `$line` has, and the bytes they take.
     *
     * @return array{int, int}
     */
    public function marks(string $line): array
    {
        $at = 0;
        foreach ($this->columns as $depth => $minimum) {
            $spaces = strspn($line, " \t", $at);
            $column = self::column(substr($line, $at, $spaces));
            if ($column < $minimum || !preg_match('/\G>(?: |(?=\r?$))/', $line, $marker, 0, $at + $spaces)) {
                return [$depth, $at];
            }
            $at += $spaces + strlen($marker[0]);
        }

        return [$this->depth, $at];
    }
}
