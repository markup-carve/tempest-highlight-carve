<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Opener and closer of a metadata block: frontmatter on line 1, or a typed opener after line 1 at column 0 below a
 * blank line or top-level attribute lines (C2-B-161, C2-B-164, C2-B-232, C2-B-233).
 */
#[PatternTest(input: '---
title: x
---', output: '---')]
#[PatternTest(input: '--- yaml', output: '--- yaml')]
#[PatternTest(input: 'Text' . "\n\n" . '---toml' . "\n" . 'a = 1' . "\n" . '---', output: '---toml')]
#[PatternTest(input: 'Text' . "\n\n" . '---JSON', output: '---JSON')]
#[PatternTest(input: 'Text' . "\n\n" . '{.x}' . "\n" . '---yaml', output: '---yaml')]
#[PatternTest(input: '{.x}' . "\n" . '---yaml', output: '---yaml')]
#[PatternTest(input: 'Text' . "\n" . '---yaml', output: null)]
#[PatternTest(input: 'Text' . "\n\n" . '  ---yaml', output: null)]
#[PatternTest(input: 'Text' . "\n\n" . '---', output: null)]
#[PatternTest(input: 'Text' . "\n\n" . '---x-y', output: null)]
#[PatternTest(input: '> x' . "\n" . '>' . "\n" . '> ---yaml', output: null)]
#[PatternTest(input: '::: note' . "\n\n" . '---yaml', output: null)]
#[PatternTest(input: '```' . "\n\n" . '---yaml' . "\n" . '```', output: null)]
final readonly class CarveFrontmatterDelimiterPattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/^(?:\\xEF\\xBB\\xBF)?(?<match>---(?: ?[A-Za-z0-9]+)?)[ \\t]*\\r?$/m';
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
            if ($states[$candidate[0][1]]['meta'] ?? false) {
                $matches[] = $candidate['match'];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
