<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineBlockPattern;
use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Unordered list marker.
 */
#[PatternTest(input: '- item', output: '-')]
#[PatternTest(input: '* item', output: '*')]
#[PatternTest(input: '-{.a} item', output: '-')]
#[PatternTest(input: '+ item', output: null)]
#[PatternTest(input: '-  ', output: null)]
final readonly class CarveUnorderedListMarkerPattern implements Pattern
{
    use LineBlockPattern;

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return LineShape::BULLET_LINE;
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
