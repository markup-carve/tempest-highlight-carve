<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Name and brackets of a 0.2 leaf extension line (C2-B-238): `::name[label]` with its matching `]` and glued
 * attribute blocks alone on the line, not as a lazy line below paragraph text (C2-B-239).
 */
#[PatternTest(input: '::youtube[dQw4w9WgXcQ]{title="T" width=640}', output: '::youtube[')]
#[PatternTest(input: '> ::embed[]', output: '::embed[')]
#[PatternTest(input: '- ::embed[x]', output: '::embed[')]
#[PatternTest(input: '# Head' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: '::a[x] y', output: null)]
#[PatternTest(input: '::a-[x]', output: null)]
#[PatternTest(input: '::a[[x]', output: null)]
#[PatternTest(input: '::a[x]oops]', output: null)]
#[PatternTest(input: 'text' . "\n" . '::a[x]', output: null)]
#[PatternTest(input: 'text' . "\n" . '- ::a[x]', output: null)]
#[PatternTest(input: '- a' . "\n" . '- ::a[x]', output: '::a[')]
#[PatternTest(input: '::a[x]{bad!}', output: null)]
#[PatternTest(input: '::embed[x]{disabled}{}', output: '::embed[')]
#[PatternTest(input: '::: |' . "\n" . '::a[x]' . "\n" . ':::', output: null)]
#[PatternTest(input: '::a[x]' . "\n" . '::b[y]', output: '::a[')]
#[PatternTest(input: 'text' . "\n" . '# Head' . "\n" . '::a[x]', output: null)]
#[PatternTest(input: '***' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: '[r]: /u' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: 'text' . "\n" . '***' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: '```' . "\n" . '::: |' . "\n" . '```' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: '{not attr!}' . "\n" . '::a[x]', output: null)]
#[PatternTest(input: '%% note' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: '{{ $v }}' . "\n" . '::a[x]', output: '::a[')]
#[PatternTest(input: 'text' . "\n" . '> ::embed[x]', output: null)]
#[PatternTest(input: '![alt](/x)' . "\n" . '::a[x]', output: null)]
#[PatternTest(input: '$$`x`' . "\n" . '::a[x]', output: null)]
final readonly class CarveLeafExtensionPattern implements Pattern
{
    use IsPattern;

    private const string CONTAINERS = '/^' . LineShape::CONTAINER_PREFIX . '[ \t]*\z/';

    public function getPattern(): string
    {
        return '/^(?<prefix>' . LineShape::CONTAINER_PREFIX . '(?:: ' . LineShape::CONTAINER_PREFIX . ')?[ \t]*)'
            . '(?<match>::[A-Za-z_][A-Za-z0-9_-]*(?<![_-])\\[)(?<rest>[^\\n]*)$/m';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all($this->getPattern(), $content, $candidates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = LineShape::states($content);
        $matches = [];
        foreach ($candidates as $candidate) {
            [$prefix, $start] = $candidate['prefix'];
            $close = LineShape::closingBracket($candidate['rest'][0]);
            if (
                $close === null
                || preg_match('/^(?:' . LineShape::ATTRIBUTE_BLOCK . '|\\{\\})*[ \\t]*$/', substr($candidate['rest'][0], $close + 1)) !== 1
                || $states[$start]['opaque']
                || $states[$start]['lazy']
                || $states[$start]['lineBlock']
                || (str_contains($prefix, ': ') && preg_match(self::CONTAINERS, LineShape::asItem($content, $start, $prefix)) !== 1)
            ) {
                continue;
            }
            $matches[] = $candidate['match'];
            $matches[] = [']', $candidate['rest'][1] + $close];
        }

        return ['match' => $matches];
    }

    /**
     * The opening brackets, as keys.
     *
     * @return array<int, int>
     */
    public static function brackets(string $content): array
    {
        $brackets = [];
        if (str_contains($content, '::')) {
            foreach ((new self())->match($content)['match'] as [$value, $offset]) {
                $brackets[] = $offset + strlen($value) - 1;
            }
        }

        return array_flip($brackets);
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::KEYWORD;
    }
}
