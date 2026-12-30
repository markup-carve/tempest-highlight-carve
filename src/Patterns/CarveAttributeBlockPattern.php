<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Attribute block: id, classes, a language, bare keys and key=value pairs. It stands alone on a line above a block,
 * glued to a formed host or an item marker, or behind the last pipe of a table row (C2-I-036, C2-B-091).
 */
#[PatternTest(input: '{#intro .featured}', output: '{#intro .featured}')]
#[PatternTest(input: '{.c}', output: '{.c}')]
#[PatternTest(input: '{:fr}', output: '{:fr}')]
#[PatternTest(input: '{ .lead }', output: '{ .lead }')]
#[PatternTest(input: '{hidden}', output: '{hidden}')]
#[PatternTest(input: '> - {.a}', output: '{.a}')]
#[PatternTest(input: '-{.a} item', output: '{.a}')]
#[PatternTest(input: '1.{.a} item', output: '{.a}')]
#[PatternTest(input: '*a*{:fr}', output: '{:fr}')]
#[PatternTest(input: '| a | {.row} %% note', output: '{.row}')]
#[PatternTest(input: '|={.x} a |', output: '{.x}')]
#[PatternTest(input: '::youtube[x]{title="T" width=640}', output: '{title="T" width=640}')]
#[PatternTest(input: 'a {=mark=} b', output: null)]
#[PatternTest(input: 'Plain {.lead} text', output: null)]
#[PatternTest(input: 'plain{.lead} text', output: null)]
#[PatternTest(input: 'text' . "\n" . '{.lead}', output: null)]
#[PatternTest(input: '\*{.lead}', output: null)]
#[PatternTest(input: '[x](u "t"){.b}', output: '{.b}')]
#[PatternTest(input: '![x](u){.b}', output: '{.b}')]
#[PatternTest(input: '(see [x](u)){.b}', output: null)]
#[PatternTest(input: '[x](a b){.b}', output: null)]
#[PatternTest(input: '(x){.b}', output: null)]
final readonly class CarveAttributeBlockPattern implements Pattern
{
    use IsPattern;

    private const string BLOCK = '/(?<match>' . LineShape::ATTRIBUTE_BLOCK . ')/';

    private const string RUN = '/(?:' . LineShape::ATTRIBUTE_BLOCK . ')++/';

    private const string LINE = '/^(?:\xEF\xBB\xBF)?' . LineShape::CONTAINER_PREFIX . '[ \t]*(?:' . LineShape::ATTRIBUTE_BLOCK . ')+[ \t]*\r?$/';

    private const string BODY_LINE = '/^: +(?:' . LineShape::ATTRIBUTE_BLOCK . ')+[ \t]*\r?$/';

    private const string DEFINITION = '/' . CarveDefinitionTargetPattern::DEFINITION . ' ' . LineShape::ATTRIBUTE_BLOCK . '(?=[ \t]*+\r?$)/';

    private const string PREFIX = '/^' . LineShape::CONTAINER_PREFIX . '/';

    /**
     * What a formed host ends with, links and images aside.
     */
    private const string HOST = '/(?<!\\\\)(?:[*\/`>\]]|(?<![}%])\})$|:[a-zA-Z0-9+_-]+:$/';

    public function getPattern(): string
    {
        return self::BLOCK;
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $states = LineShape::states($content);
        $rows = LineShape::tableRows($content);
        $destinationEnds = LineShape::inline($content)->destinationEnds;
        $bodies = null;
        $matches = [];
        $offset = 0;
        foreach (explode("\n", LineShape::text($content)->view(true)) as $line) {
            if (str_contains($line, '{') && !$states[$offset]['opaque'] && preg_match_all(self::RUN, $line, $runs, PREG_OFFSET_CAPTURE)) {
                $row = isset($rows[$offset]);
                $cells = array_flip($rows[$offset] ?? []);
                $block = !$row && !$states[$offset]['lazy'] && !$states[$offset]['lineBlock'] && (preg_match(self::LINE, $line) === 1 || (preg_match(self::BODY_LINE, $line) === 1 && isset(($bodies ??= array_flip(array_column((new CarveDefinitionBodyPattern())->match($content)['match'] ?? [], 1)))[$offset])));
                $definition = !$states[$offset]['lazy'] && !$states[$offset]['lineBlock'] && !$states[$offset]['inDiv'] && preg_match(self::DEFINITION, $line, $target) === 1 ? strlen($target[0]) : 0;
                foreach ($runs[0] as [$run, $at]) {
                    if (!$block && $at + strlen($run) !== $definition && !isset($destinationEnds[$offset + $at]) && !self::attached($line, $at, $states[$offset]['continues']) && !($row && ($offset + $at > end($rows[$offset]) || isset($cells[$offset + $at - ($line[max(0, $at - 1)] === '=' ? 2 : 1)])))) {
                        continue;
                    }
                    if (!str_contains($run, '}{')) {
                        $matches[] = [$run, $offset + $at];

                        continue;
                    }
                    preg_match_all(self::BLOCK, $run, $blocks, PREG_OFFSET_CAPTURE);
                    foreach ($blocks['match'] as [$value, $start]) {
                        $matches[] = [$value, $offset + $at + $start];
                    }
                }
            }
            $offset += strlen($line) + 1;
        }

        return ['match' => $matches];
    }

    private static function attached(string $line, int $at, bool $continues): bool
    {
        if ($at === 0) {
            return false;
        }
        if (preg_match(self::HOST, substr($line, max(0, $at - 256), min(256, $at))) === 1) {
            return true;
        }

        return !$continues
            && ($line[$at - 1] === '-' || $line[$at - 1] === '.')
            && preg_match(self::PREFIX, $line, $prefix) === 1
            && $at < strlen($prefix[0]);
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::ATTRIBUTE;
    }
}
