<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\BracketPairs;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Name and brackets of a 0.2 inline directive.
 */
#[PatternTest(input: 'See :wiki[Home] now', output: ':wiki[')]
#[PatternTest(input: ':term[Tree] :cite[doe] :index[Tree]', output: ':term[')]
#[PatternTest(input: ':color[red] and :spoiler[secret]', output: ':color[')]
#[PatternTest(input: ':unknown[content]', output: ':unknown[')]
#[PatternTest(input: ':wiki[outer [inner]]', output: ':wiki[')]
#[PatternTest(input: ':wiki[`[`]', output: ':wiki[')]
#[PatternTest(input: ':wiki[unfinished and [other]', output: null)]
#[PatternTest(input: '\\:wiki[escaped]', output: null)]
#[PatternTest(input: 'std::vec[0]', output: null)]
#[PatternTest(input: '\\::name[x]', output: ':name[')]
#[PatternTest(input: ':a-[x] :a_[x]', output: null)]
#[PatternTest(input: ':_x[y]', output: ':_x[')]
#[PatternTest(input: 'https://example.com/a[b]', output: null)]
final readonly class CarveInlineDirectivePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/(?<![A-Za-z0-9_\\x2f\\x5c])(?<!(?<!\\x5c):)(?<match>:[A-Za-z_][A-Za-z0-9_-]*(?<![_-])\\[)/';
    }

    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        preg_match_all($this->getPattern(), $content, $candidates, PREG_OFFSET_CAPTURE);
        $closers = $candidates['match'] === [] ? [] : BracketPairs::closers($content);
        $matches = [];
        foreach ($candidates['match'] as [$value, $offset]) {
            $close = $closers[$offset + strlen($value) - 1] ?? null;
            if ($close !== null) {
                $matches[] = [$value, $offset];
                $matches[] = [']', $close];
            }
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::KEYWORD;
    }
}
