<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Raw inline, emitted only when the output format matches.
 */
#[PatternTest(input: '`<br>`{=html}', output: '`<br>`{=html}')]
#[PatternTest(input: '`x`{=foo1}', output: '`x`{=foo1}')]
#[PatternTest(input: '`x`{=1a}', output: null)]
final readonly class CarveRawInlinePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '(?<match>`[^`\\n]+`\\{=[A-Za-z][A-Za-z0-9_-]*\\})';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
