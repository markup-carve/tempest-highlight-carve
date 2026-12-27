<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Match item markers, except on a line that goes on with a paragraph (C2-B-024).
 */
trait ItemMarkerPattern
{
    use LineBlockPattern {
        match as private matchLines;
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = $this->matchLines($content)['match'];
        if ($matches === []) {
            return ['match' => []];
        }
        $states = LineShape::states($content);

        return [

            'match' => array_values(array_filter($matches, static function (array $match) use ($content, $states): bool {
                $start = $match[1] === 0 ? 0 : (int)strrpos($content, "\n", $match[1] - strlen($content) - 1) + 1;

                return !($states[$start]['continues'] ?? false);
            })),
        ];
    }
}
