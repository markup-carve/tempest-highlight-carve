<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Inline code span, one token per line. A run of backticks without a matching run in the same inline content is text
 * (C2-I-015, C2-I-017, C2-I-119).
 */
#[PatternTest(input: 'use `code` here', output: '`code`')]
#[PatternTest(input: 'a `b
> c` d', output: '`b')]
#[PatternTest(input: '= Heading with `open code', output: null)]
#[PatternTest(input: 'a `b' . "\n\n" . 'c` d', output: null)]
#[PatternTest(input: '| a `b |' . "\n" . '| c` d |', output: null)]
final readonly class CarveInlineCodePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<match>(?<!`)(`++)(?!`)(?s:.+?)(?<!`)\2(?!`))/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::inline($content)->codes];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
