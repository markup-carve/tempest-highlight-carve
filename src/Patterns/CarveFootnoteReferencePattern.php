<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\BracketPairs;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Footnote reference, and the brackets of an inline note.
 */
#[PatternTest(input: 'text[^1] more', output: '[^1]')]
#[PatternTest(input: 'an ^[inline note]', output: '^[')]
final readonly class CarveFootnoteReferencePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '(?<match>\\[\\^[^\\]\\n]+\\]|\\^\\[)';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all('/' . $this->getPattern() . '/', $content, $found, PREG_OFFSET_CAPTURE);
        $matches = $found['match'];
        $closers = str_contains($content, '^[') ? BracketPairs::closers($content) : [];
        foreach ($found['match'] as [$value, $offset]) {
            if ($value === '^[' && isset($closers[$offset + 1])) {
                $matches[] = [']', $closers[$offset + 1]];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::TYPE;
    }
}
