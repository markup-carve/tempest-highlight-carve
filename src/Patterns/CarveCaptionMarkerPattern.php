<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Mark of a caption, which stands directly below the block it belongs to (C2-B-146, C2-B-147).
 */
#[PatternTest(input: "![a](b)\n^ Figure #: A sunset", output: '^')]
#[PatternTest(input: "> q\n^ Author", output: '^')]
#[PatternTest(input: '^ text', output: null)]
#[PatternTest(input: "text\n^ text", output: null)]
#[PatternTest(input: "| a |\n\n^ text", output: null)]
#[PatternTest(input: "| a |\n^text", output: null)]
final readonly class CarveCaptionMarkerPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_map(static fn (int $offset): array => ['^', $offset], LineShape::captionMarks($content))];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
