<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Attribute block: id, classes and key=value pairs.
 */
#[PatternTest(input: '{#intro .featured}', output: '{#intro .featured}')]
#[PatternTest(input: '{.c}', output: '{.c}')]
#[PatternTest(input: '::youtube[x]{title="T" width=640}', output: '{title="T" width=640}')]
#[PatternTest(input: 'a {=mark=} b', output: null)]
final readonly class CarveAttributeBlockPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '(?<match>\\{(?:[#.]|[A-Za-z_][A-Za-z0-9_:-]*=)[^}\\n]*\\})';
    }

    /**
     * @return array{match: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all('/' . $this->getPattern() . '/', $content, $matches, PREG_OFFSET_CAPTURE);
        $found = $matches['match'];
        if ($found === [] || !str_contains($content, '|')) {
            return ['match' => $found];
        }
        $text = LineShape::openerShapedText($content);
        if ($text === []) {
            return ['match' => $found];
        }

        return [

            'match' => array_values(array_filter($found, static function (array $match) use ($content, $text): bool {
                $newline = $match[1] === 0 ? false : strrpos($content, "\n", $match[1] - strlen($content) - 1);

                return !isset($text[$newline === false ? 0 : $newline + 1]);
            })),
        ];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::ATTRIBUTE;
    }
}
