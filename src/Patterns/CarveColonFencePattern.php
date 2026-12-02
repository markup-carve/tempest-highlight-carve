<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Colon fence: divs, admonitions, and the quote / line / hard-break sigils. A glued run needs a div name (C2-B-119).
 */
#[PatternTest(input: ':::note', output: ':::note')]
#[PatternTest(input: '::: >', output: '::: >')]
#[PatternTest(input: ':::: outer', output: ':::: outer')]
#[PatternTest(input: ':::', output: ':::')]
#[PatternTest(input: ':::[x]', output: null)]
#[PatternTest(input: ':::"T"', output: null)]
#[PatternTest(input: ':::>', output: null)]
#[PatternTest(input: ':::{.x}', output: null)]
final readonly class CarveColonFencePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/^(?<match>[ \\t]*' . LineShape::COLON_FENCE . '[^\\n]*)$/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
