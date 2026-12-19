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
    private const string OPENER = '/^(?<prefix>(?:[ \t]*(?:>|[-*](?:[ \t]+\[[ xX]\])?|\d{1,9}[.)]|\.|[A-Za-z][.)]|(?:(?=[ivxlcdm]{2})m{0,3}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3})|(?=[IVXLCDM]{2})M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3}))[.)]|\[\^[^\]\n]+\]:)(?=[ \t]))*[ \t]*)(?<fence>`{3,})(?<info>[^\n]*)$/';

    /**
     * Info strings whose body `DelimitedFenceInjection` highlights instead.
     */
    private const string INJECTED = '/^(?:csv|tsv)[ \t]*\r?$/';

    private const string COMMENT_FENCE = '/^[ \t]*(%{3,})[ \t]*\r?$/';

    /**
     * @return array{match?: array<int, array{0: string, 1: int}>}
     */
    public function match(string $content): array
    {
        $matches = $this->scan($content)['match'];

        return $matches === [] ? [] : ['match' => $matches];
    }

    /**
     * The start offsets of the lines inside a code fence or a `%%%` comment, closers included: text there opens nothing.
     *
     * @return array<int, true>
     */
    public function inertLines(string $content): array
    {
        return $this->scan($content)['inert'];
    }

    /**
     * @return array{match: array<int, array{0: string, 1: int}>, inert: array<int, true>}
     */
    private function scan(string $content): array
    {
        $matches = [];
        $inert = [];
        $offset = 0;
        $fence = null;
        $depth = 0;
        $indent = 0;
        $injected = false;
        $comment = null;
        $lineBlock = null;
        $blankAbove = false;
        foreach (explode("\n", $content) as $line) {
            $length = strlen($line);
            $start = $offset;
            $offset += $length + 1;
            if ($fence !== null) {
                $rest = $this->stripQuotes($line, $depth);
                $inert[$start] = true;
                $blank = $rest !== null && trim($rest) === '';
                $column = $rest === null ? 0 : strspn($rest, " \t");
                if ($rest !== null && ($blank || $column >= $indent)) {
                    if ($column === $indent && preg_match('/^' . preg_quote($fence[0], '/') . '{' . strlen($fence) . ',}[ \t]*\r?$/', substr($rest, $column))) {
                        $fence = null;

                        continue;
                    }
                    $body = rtrim($rest, "\r");
                    if (!$injected && !$blank) {
                        $matches[] = [$body, $start + $length - strlen($rest)];
                    }

                    continue;
                }
                // The quote or item that holds the fence ended on this line.
                unset($inert[$start]);
                $fence = null;
            }
            if ($comment !== null) {
                $inert[$start] = true;
                if (preg_match(self::COMMENT_FENCE, $line, $c) && strlen($c[1]) >= strlen($comment)) {
                    $comment = null;
                }

                continue;
            }
            if (preg_match(self::COMMENT_FENCE, $line, $c)) {
                $comment = $c[1];

                continue;
            }
            // A line-block body is text, so a backtick run there opens no fence; a comment block still does.
            $role = $lineBlock === null ? 'exit' : LineShape::lineBlockLine($line, $lineBlock['depth'], $lineBlock['indent'], $blankAbove);
            // A quote-only line is blank inside the quote that holds the line block.
            $blankAbove = trim(LineShape::insideQuotes($line, $lineBlock['depth'] ?? 0) ?? '') === '';
            if ($role !== 'exit') {
                $lineBlock = $role === 'close' ? null : $lineBlock;

                continue;
            }
            $lineBlock = LineShape::lineBlockOpener($line);
            if ($lineBlock === null) {
                $this->open($line, $fence, $depth, $indent, $injected);
            }
        }

        return ['match' => $matches, 'inert' => $inert];
    }

    public function getTokenType(): TokenType
    {
        return CarveCodeTokenType::Code;
    }

    private function open(string $line, ?string &$fence, int &$depth, int &$indent, bool &$injected): void
    {
        if (!preg_match(self::OPENER, $line, $m) || ($m['fence'][0] === '`' && str_contains($m['info'], '`'))) {
            return;
        }
        $fence = $m['fence'];
        $depth = (int)preg_match_all('/(?<![^ \t])>/', $m['prefix']);
        $indent = strlen((string)$this->stripQuotes($m['prefix'], $depth));
        $injected = trim($m['prefix']) === '' && preg_match(self::INJECTED, $m['info']) === 1;
    }

    private function stripQuotes(string $line, int $depth): ?string
    {
        $rest = $line;
        for ($i = 0; $i < $depth; $i++) {
            if (!preg_match('/^[ \t]*>[ ]?/', $rest, $m)) {
                return null;
            }
            $rest = substr($rest, strlen($m[0]));
        }

        return $rest;
    }
}
