<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

#[PatternTest(input: 'a,"b,c"', output: '"b,c"')]
final readonly class DelimitedStringPattern implements Pattern
{
    use IsPattern {
        match as private matchWhole;
    }

    public function __construct(private string $separator = ',', private bool $splitRows = false)
    {
    }

    /**
     * @return array{match?: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = $this->matchWhole($content);
        if (!$this->splitRows) {
            return $matches;
        }
        $rows = [];
        foreach ($matches['match'] ?? [] as [$value, $offset]) {
            foreach (explode("\n", $value) as $row) {
                if ($row !== '') {
                    $rows[] = [$row, $offset];
                }
                $offset += strlen($row) + 1;
            }
        }

        return ['match' => $rows];
    }

    public function getPattern(): string
    {
        $separator = preg_quote($this->separator, '/');

        return '/(?:(?<=\A)|(?<=\n)|(?<=' . $separator . '))(?<match>"(?:""|[^"])*+(?:"[^' . $separator . '\n]*+|\z))/';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VALUE;
    }
}
