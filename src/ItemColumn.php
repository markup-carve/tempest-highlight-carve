<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * An item's marker column is relative to the surrounding quote (C2-B-025).
 */
final readonly class ItemColumn
{
    public function __construct(public int $depth, public int $column)
    {
    }

    public function owns(string $line, int $depth): bool
    {
        if (trim($line) === '') {
            return true;
        }
        if ($this->depth > $depth) {
            return false;
        }
        $rest = LineShape::insideQuotes($line, $this->depth);

        return $rest !== null && (trim($rest) === '' || FencePrefix::indentation($rest) > $this->column);
    }
}
