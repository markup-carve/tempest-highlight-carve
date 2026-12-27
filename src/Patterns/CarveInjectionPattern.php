<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use Tempest\Highlight\Escape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * A body that an injection has already highlighted. Tempest's own expression exhausts the PCRE limits on a CSV body of
 * some 100 rows, so split at the marks instead.
 */
#[PatternTest(input: 'a❿b❿c', output: 'b')]
#[PatternTest(input: 'a b', output: null)]
final readonly class CarveInjectionPattern implements Pattern
{
    /**
     * @return array{match: list<array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = [];
        $offset = 0;
        foreach (explode(Escape::INJECTION_TOKEN, $content) as $index => $part) {
            if ($index % 2 === 1) {
                $matches[] = [$part, $offset];
            }
            $offset += strlen($part) + strlen(Escape::INJECTION_TOKEN);
        }

        return ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::INJECTION;
    }
}
