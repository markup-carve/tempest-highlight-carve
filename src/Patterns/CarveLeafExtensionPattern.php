<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Name and opening bracket of a 0.2 leaf extension line (C2-B-238): `::name[label]` and glued attribute blocks alone
 * on the line, and not as a lazy line below paragraph text (C2-B-239).
 */
#[PatternTest(input: '::youtube[dQw4w9WgXcQ]{title="T" width=640}', output: '::youtube[')]
#[PatternTest(input: '> ::embed[]', output: '::embed[')]
#[PatternTest(input: '::a[x] y', output: null)]
#[PatternTest(input: '::a-[x]', output: null)]
#[PatternTest(input: 'text' . "\n" . '::a[x]', output: null)]
final readonly class CarveLeafExtensionPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<![^\\n]\\n)^[ \\t]*(?:>[ \\t]?)*(?<match>::[A-Za-z_][A-Za-z0-9_-]*(?<![_-])\\[)(?=[^\\n]*\\](?:\\{[^}\\n]*\\})*[ \\t]*$)/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::KEYWORD;
    }
}
