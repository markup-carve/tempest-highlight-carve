<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LinkDestination;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Image.
 */
#[PatternTest(input: '![alt](img.jpg)', output: '![alt](img.jpg)')]
#[PatternTest(input: '![img](file(v1).png)', output: '![img](file(v1).png)')]
#[PatternTest(input: '![img][ref] x', output: '![img][ref]')]
#[PatternTest(input: '![img][]', output: '![img][]')]
#[PatternTest(input: '`![` ![`]` x](u)', output: '![`]` x](u)')]
#[PatternTest(input: '![img](a b)', output: null)]
#[PatternTest(input: '\![img](a)', output: null)]
final readonly class CarveImagePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/' . LinkDestination::ESCAPED . '|(?<match>!\\[[^\\]\\n]*\\](?:(?!(?<=!\\[\\]|!\\[ \\])\\[\\s*\\])\\[[^\\]\\n]*\\]|(?<open>\\()))/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LinkDestination::matches($this->getPattern(), $content)];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
