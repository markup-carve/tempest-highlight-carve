<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Colon fence: divs, admonitions, and the quote / line / hard-break sigils. A glued run needs a div name (C2-B-119). The
 * attribute blocks that end an opener are left to the attribute pattern (C2-B-254).
 */
#[PatternTest(input: ':::note', output: ':::note')]
#[PatternTest(input: '::: >', output: '::: >')]
#[PatternTest(input: ':::: outer', output: ':::: outer')]
#[PatternTest(input: ':::', output: ':::')]
#[PatternTest(input: ':::[x]', output: null)]
#[PatternTest(input: ':::"T"', output: null)]
#[PatternTest(input: ':::>', output: null)]
#[PatternTest(input: ':::{.x}', output: null)]
#[PatternTest(input: '::: note "T" {.x}', output: '::: note "T"')]
#[PatternTest(input: '::: {.warning}', output: ':::')]
#[PatternTest(input: '::: > {.x}', output: '::: > {.x}')]
#[PatternTest(input: '::: note {.x} "T"', output: '::: note {.x} "T"')]
#[PatternTest(input: '> ::: note {.x}', output: '::: note')]
#[PatternTest(input: 'ii. ::: note', output: '::: note')]
final readonly class CarveColonFencePattern implements Pattern
{
    use IsPattern;

    private const string OPENER = LineShape::COLON_FENCE;

    public function getPattern(): string
    {
        return '/^' . LineShape::CONTAINER_PREFIX . '[ \\t]*' . self::OPENER . '[^\\n]*$/m';
    }

    /**
     * @return array{match: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_column(LineShape::openers($content, self::OPENER), 'head')];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
