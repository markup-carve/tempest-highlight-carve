<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempest\Highlight\Highlighter;

final class LineBlockTest extends TestCase
{
    private function highlight(string $source): string
    {
        $html = (new Highlighter())->parse($source, new CarveLanguage());
        self::assertSame($source, html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        return $html;
    }

    public function testBlockSyntaxAndLineCommentsAreTextButInlineHostsStillWork(): void
    {
        $html = $this->highlight("::: |\nfoo | bar {#x}\n|= a |\n%% line\nx %% tail\n#x *b* [a]{.y}\n:::\n");
        self::assertStringContainsString("\nfoo | bar {#x}\n|= a |\n%% line\nx %% tail\n", $html);
        self::assertStringContainsString('<span class="hl-variable">#x</span>', $html);
        self::assertStringContainsString('<span class="hl-generic">*b*</span>', $html);
        self::assertStringContainsString('<span class="hl-attribute">{.y}</span>', $html);
    }

    public function testItemAndShorterRun(): void
    {
        $html = $this->highlight("- ::: |\n  ::: note\n  :::\n\n:::: |\n:::\n::: note\n::::\n");
        self::assertStringStartsWith('<span class="hl-property">-</span>', $html);
        self::assertStringContainsString("\n  ::: note\n", $html);
        self::assertStringContainsString("\n:::\n::: note\n", $html);
        self::assertStringEndsWith('<span class="hl-comment">::::</span>' . "\n", $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function precedingBlocks(): iterable
    {
        yield 'BOM' => ["\u{FEFF}"];
        yield 'item code' => ["- ```php\n  a\n  ```\n\n"];
        yield 'indented code' => ["  ```\nx\n```\n\n"];
        yield 'indented closer' => ["```\nx\n   ```\n\n"];
        yield 'item comment' => ["- %%%\nx\n%%%\n\n"];
        yield 'quoted comment' => ["> %%% hidden\n> x\n> %%%\n\n"];
        yield 'metadata' => ["text\n\n---yaml\nx: y\n---\n\n"];
        yield 'bare dashes' => ["text\n\n---\n\n"];
    }

    #[DataProvider('precedingBlocks')]
    public function testEarlierBlocksDoNotDisableLaterText(string $before): void
    {
        $html = $this->highlight($before . "::: |\n```\n---\n::: note\n:::\n\n::: tip\n:::\n");
        self::assertStringContainsString("\n::: note\n", $html);
        self::assertStringContainsString('<span class="hl-comment">::: tip</span>', $html);
    }

    public function testCommentInsideQuotedItemAndShiftedCloser(): void
    {
        $html = $this->highlight("> - :::: |\n>   %%%\n>   hidden\n>   %%%\n>  ::: note\n>  :::::\n> ::: tip\n> :::\n");
        self::assertStringContainsString('hl-comment">  hidden</span>', $html);
        self::assertStringContainsString('&gt;</span>  ::: note', $html);
        self::assertStringContainsString('hl-comment">::: tip</span>', $html);
    }

    public function testFencedDataIsInjectedOnlyOutsideTheLineBlock(): void
    {
        foreach (['csv' => ',', 'tsv' => "\t"] as $language => $separator) {
            $data = "a{$separator}b";
            $fence = "```{$language}\n{$data}\n```\n";
            $html = $this->highlight("::: |\n{$fence}:::\n\n{$fence}");
            self::assertStringContainsString("\n{$fence}", $html);
            self::assertSame(1, substr_count($html, 'hl-operator'));
        }
    }

    public function testLongFenceNeedsNoRegexRepeatLimit(): void
    {
        $ticks = str_repeat('`', 70000);
        $html = $this->highlight("{$ticks}\ncode\n{$ticks}\n\n::: |\n::: note\n:::\n");
        self::assertStringContainsString('<span class="carve-code">code</span>', $html);
        self::assertStringContainsString("\n::: note\n", $html);
    }
}
