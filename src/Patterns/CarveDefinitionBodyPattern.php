<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Definition-list body marker. A `: ` line is a body only inside a
 * definition list, under its term or an earlier body; after a quote, a list
 * item or a paragraph it is lazy paragraph text (markup-carve/carve#3493).
 */
#[PatternTest(input: ':: term
:  definition', output: ':')]
#[PatternTest(input: ':: term
: a
lazy
: b', output: ':')]
#[PatternTest(input: '> a
: b', output: null)]
#[PatternTest(input: 'para
: b', output: null)]
#[PatternTest(input: '```
: b
```', output: null)]
#[PatternTest(input: ":: term\n> : b", output: null)]
final readonly class CarveDefinitionBodyPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::descriptionMarks($content, ':')];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
