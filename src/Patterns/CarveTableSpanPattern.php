<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\TableSpans;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * A cell that joins the one to its left (`<`) or above (`^`). A mark that joins nothing is cell text (C2-B-173).
 */
#[PatternTest(input: '| a | < |', output: '<')]
#[PatternTest(input: "| a |\n| ^ |", output: '^')]
#[PatternTest(input: "| a |\n|^|", output: '^')]
#[PatternTest(input: '| ^ | < |', output: '<')]
#[PatternTest(input: '| ^ |', output: null)]
#[PatternTest(input: '| < | a |', output: null)]
#[PatternTest(input: "|= a |\n| ^ |", output: null)]
#[PatternTest(input: "| a | < |\n| ^ | d |", output: '<')]
#[PatternTest(input: '| a < | b |', output: null)]
#[PatternTest(input: '^ < ', output: null)]
final readonly class CarveTableSpanPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_map(static fn (int $offset): array => [$content[$offset], $offset], TableSpans::marks($content))];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
