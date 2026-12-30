<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * A `+` that attaches the block below it to an item or quote (C2-B-240 to C2-B-244) or continues a table row
 * (C2-B-175). Every other `+` is text.
 */
#[PatternTest(input: "- step\n+\n> note", output: '+')]
#[PatternTest(input: "> quote\n+\n%% note\ntext", output: '+')]
#[PatternTest(input: "- +\ntext", output: '+')]
#[PatternTest(input: "- [ ] +\ntext", output: '+')]
#[PatternTest(input: "| a |\n+ b |", output: '+')]
#[PatternTest(input: '- +', output: null)]
#[PatternTest(input: "- +\n- -", output: null)]
#[PatternTest(input: "- +\n{.a}\ntext", output: null)]
#[PatternTest(input: "> +\ntext", output: null)]
#[PatternTest(input: "- a\n+\n\ntext", output: null)]
#[PatternTest(input: "- a\n\n+\ntext", output: null)]
#[PatternTest(input: "- a\n  +\ntext", output: null)]
#[PatternTest(input: "[^a]: note\n+\ntext", output: null)]
#[PatternTest(input: ":: t\n: d\n+\ntext", output: null)]
#[PatternTest(input: "```\n- a\n+\ntext\n```", output: null)]
#[PatternTest(input: 'a + b', output: null)]
final readonly class CarveContinuationMarkerPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_map(static fn (int $offset): array => ['+', $offset], LineShape::plusMarks($content))];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
