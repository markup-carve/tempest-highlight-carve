<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Carve 0.2 hash or equals heading. Carve puts heading attributes on the line above, never after.
 */
#[PatternTest(input: '# Title', output: '# Title')]
#[PatternTest(input: '= Title', output: '= Title')]
#[PatternTest(input: '###### Six', output: '###### Six')]
#[PatternTest(input: '#no-space', output: null)]
final readonly class CarveHeadingPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/^(?<match>(?:#{1,6}|={1,6})[ \\t]+.*)$/m';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = [];
        foreach (LineShape::headingLines($content) as $offset => $heading) {
            array_push($matches, ...self::segments($heading, $offset, 0));
        }

        return ['match' => $matches];
    }

    /**
     * The parts of a label line from `$cursor` on, around code, math and comment spans.
     *
     * @return list<array{string, int}>
     */
    private static function segments(string $line, int $offset, int $cursor): array
    {
        $matches = [];
        preg_match_all('/\\\\.(*SKIP)(*F)|(?:\$\$?|!)?(`+)(?!`)(?:(?!(?<!`)\1(?!`))[^\n])*(?:(?<!`)\1(?!`)|$)|(?<!\S)%%[^\n]*/m', $line, $inline, PREG_OFFSET_CAPTURE);
        foreach ($inline[0] as [$value, $start]) {
            if ($start > $cursor) {
                $matches[] = [substr($line, $cursor, $start - $cursor), $offset + $cursor];
            }
            $cursor = $start + strlen($value);
        }
        if ($cursor < strlen($line)) {
            $matches[] = [substr($line, $cursor), $offset + $cursor];
        }

        return $matches;
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::KEYWORD;
    }
}
