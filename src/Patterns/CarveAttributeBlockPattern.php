<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\FencePrefix;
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
#[PatternTest(input: '[r]: /u' . "\n" . '  "T" {.b}', output: '{.b}')]
#[PatternTest(input: '[r]: /u' . "\n" . '  "T"' . "\n" . '  {.b}', output: '{.b}')]
#[PatternTest(input: '[r]: /u' . "\n" . '  "T"  {.b}', output: null)]
final readonly class CarveAttributeBlockPattern implements Pattern
{
    use IsPattern;

    private const string BLOCK = '/(?<match>' . LineShape::ATTRIBUTE_BLOCK . ')/';

    private const string RUN = '/(?:' . LineShape::ATTRIBUTE_BLOCK . ')++/';

    private const string LINE = '/^(?:\xEF\xBB\xBF)?' . LineShape::CONTAINER_PREFIX . '[ \t]*(?:' . LineShape::ATTRIBUTE_BLOCK . ')+[ \t]*\r?$/';

    private const string ATTRIBUTES = '/^[ \t]*(?:' . LineShape::ATTRIBUTE_BLOCK . ')+[ \t]*\r?$/';

    private const string PREFIX = '/^' . LineShape::CONTAINER_PREFIX . '/';

    private const string CELL_START = '/\|=?(?:' . LineShape::CELL_ALIGNMENT . ')?$/';

    /**
     * The last bytes of the hosts that take a glued block.
     */
    private const string HOST_ENDS = '*/`>])}:';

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
        $inline = LineShape::inline($content);
        $defined = LineShape::linkDefinitions($content)->attributes;
        $checked = 0;
        $taken = false;
        $matches = [];
        $offset = 0;
        $lines = explode("\n", LineShape::text($content)->view(true));
        foreach ($lines as $index => $line) {
            if (str_contains($line, '{') && !$states[$offset]['opaque'] && preg_match_all(self::RUN, $line, $runs, PREG_OFFSET_CAPTURE)) {
                $row = isset($rows[$offset]);
                $item = LineShape::asItem($content, $offset, $line);
                $cells = array_flip($rows[$offset] ?? []);
                $block = !$row && !$states[$offset]['lazy'] && !$states[$offset]['lineBlock'] && preg_match(self::LINE, $item) === 1;
                if ($block && $index >= $checked) {
                    [$checked, $taken] = self::target($lines, $index, LineShape::container($content, $offset, $item));
                }
                $block = $block && $taken;
                foreach ($runs[0] as [$run, $at]) {
                    if (!$block && !isset($defined[$offset + $at]) && !self::marksItem($item, $at, $states[$offset]['continues']) && !($at > 0 && str_contains(self::HOST_ENDS, $line[$at - 1]) && isset($inline->hostEnds()[$offset + $at])) && !($row && ($offset + $at > end($rows[$offset]) || self::opensCell($line, $at, $offset, $cells)))) {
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

    private static function marksItem(string $line, int $at, bool $continues): bool
    {
        return !$continues
            && $at > 0
            && str_contains('-*.)', $line[$at - 1])
            && preg_match(self::PREFIX, $line, $prefix) === 1
            && $at < strlen($prefix[0]);
    }

    /**
     * The index of the line below the attribute lines from `$index` on, and whether a block there takes them. They are
     * text above a blank line (C2-B-092) and at the end of their container.
     *
     * @param array<int, string> $lines
     * @param int $index
     * @param \MarkupCarve\TempestHighlight\FencePrefix $container
     *
     * @return array{int, bool}
     */
    private static function target(array $lines, int $index, FencePrefix $container): array
    {
        $first = $index;
        do {
            $body = isset($lines[++$index]) ? $container->body($lines[$index]) : '';
            $blank = $body !== null && trim($body) === '';
            $inside = $body !== null && ($blank || FencePrefix::indentation($body) >= $container->indent);
        } while (!$blank && (preg_match('/^[ \t>]*%%(?!%)/', $lines[$index]) === 1 || ($inside && preg_match(self::ATTRIBUTES, $body) === 1)));
        // In a snippet of attribute lines alone the block is still to come.
        $alone = $first === 0 && (!isset($lines[$index]) || ($index === count($lines) - 1 && trim($lines[$index], " \t\r>") === ''));

        return [$index, $alone || ($inside && !$blank)];
    }

    /**
     * @param string $line
     * @param int $at
     * @param int $offset
     * @param array<int, int> $cells
     */
    private static function opensCell(string $line, int $at, int $offset, array $cells): bool
    {
        $from = max(0, $at - 256);

        return preg_match(self::CELL_START, substr($line, $from, $at - $from), $start, PREG_OFFSET_CAPTURE) === 1
            && isset($cells[$offset + $from + $start[0][1]]);
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::ATTRIBUTE;
    }
}
