<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Backslash escape of any ASCII punctuation, a hard break (C2-I-102) or a no-break space (C2-I-011).
 */
#[PatternTest(input: 'a \\*literal\\* b', output: '\\*')]
#[PatternTest(input: "a\\\nb", output: '\\')]
#[PatternTest(input: "a\\  \nb", output: '\\')]
#[PatternTest(input: 'a\\ b', output: '\\')]
#[PatternTest(input: '| a\\ |', output: '\\')]
#[PatternTest(input: 'a\\b', output: null)]
#[PatternTest(input: 'a\\	b', output: null)]
final readonly class CarveEscapePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<match>\\\\(?:[!-\\/:-@\\[-`{-~]|(?= |[ \\t]*\\r?$)))/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::LITERAL;
    }
}
