<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Processor include directive. Core never expands one, and the braces stay.
 *
 * The padding immediately inside both braces is part of the directive: carve-php
 * 0.1.11 expands `{{ child.crv }}`, `{{ child.crv#pick }}` and a tab-padded
 * spelling, and leaves `{{child.crv}}` and `{{child.crv#pick}}` as ordinary
 * text, as it does a pair holding only whitespace. So neither is a directive and
 * neither may be painted as one.
 *
 * Only a block line makes an include: the directive alone on its line, behind container markers, and not a lazy line
 * of a paragraph. In a sentence it is text (C2-N-002). A snippet use `{{ $name }}` is inline (C2-I-128).
 */
#[PatternTest(input: '{{ chapter.crv#intro }}', output: '{{ chapter.crv#intro }}')]
#[PatternTest(input: '> {{ a.crv }}', output: '{{ a.crv }}')]
#[PatternTest(input: '- {{ a.crv }}  ', output: '{{ a.crv }}')]
#[PatternTest(input: 'See {{ a.crv }} inline.', output: null)]
#[PatternTest(input: '{{ a.crv }} x', output: null)]
#[PatternTest(input: 'text' . "\n" . '{{ a.crv }}', output: null)]
#[PatternTest(input: '::: |' . "\n" . '{{ a.crv }}' . "\n" . ':::', output: null)]
#[PatternTest(input: "Text\r\n\r\n---yaml\r\nk: v\r\n---\r\n{{ a.crv }}", output: '{{ a.crv }}')]
#[PatternTest(input: 'x {{ $v }} y', output: '{{ $v }}')]
#[PatternTest(input: 'x {{  $v  }} y', output: '{{  $v  }}')]
#[PatternTest(input: 'x {{$v}} y', output: null)]
#[PatternTest(input: '---yaml' . "\n" . 'k: {{ $v }}' . "\n" . '---', output: null)]
#[PatternTest(input: 'x {{' . "\t" . '$v }} y', output: null)]
#[PatternTest(input: 'x {{ $v @shift:1 }} y', output: null)]
final readonly class CarveIncludePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/^(?<prefix>' . LineShape::LINE_PREFIX . ')(?<match>\\{\\{[ \\t][^}\\s][^}\\n]*[ \\t]\\}\\})[ \\t]*\\r?$/m';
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
            $state = $states[$candidate['prefix'][1]];
            if (!$state['lazy'] && !$state['lineBlock'] && !$state['opaque']) {
                $matches[] = $candidate['match'];
            }
        }
        preg_match_all('/(?<!\\\\)\\{\\{ +\\$[A-Za-z0-9_][A-Za-z0-9_-]* +\\}\\}/', $content, $uses, PREG_OFFSET_CAPTURE);
        foreach ($uses[0] as $use) {
            $lineStart = strrpos(substr($content, 0, $use[1]), "\n");
            $lineStart = $lineStart === false ? 0 : $lineStart + 1;
            if (!$states[$lineStart]['opaque'] && !in_array($use, $matches, true)) {
                $matches[] = $use;
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
