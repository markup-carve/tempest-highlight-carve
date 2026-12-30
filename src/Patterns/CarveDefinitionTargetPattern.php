<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Destination and title of a link definition, the title also on the line below (C2-B-083).
 */
#[PatternTest(input: '[r]: /u', output: '/u')]
#[PatternTest(input: '[r]: /u "a \\" b"  ', output: '/u "a \\" b"')]
#[PatternTest(input: '[r]:   /u \'T\' {.c}', output: '/u \'T\'')]
#[PatternTest(input: '[r]: /u--x/y/', output: '/u--x/y/')]
#[PatternTest(input: '[r]: a b', output: null)]
#[PatternTest(input: '[r]: /u {.c}{.d}', output: null)]
#[PatternTest(input: "::: note\n[r]: /u\n:::", output: null)]
#[PatternTest(input: "text\n[r]: /u", output: null)]
#[PatternTest(input: '> [r]: /u', output: null)]
#[PatternTest(input: "[r]: /u\n  'T' {.c}", output: '/u')]
#[PatternTest(input: "[r]: /u\n\n  \"T\"", output: '/u')]
#[PatternTest(input: "[r]: /u \"T\"\n  \"T\"", output: '/u "T"')]
#[PatternTest(input: "[r]: /u {.c}\n  \"T\"", output: '/u')]
#[PatternTest(input: '[^1]: note', output: null)]
#[PatternTest(input: '*[A]: note', output: null)]
#[PatternTest(input: "```\n[r]: /u\n```", output: null)]
final readonly class CarveDefinitionTargetPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::linkDefinitions($content)->values];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
