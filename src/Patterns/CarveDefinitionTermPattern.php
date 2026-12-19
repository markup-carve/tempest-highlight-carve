<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineBlockPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Definition-list term marker.
 */
#[PatternTest(input: ':: term', output: '::')]
final readonly class CarveDefinitionTermPattern implements Pattern
{
    use LineBlockPattern;

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return '/^(?<match>::)(?=[ \\t])/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
