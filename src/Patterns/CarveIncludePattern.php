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
 * One or more spaces inside both braces are part of the directive: `{{child.crv}}`, a tab-padded spelling and a pair
 * holding only whitespace are ordinary text, so none of them may be painted as one.
 *
 * Only a block line makes an include: the directive alone on its line, behind container markers, and not a lazy line
 * of a paragraph. In a sentence it is text (C2-N-002). A snippet use `{{ $name }}` is inline (C2-I-128).
 */
#[PatternTest(input: '{{ chapter.crv#intro }}', output: '{{ chapter.crv#intro }}')]
#[PatternTest(input: '{{  a.crv }}', output: '{{  a.crv }}')]
#[PatternTest(input: '{{ a.crv #part @lines:2-5 @cols:"a}},b" }}', output: '{{ a.crv #part @lines:2-5 @cols:"a}},b" }}')]
#[PatternTest(input: '{{ "a}}b.crv" }}', output: '{{ "a}}b.crv" }}')]
#[PatternTest(input: '{{' . "\t" . 'a.crv }}', output: null)]
#[PatternTest(input: '{{ a.crv nonsense }}', output: null)]
#[PatternTest(input: '{{ a.crv #a #b }}', output: null)]
#[PatternTest(input: '{{ "" }}', output: null)]
#[PatternTest(input: 'a. {{ a.crv }}', output: '{{ a.crv }}')]
#[PatternTest(input: '. {{ a.crv }}', output: '{{ a.crv }}')]
#[PatternTest(input: '+ {{ a.crv }}', output: null)]
#[PatternTest(input: 'a. : {{ a.crv }}', output: null)]
#[PatternTest(input: '>: {{ a.crv }}', output: null)]
#[PatternTest(input: '> > > > > > > > > > > > > > > > > > > > > > > > {{ a.crv }}', output: '{{ a.crv }}')]
#[PatternTest(input: '> : {{ a.crv }}', output: null)]
#[PatternTest(input: '> :: t' . "\n" . '> : {{ a.crv }}', output: '{{ a.crv }}')]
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
        return '/^(?<prefix>(?:(?:[ \\t]*> )*+[ \\t]*+(?<colon>:) )?' . LineShape::CONTAINER_PREFIX . '[ \\t]*)(?<match>' . LineShape::INCLUDE . ')[ \\t]*\\r?$/m';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all($this->getPattern(), $content, $candidates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = LineShape::states($content);
        $descriptions = array_flip(array_column(LineShape::descriptionMarks($content, ':'), 1));
        $matches = [];
        foreach ($candidates as $candidate) {
            $state = $states[$candidate['prefix'][1]];
            if (($candidate['colon'][1] < 0 || isset($descriptions[$candidate['colon'][1]])) && !$state['lazy'] && !$state['lineBlock'] && !$state['opaque']) {
                $matches[$candidate['match'][1]] = $candidate['match'];
            }
        }
        preg_match_all('/(?<!\\\\)\\{\\{ +\\$[A-Za-z0-9_][A-Za-z0-9_-]* +\\}\\}/', $content, $uses, PREG_OFFSET_CAPTURE);
        $lineStarts = array_keys($states);
        $line = 0;
        foreach ($uses[0] as $use) {
            while (($lineStarts[$line + 1] ?? PHP_INT_MAX) <= $use[1]) {
                $line++;
            }
            if (!$states[$lineStarts[$line]]['opaque']) {
                $matches[$use[1]] = $use;
            }
        }

        return ['match' => array_values($matches)];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
