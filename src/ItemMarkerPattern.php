<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Match the item markers of one shape.
 */
trait ItemMarkerPattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_values(array_filter(LineShape::itemMarkers($content), static fn (array $marker): bool => preg_match(self::SHAPE, $marker[0]) === 1))];
    }
}
