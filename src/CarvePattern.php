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
            $inline = LineShape::inline($content);
            preg_match_all($this->getPattern() . $inline->modifier, $inline->view(), $found, PREG_OFFSET_CAPTURE);

            // Tempest renders the matched value itself, and the view hides parts of it.
            return ['match' => array_map(static fn (array $match): array => [substr($content, $match[1], strlen($match[0])), $match[1]], $found['match'])];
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
