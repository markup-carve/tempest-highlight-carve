<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Table header cell marker with its optional braced alignment axes
 * (`|={>}`). A `=` glued to other text is cell content (C2-B-171).
 */
#[PatternTest(input: '|= Header |', output: '|=')]
#[PatternTest(input: '|=> Age |', output: '|=')]
#[PatternTest(input: '|=price | unit |', output: null)]
#[PatternTest(input: '|= not a row', output: null)]
#[PatternTest(input: '|={>} Age |', output: '|={>}')]
#[PatternTest(input: '|={<^ .x} a |', output: '|={<^ .x}')]
#[PatternTest(input: '|={?v} a |', output: '|={?v}')]
#[PatternTest(input: '|={>}{.c} B |', output: '|={>}')]
#[PatternTest(input: '|={.x} a |', output: '|=')]
final readonly class CarveTableHeaderCellPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/\G(?<match>\|=(?=[ \t{<>?~|])(?:' . LineShape::CELL_ALIGNMENT . ')?)/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = [];
        foreach (LineShape::tableRows($content) as $separators) {
            foreach ($separators as $at) {
                if (($content[$at + 1] ?? '') === '=' && preg_match($this->getPattern(), $content, $match, 0, $at) === 1) {
                    $matches[] = [$match['match'], $at];
                }
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::PROPERTY;
    }
}
