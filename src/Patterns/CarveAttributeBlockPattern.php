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
        $ranges = LineShape::textOpeners($content);
        if ($ranges === []) {
            return ['match' => $found];
        }
        $kept = [];
        $starts = array_keys($ranges);
        $next = 0;
        $count = count($starts);
        foreach ($found as $match) {
            // Matches and ranges both run in document order.
            while ($next < $count && $ranges[$starts[$next]] < $match[1]) {
                $next++;
            }
            if ($next === $count || $match[1] < $starts[$next]) {
                $kept[] = $match;
            }
        }

        return ['match' => $kept];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::ATTRIBUTE;
    }
}
