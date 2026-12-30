<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use MarkupCarve\TempestHighlight\CsvLanguage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempest\Highlight\Highlighter;

final class DelimitedFenceTest extends TestCase
{
    private function highlight(string $source): string
    {
        $html = (new Highlighter())->parse($source, new CarveLanguage());
        self::assertSame($source, html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
        self::assertStringNotContainsString('display: none', $html);

        return $html;
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function literalFields(): iterable
    {
        foreach (['https://example.org', '{_data_}', '{*b*}', '{+a+}', '{-d-}', '{~b~}', '{:x:y:}', '/b/ *c* `d` # e'] as $field) {
            yield $field => [$field];
        }
    }

    #[DataProvider('literalFields')]
    public function testFieldsStayLiteralAndHoldNoCarveTokens(string $field): void
    {
        foreach (['csv' => ',', 'tsv' => "\t"] as $language => $separator) {
            foreach (["{$field}{$separator}2", "x{$separator}{$field}", "x{$separator}{$field}{$separator}z"] as $row) {
                $html = $this->highlight("```{$language}\n{$row}\n```\n\n# After\n");
                self::assertStringContainsString("<span class=\"hl-variable\">{$field}</span>", $html);
                self::assertStringContainsString('<span class="hl-keyword"># After</span>', $html);
            }
        }
    }

    public function testQuotedUrlIsOneString(): void
    {
        $html = $this->highlight("```csv\n\"https://example.org/a\",2\n```\n");
        self::assertStringContainsString('<span class="hl-value">&quot;https://example.org/a&quot;</span><span class="hl-property">,</span>', $html);
    }

    public function testStandaloneLanguageKeepsTempestMarkersLiteral(): void
    {
        self::assertSame(
            '<span class="hl-variable">{_a_}</span><span class="hl-property">,</span><span class="hl-variable">b</span>',
            (new Highlighter())->parse('{_a_},b', new CsvLanguage()),
        );
    }

    public function testFenceInAnItemStillEndsAtItsCloser(): void
    {
        $html = $this->highlight("- a\n\n  ```csv\n  x,y\n    k,\"a\n  b\"\n\n  p,q\n  ```\n\n  text\n");
        self::assertStringContainsString("<span class=\"hl-comment\">  ```</span>\n\n  text\n", $html);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function containers(): iterable
    {
        yield 'item' => ["- ```csv\n", '  '];
        yield 'quote' => ["> ```csv\n", '> '];
        yield 'nested quote' => ["> > ```csv\n", '> > '];
        yield 'item in a quote' => ["> - ```csv\n", '>   '];
        yield 'quote in an item' => ["- > ```csv\n", '  > '];
        yield 'footnote' => ["[^a]: ```csv\n", '      '];
    }

    #[DataProvider('containers')]
    public function testFenceInAContainerColorsItsFields(string $opener, string $prefix): void
    {
        $html = $this->highlight("{$opener}{$prefix}x,\"a\n{$prefix}b,c\"\n{$prefix}```\n\n# After\n");
        self::assertStringContainsString('<span class="hl-variable">x</span><span class="hl-property">,</span><span class="hl-value">&quot;a', $html);
        self::assertStringContainsString('b,c&quot;</span>', $html);
        self::assertSame(1, substr_count($html, 'hl-property">,<'));
        self::assertSame(0, substr_count($html, 'carve-code'));
        self::assertStringContainsString('<span class="hl-keyword"># After</span>', $html);
    }

    public function testQuoteMarksStayOutsideAStringOverSeveralRows(): void
    {
        $html = $this->highlight("> ```tsv\n> \"a\n>\n> b\"\tc\n> ```\n");
        self::assertSame(5, substr_count($html, '<span class="hl-property">&gt;</span>'));
        self::assertStringContainsString("<span class=\"hl-value\">b&quot;</span><span class=\"hl-property\">\t</span>", $html);
    }

    public function testBlankRowsAtEitherEndLeaveTheFenceInItsItem(): void
    {
        foreach (["\n  x,y\n", "  x,y\n\n", "\n\n  x,y\n \n", "\n"] as $body) {
            $html = $this->highlight("- ```csv\n{$body}  ```\n\n  *after*\n");
            self::assertStringContainsString("<span class=\"hl-comment\">  ```</span>\n\n  <span", $html, $body);
            self::assertSame(0, substr_count($html, 'carve-code'), $body);
        }
    }

    public function testMarginCountsFromTheLastQuote(): void
    {
        $html = $this->highlight("- >   ```csv\n  >   \"a,b\",x\n  >   ```\n");
        self::assertStringContainsString('<span class="hl-value">&quot;a,b&quot;</span><span class="hl-property">,</span>', $html);
    }

    public function testSiblingItemStillEndsAnotherFence(): void
    {
        $html = $this->highlight("- a\n\t- ```php\n\t  x\n\t- b\n\n# After\n");
        self::assertStringContainsString('<span class="hl-keyword"># After</span>', $html);
    }

    public function testTabReachesTheColumnOfAnIndentedFence(): void
    {
        $html = $this->highlight("- a\n\n    ```php\n\t*inside*\n    ```\n\n    *after*\n");
        self::assertStringContainsString("<span class=\"hl-comment\">    ```</span>\n\n    <span class=\"hl-generic\">*after*", $html);
        self::assertStringContainsString("<span class=\"carve-code\">\t*inside*</span>", $html);
    }

    public function testIndentationOfTheFenceIsNoDataAndTheRestIs(): void
    {
        $html = $this->highlight("- ```tsv\n\t\tb\n  ```\n\n  *after*\n");
        self::assertStringContainsString("\n\t<span class=\"hl-injection\"><span class=\"hl-property\">\t</span><span class=\"hl-variable\">b</span>", $html);
        self::assertSame(0, substr_count($html, 'carve-code'));
        self::assertStringContainsString('<span class="hl-variable"> </span><span class="hl-property">,</span>', $this->highlight("```csv\n ,b\n```\n"));
        self::assertStringContainsString('  <span class="hl-injection"><span class="hl-value">&quot;a&quot;', $this->highlight("  ```csv\n  \"a\",b\n  ```\n"));
    }

    public function testLongBodyKeepsItsColors(): void
    {
        $html = $this->highlight("```csv\n" . str_repeat("a,https://example.org\n", 5000) . "```\n");
        self::assertSame(5000, substr_count($html, 'hl-variable">https://example.org</span>'));
    }
}
