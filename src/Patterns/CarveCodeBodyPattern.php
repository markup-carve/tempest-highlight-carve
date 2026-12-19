<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use MarkupCarve\TempestHighlight\Tokens\CarveCodeTokenType;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenType;

/**
 * The body of a code fence, one token per row.
 *
 * The token holds no children, so headings, emphasis and markers inside the
 * fence stay plain code. A fence in a quote keeps its `>` prefix outside the
 * token and ends where a row drops one of the opener's `>` markers. Only a
 * closer at the opener's column closes it; a row left of that column ends the
 * holding item, and with it the fence. An
 * unprefixed `csv` or `tsv` body is left to its injection, and a backtick line
 * inside a `%%%` comment opens nothing.
 */
#[PatternTest(input: '```
# not a heading
```', output: '# not a heading')]
#[PatternTest(input: '> ```
> *a*
> ```', output: '*a*')]
#[PatternTest(input: '```
```', output: null)]
#[PatternTest(input: '. ```php
  $a', output: '  $a')]
#[PatternTest(input: 'a. ```php
   $a', output: '   $a')]
#[PatternTest(input: 'ii. ```php
    $a', output: '    $a')]
#[PatternTest(input: '- [ ] ```php
      $a', output: '      $a')]
#[PatternTest(input: '+ ```php
  $a', output: null)]
final readonly class CarveCodeBodyPattern implements Pattern
{
    /**
     * @return array{match?: array<int, array{0: string, 1: int}>}
     */
    public function match(string $content): array
    {
        $matches = LineShape::codeBodies($content);

        return $matches === [] ? [] : ['match' => $matches];
    }

    /**
     * The start offsets of the lines inside a code fence or a `%%%` comment, closers included: text there opens nothing.
     *
     * @return array<int, true>
     */
    public function inertLines(string $content): array
    {
        return LineShape::inertLines($content);
    }

    public function getTokenType(): TokenType
    {
        return CarveCodeTokenType::Code;
    }
}
