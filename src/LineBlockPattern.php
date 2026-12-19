<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use Tempest\Highlight\IsPattern;

/**
 * Match block syntax outside line-block text. Patterns for inline hosts can opt into
 * the inline view, which keeps only attributes attached to a host.
 */
trait LineBlockPattern
{
    use IsPattern {
        match as private matchSource;
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $view = LineShape::text($content)->view(self::INLINE);
        $matches = $this->matchSource($view);
        if ($content !== $view) {
            // Tempest renders the matched value itself. A match can surround masked bytes.
            foreach ($matches['match'] ?? [] as $index => [$value, $offset]) {
                $matches['match'][$index][0] = substr($content, $offset, strlen($value));
            }
        }

        return ['match' => array_values($matches['match'] ?? [])];
    }
}
