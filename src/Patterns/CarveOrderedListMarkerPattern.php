<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\ItemMarkerPattern;
use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Ordered list marker, including the letter dialects.
 */
#[PatternTest(input: '1. first', output: '1.')]
#[PatternTest(input: 'a) alpha', output: 'a)')]
#[PatternTest(input: 'iv.  item', output: 'iv.')]
#[PatternTest(input: 'iv. item', output: 'iv.')]
#[PatternTest(input: 'A.  first', output: 'A.')]
#[PatternTest(input: '1.{.a} first', output: '1.')]
#[PatternTest(input: 'II. Background', output: null)]
#[PatternTest(input: 'civil. work', output: null)]
#[PatternTest(input: 'iix) item', output: null)]
#[PatternTest(input: '1234567890. test', output: null)]
#[PatternTest(input: 'J. Smith wrote it', output: null)]
#[PatternTest(input: 'a.  first', output: 'a.')]
#[PatternTest(input: '10. x', output: '10.')]
#[PatternTest(input: 'IV) item', output: 'IV)')]
#[PatternTest(input: 'iV. item', output: null)]
final readonly class CarveOrderedListMarkerPattern implements Pattern
{
    use ItemMarkerPattern;

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return LineShape::NUMBER_LINE;
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
