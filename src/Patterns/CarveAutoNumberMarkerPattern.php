<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\ItemMarkerPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Auto-numbered list marker, the native form whose width never grows.
 */
#[PatternTest(input: '. auto numbered', output: '.')]
#[PatternTest(input: '. . . gone', output: null)]
final readonly class CarveAutoNumberMarkerPattern implements Pattern
{
    use ItemMarkerPattern;

    private const string SHAPE = '/^\.$/';

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
