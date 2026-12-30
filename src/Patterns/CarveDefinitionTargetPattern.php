<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Destination and title of a link definition.
 */
#[PatternTest(input: '[r]: /u', output: '/u')]
#[PatternTest(input: '[r]: /u "a \\" b"  ', output: '/u "a \\" b"')]
#[PatternTest(input: '[r]:   /u \'T\' {.c}', output: '/u \'T\'')]
#[PatternTest(input: '[r]: /u--x/y/', output: '/u--x/y/')]
#[PatternTest(input: '[r]: a b', output: null)]
#[PatternTest(input: '[r]: /u {.c}{.d}', output: null)]
#[PatternTest(input: "::: note\n[r]: /u\n:::", output: null)]
#[PatternTest(input: "text\n[r]: /u", output: null)]
#[PatternTest(input: '> [r]: /u', output: null)]
#[PatternTest(input: '[^1]: note', output: null)]
#[PatternTest(input: '*[A]: note', output: null)]
#[PatternTest(input: "```\n[r]: /u\n```", output: null)]
final readonly class CarveDefinitionTargetPattern implements Pattern
{
    private const string TITLE = '(?:"(?:[^"\\\\\n]++|\\\\.)*+"|\'(?:[^\'\\\\\n]++|\\\\.)*+\')';

    /**
     * A link definition up to its attributes.
     */
    public const string DEFINITION = '^\[(?!\^)[^\]\n]++\]: ++(?<match>[^\s<>]++(?: ' . self::TITLE . ')?+)';

    private const string LINE = '/' . self::DEFINITION . '(?=(?: ' . LineShape::ATTRIBUTE_BLOCK . ')?+[ \t]*+\r?$)/m';

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all(self::LINE, $content, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = LineShape::states($content);
        $matches = [];
        foreach ($found as $definition) {
            $state = $states[$definition[0][1]];
            if (!$state['lazy'] && !$state['opaque'] && !$state['inDiv'] && !$state['lineBlock']) {
                $matches[] = $definition['match'];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
