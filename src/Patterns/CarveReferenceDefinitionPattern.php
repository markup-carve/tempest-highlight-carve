<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineBlockPattern;
use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Link, footnote and abbreviation definitions.
 */
#[PatternTest(input: '[ref]: /url', output: '[ref]:')]
#[PatternTest(input: '[^1]: a note', output: '[^1]:')]
#[PatternTest(input: "text\n[ref]: /url", output: null)]
#[PatternTest(input: '*[HTML]: HyperText', output: '*[HTML]:')]
final readonly class CarveReferenceDefinitionPattern implements Pattern
{
    use LineBlockPattern {
        match as private matchView;
    }

    private const bool INLINE = false;

    public function getPattern(): string
    {
        return '/^(?<match>[ \\t]*(?:\\[\\^?(?:\\\\.|[^\\\\\\[\\]\\n])++\\]|\\*\\[[^\\]\\n]+\\]):)(?=[ \\t])/m';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = $this->matchView($content)['match'];
        $states = LineShape::states($content);

        return ['match' => array_values(array_filter($matches, static fn (array $match): bool => !$states[$match[1]]['lazy']))];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
