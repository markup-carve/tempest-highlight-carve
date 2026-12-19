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
     * @return array{match?: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        return $this->matchSource(LineShape::text($content)->view(self::INLINE));
    }
}
