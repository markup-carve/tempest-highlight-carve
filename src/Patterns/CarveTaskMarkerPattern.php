<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineBlockPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Task-list state marker, including the six states beyond checked and unchecked.
 */
#[PatternTest(input: '- [x] done', output: '[x]')]
#[PatternTest(input: '- [ ] todo', output: '[ ]')]
#[PatternTest(input: '- [?] maybe', output: '[?]')]
#[PatternTest(input: '- [/] started', output: '[/]')]
#[PatternTest(input: '- [!] blocked', output: '[!]')]
#[PatternTest(input: '- [x] ' . "\t" . 'done', output: '[x]')]
#[PatternTest(input: '- [!](/path)', output: null)]
#[PatternTest(input: '- [!]text', output: null)]
#[PatternTest(input: '-  [/] text', output: null)]
#[PatternTest(input: '- [x]', output: null)]
final readonly class CarveTaskMarkerPattern implements Pattern
{
    use LineBlockPattern;

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return '/^[ \\t]*(?:[-*+]|\\d+[.)]|\\.) (?<match>\\[[ xX\\-_>\\/!?]\\])(?= [ \\t]*[^ \\t\\r\\n])/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
