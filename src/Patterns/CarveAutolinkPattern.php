<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Autolink.
 */
#[PatternTest(input: '<https://example.com>', output: '<https://example.com>')]
#[PatternTest(input: 'see <me@x.org> a', output: '<me@x.org>')]
#[PatternTest(input: '<a_b+c.d@e-f.g.org>', output: '<a_b+c.d@e-f.g.org>')]
#[PatternTest(input: '<a@b>', output: null)]
#[PatternTest(input: '<a@b.c1>', output: null)]
final readonly class CarveAutolinkPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '(?<match><(?:[a-zA-Z][\\w+.-]*:[^>\\s]+|' . LineShape::EMAIL . ')>)';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
