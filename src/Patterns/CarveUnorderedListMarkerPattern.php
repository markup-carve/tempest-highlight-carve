<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\ItemMarkerPattern;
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
    use ItemMarkerPattern;

    private const string SHAPE = '/^[-*]/';

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
