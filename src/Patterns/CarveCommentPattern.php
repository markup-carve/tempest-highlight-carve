<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Line and trailing comment.
 */
#[PatternTest(input: '%% a note', output: '%% a note')]
#[PatternTest(input: 'text %% trailing', output: '%% trailing')]
#[PatternTest(input: '= Heading with `open %% code`', output: null)]
#[PatternTest(input: '# `open %% note', output: '%% note')]
#[PatternTest(input: '| a %% b | c |', output: '%% b ')]
#[PatternTest(input: '![a %% b](c)', output: null)]
#[PatternTest(input: '[x][![ %%](v)', output: '%%](v)')]
final readonly class CarveCommentPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<match>(?<!\\S)%%[^\\n]*)/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::inline($content)->comments];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
