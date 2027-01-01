<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Inline link, and the wiki-style reference link that resolves to a heading.
 */
#[PatternTest(input: '[text](url)', output: '[text](url)')]
#[PatternTest(input: '[docs](https://example.org/a_(b))', output: '[docs](https://example.org/a_(b))')]
#[PatternTest(input: '[text](url "a) b") c', output: '[text](url "a) b")')]
#[PatternTest(input: '[](/u) a', output: '[](/u)')]
#[PatternTest(input: '[][ref]', output: '[][ref]')]
#[PatternTest(input: '[][]', output: null)]
#[PatternTest(input: '[bad](a b)', output: null)]
#[PatternTest(input: '[bad](a\ b)', output: null)]
#[PatternTest(input: '\[outer]([real](url))', output: '[real](url)')]
#[PatternTest(input: '[bad](a(b)', output: null)]
#[PatternTest(input: '`[` and [x](u)', output: '[x](u)')]
#[PatternTest(input: '[`]` x][r]', output: '[`]` x][r]')]
#[PatternTest(input: '[Page Name][]', output: '[Page Name][]')]
final readonly class CarveLinkPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::inline($content)->linkTokens];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
