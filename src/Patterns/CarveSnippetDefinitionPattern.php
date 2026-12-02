<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Marker of a 0.2 snippet definition at column 0 (C2-B-236), painted like a snippet use.
 */
#[PatternTest(input: '{$ver}: 0.2.0', output: '{$ver}:')]
#[PatternTest(input: '{$rel .badge}{.r}: [overview](/o)', output: '{$rel .badge}{.r}:')]
#[PatternTest(input: ' {$ver}: indented', output: null)]
#[PatternTest(input: '{$ver}:', output: null)]
#[PatternTest(input: '{$v #id}: x', output: null)]
#[PatternTest(input: 'text' . "\n" . '{$v}: x', output: null)]
#[PatternTest(input: 'text' . "\n\n" . '{$v}: x', output: '{$v}:')]
final readonly class CarveSnippetDefinitionPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<![^\\n]\\n)^(?<match>\\{\\$[A-Za-z0-9_][A-Za-z0-9_-]*(?:[ \\t]+[^#}\\n]*)?\\}(?:\\{[^#}\\n]*\\})*:)(?= [^\\n]*\\S)/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
