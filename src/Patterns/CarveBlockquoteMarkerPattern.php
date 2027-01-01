<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Blockquote marker. A `>` needs a space or the line end after it, so `>>`
 * and `>x` are paragraph text. Every quote marker in a line's leading run of
 * openers is one, so `> > q`, `- > q` and `[^a]: > q` scope each `>`. In a lazy
 * line only the quotes of its paragraph count, the rest is text.
 */
#[PatternTest(input: '> > nested', output: '>')]
#[PatternTest(input: '>> text', output: null)]
#[PatternTest(input: '- > quoted', output: '>')]
#[PatternTest(input: '[^a]: > quoted', output: '>')]
final readonly class CarveBlockquoteMarkerPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => LineShape::quoteMarkers($content)];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
