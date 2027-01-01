<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\Tokens\TokenTypeEnum;

final readonly class CarvePattern implements Pattern
{
    use IsPattern {
        match as private matchSource;
    }

    public function __construct(private string $pattern, private TokenTypeEnum $tokenType, private bool $block = false, private bool $inline = false)
    {
    }

    /**
     * @return array{match?: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        if ($this->inline) {
            return ['match' => LineShape::inline($content)->matches($this->getPattern())];
        }

        return $this->matchSource($this->block ? LineShape::text($content)->view(false) : $content);
    }

    public function getPattern(): string
    {
        return str_starts_with($this->pattern, '/')
            ? $this->pattern
            : '/' . str_replace('/', '\\/', $this->pattern) . '/';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return $this->tokenType;
    }
}
