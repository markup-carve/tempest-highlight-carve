<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Marker of a 0.2 snippet definition at column 0 (C2-B-236), painted like a snippet use. Its attribute parts are
 * classes and key=value pairs only, since an id refuses the definition, and the line is not a lazy paragraph line.
 */
#[PatternTest(input: '{$ver}: 0.2.0', output: '{$ver}:')]
#[PatternTest(input: '{$rel .badge}{.r key="a b"}: [overview](/o)', output: '{$rel .badge}{.r key="a b"}:')]
#[PatternTest(input: '# Head' . "\n" . '{$v}: x', output: '{$v}:')]
#[PatternTest(input: '{.k}' . "\n" . '{$v .c}: x', output: '{$v .c}:')]
#[PatternTest(input: ' {$ver}: indented', output: null)]
#[PatternTest(input: '{$ver}:', output: null)]
#[PatternTest(input: '{$v #id}: x', output: null)]
#[PatternTest(input: '{$v !bad}: x', output: null)]
#[PatternTest(input: '{$v}{!bad}: x', output: null)]
#[PatternTest(input: '{$v disabled :en}: x', output: '{$v disabled :en}:')]
#[PatternTest(input: '{$v ID=x}: x', output: null)]
#[PatternTest(input: '{#x}' . "\n\n" . '{$v}: value', output: '{$v}:')]
#[PatternTest(input: '{$a}: x' . "\n" . '{$b}: y', output: '{$a}:')]
#[PatternTest(input: '***' . "\n" . '{$v}: x', output: '{$v}:')]
#[PatternTest(input: '::: d' . "\n" . '{$v}: X' . "\n" . ':::', output: null)]
#[PatternTest(input: '{#i}' . "\n" . '{.k}' . "\n" . '{$v}: X', output: null)]
#[PatternTest(input: '[r]: /u' . "\n" . '{$v}: X', output: '{$v}:')]
#[PatternTest(input: '{#z}' . "\n" . '%% c' . "\n" . '{$x}: Hi', output: null)]
#[PatternTest(input: '{.a}{.b}' . "\n" . '{$x}: Hi', output: '{$x}:')]
#[PatternTest(input: '```' . "\n" . '::: box' . "\n" . '```' . "\n" . '{$v}: x', output: '{$v}:')]
#[PatternTest(input: '{id="a\\" b"}' . "\n" . '{$v}: x', output: null)]
#[PatternTest(input: '{title="C#"}' . "\n" . '{$v}: x', output: '{$v}:')]
#[PatternTest(input: '{$v id=x}: value', output: null)]
#[PatternTest(input: '{$v}{id=x}: value', output: null)]
#[PatternTest(input: '{#x}' . "\n" . '{$v}: value', output: null)]
#[PatternTest(input: '{$v }: x', output: null)]
#[PatternTest(input: '{$v' . "\t" . '.c}: x', output: null)]
#[PatternTest(input: 'text' . "\n" . '{$v}: x', output: null)]
#[PatternTest(input: '![alt](/x)' . "\n" . '{$v}: x', output: null)]
#[PatternTest(input: '$$`x`' . "\n" . '{$v}: x', output: null)]
final readonly class CarveSnippetDefinitionPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        $part = LineShape::NON_ID_PART;

        return '/^(?<match>\\{\\$[A-Za-z0-9_][A-Za-z0-9_-]*(?: +' . $part . ')*\\}'
            . '(?:\\{[ \\t]*' . $part . '(?:[ \\t]+' . $part . ')*[ \\t]*\\})*:)(?= [^\\n]*\\S)/m';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all($this->getPattern(), $content, $candidates, PREG_OFFSET_CAPTURE);
        $states = LineShape::states($content);

        $matches = array_filter(
            $candidates['match'] ?? [],
            static fn (array $candidate): bool => !$states[$candidate[1]]['lazy']
                && !$states[$candidate[1]]['lineBlock']
                && !$states[$candidate[1]]['belowId']
                && !$states[$candidate[1]]['inDiv'],
        );

        return ['match' => array_values($matches)];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
