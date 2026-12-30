<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * An item's marker column is relative to the surrounding quote (C2-B-025).
 */
final readonly class ItemColumn
{
    public function __construct(public int $depth, public int $column, public bool $footnote = false)
    {
    }

    public function owns(string $line, int $depth): bool
    {
        if ($this->depth > $depth) {
            return false;
        }
        if (trim($line) === '') {
            return true;
        }
        $rest = LineShape::insideQuotes($line, $this->depth);

        return $rest !== null && (trim($rest) === '' || FencePrefix::indentation($rest) > $this->column);
    }
}
