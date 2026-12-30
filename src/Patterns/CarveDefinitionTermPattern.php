<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Definition-list term marker.
 */
#[PatternTest(input: ':: term', output: '::')]
#[PatternTest(input: '> - :: term', output: '::')]
#[PatternTest(input: "- a\n  :: term", output: null)]
#[PatternTest(input: "text\n:: term", output: null)]
final readonly class CarveDefinitionTermPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::descriptionMarks($content, '::')];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
