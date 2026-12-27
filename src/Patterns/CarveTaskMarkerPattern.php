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
final readonly class CarveTaskMarkerPattern implements Pattern
{
    use LineBlockPattern;

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return '/^[ \\t]*(?:[-*+]|\\d+[.)]|\\.)[ \\t]+(?<match>\\[[ xX\\-_>\\/!?]\\])/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
