<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Cell separator of a table row, with a data cell's braced alignment (`|{>}`).
 */
#[PatternTest(input: '| Cell |', output: '|')]
#[PatternTest(input: '|> 30 |', output: '|')]
#[PatternTest(input: 'A | B', output: null)]
#[PatternTest(input: '| not a row', output: null)]
#[PatternTest(input: '|>x |', output: '|')]
#[PatternTest(input: '|{>} 30 |', output: '|{>}')]
#[PatternTest(input: '|{~v .x} a |', output: '|{~v .x}')]
#[PatternTest(input: '|{>}x |', output: '|{>}')]
#[PatternTest(input: '|{>}{.c} b |', output: '|{>}')]
#[PatternTest(input: '|{>^.c} b |', output: '|{>^.c}')]
#[PatternTest(input: '|{> bad!} b |', output: '|')]
final readonly class CarveTableCellPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/\G(?<match>\|(?:' . LineShape::CELL_ALIGNMENT . ')?)/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = [];
        foreach (LineShape::tableRows($content) as $separators) {
            foreach ($separators as $at) {
                $marker = '|';
                if (($content[$at + 1] ?? '') === '{' && preg_match($this->getPattern(), $content, $match, 0, $at) === 1) {
                    $marker = $match['match'];
                }
                $matches[] = [$marker, $at];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
