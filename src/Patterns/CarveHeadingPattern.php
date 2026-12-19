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
        preg_match_all('/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(?:#{1,6}|={1,6}) +(?![ \t]*$)[^\n]+/m', $content, $headings, PREG_OFFSET_CAPTURE);
        $states = LineShape::states($content);
        $matches = [];
        $covered = 0;
        foreach ($headings[0] as $index => [$heading, $offset]) {
            if ($offset < $covered || $states[$offset]['lazy'] || $states[$offset]['opaque'] || $states[$offset]['lineBlock']) {
                continue;
            }
            $prefix = (string)preg_replace('/[^> \t]/', ' ', $headings[1][$index][0]);
            array_push($matches, ...self::segments($heading, $offset, strlen($prefix)));
            $covered = $offset + strlen($heading);
            array_push($matches, ...self::continuation($content, $covered, $prefix));
        }

        return ['match' => $matches];
    }

    /**
     * Lines below the heading indented past its marker continue the label (C2-B-234). A comment-only line is skipped;
     * a blank line, a region marker, a fence line, a table row or a thematic break ends it.
     *
     * @return list<array{string, int}>
     */
    private static function continuation(string $content, int &$covered, string $prefix): array
    {
        $matches = [];
        $end = $covered;
        $length = strlen($content);
        while ($end < $length && $content[$end] === "\n") {
            $start = $end + 1;
            $next = strpos($content, "\n", $start);
            $end = $next === false ? $length : $next;
            $line = substr($content, $start, $end - $start);
            if (!str_starts_with($line, $prefix) || preg_match('/^[ \t]+\S/', substr($line, strlen($prefix))) !== 1) {
                break;
            }
            $rest = ltrim(substr($line, strlen($prefix)), " \t");
            if (preg_match('/^(?:`{3,}|:{3,}|%{3,}|\*{3,}[ \t]*\r?$|\||%%[ \t]*#(?:end)?region\b)/', $rest) === 1) {
                break;
            }
            if (preg_match('/^%%(?!%)/', $rest) === 1) {
                continue;
            }
            $covered = $end;
            array_push($matches, ...self::segments($line, $start, strlen($line) - strlen($rest)));
        }

        return $matches;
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
