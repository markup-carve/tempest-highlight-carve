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
        $breaks = LineShape::inline($content)->breaks;
        $next = 0;
        foreach (LineShape::headingLines($content) as $cursor => $heading) {
            $end = $cursor + strlen($heading);
            while (isset($breaks[$next]) && $breaks[$next][0] < $end) {
                [$from, $to] = $breaks[$next++];
                if ($from > $cursor) {
                    $matches[] = [substr($content, $cursor, $from - $cursor), $cursor];
                }
                $cursor = max($cursor, $to);
            }
            if ($cursor < $end) {
                $matches[] = [substr($content, $cursor, $end - $cursor), $cursor];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::KEYWORD;
    }
}
