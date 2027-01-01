<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use MarkupCarve\TempestHighlight\Patterns\CarveIncludePattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempest\Highlight\Highlighter;

final class CarveLanguageTest extends TestCase
{
    #[DataProvider('inventory')]
    public function testUpgradeInventory(string $source, string $fragment, bool $present): void
    {
        $html = (new Highlighter())->addLanguage(new CarveLanguage())->parse($source, 'carve');
        self::assertSame($present, str_contains($html, $fragment), $html);
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function inventory(): iterable
    {
        yield 'lazy item fence body' => ["text\n- ```php\n  QQ\n  ```", 'carve-code', false];
        yield 'bare fence after lazy item opens' => ["text\n- ```php\n  QQ\n  ```\n  real", 'carve-code">  real</span>', true];
        yield 'lazy quote fence' => ["text\n> ```php\n> QQ", 'carve-code', false];
        yield 'lazy quote below item' => ["- a\n> ```php\n> QQ", 'carve-code', false];
        yield 'lazy item below quote' => ["> q\n- ```php\n  QQ", 'carve-code', false];
        yield 'repeated lazy quote in div' => ["::: note\ntext\n> lazy\n> ```php\n> QQ\n:::", 'carve-code', false];
        yield 'existing quote fence interrupts' => ["> q\n> ```php\n> QQ", 'carve-code">QQ</span>', true];
        yield 'lazy quote leaf' => ["text\n> ::embed[x]", 'hl-keyword', false];
        yield 'lazy quote heading' => ["text\n> # H", 'hl-keyword', false];
        yield 'escaped quote before lazy heading' => ["\\> text\n> = H", 'hl-keyword', false];
        yield 'lazy heading keeps paragraph open' => ["text\n> # H\n> ::embed[x]", 'hl-keyword', false];
        yield 'sibling item heading' => ["- a\n- # H", 'hl-keyword"># H</span>', true];
        yield 'nested quote item leaf' => ["> - a\n>   - ::embed[x]", 'hl-keyword">::embed[</span>', true];
        yield 'second paragraph retains item' => ["- one\n\n  more\n- ```php\n  body\n  ```", 'carve-code">  body</span>', true];
        yield 'quote opened behind item' => ["- > text\n  > ```php\n  > QQ\n  > ```", 'carve-code">QQ</span>', true];
        yield 'heading continuation before quote' => ["# A\n  continuation\n> ```php\n> QQ", 'carve-code">QQ</span>', true];
        yield 'nested letter above one' => ["- parent\n  b. ::embed[x]", 'hl-keyword', false];
        yield 'nested number above one' => ["- parent\n  2. # H", 'hl-keyword', false];
        yield 'nested value one' => ["- parent\n  1. # H", 'hl-keyword', true];
        yield 'initial before heading' => ['J. # H', 'hl-keyword', false];
        yield 'initial before leaf' => ['J. ::embed[x]', 'hl-keyword', false];
        yield 'quote with tab' => [">\t# H", 'hl-keyword', false];
        yield 'leaf in metadata' => ["---yaml\na. ::embed[x]\n---", 'hl-keyword', false];
        yield 'incomplete pipe row' => ["text\n| not a row\n# H", 'hl-keyword', false];
        yield 'list marker below a footnote definition is lazy' => ["[^1]: note\n- item", 'hl-property', false];
        yield 'number below a footnote definition is lazy' => ["[^1]: note\n1. item", 'hl-property', false];
        yield 'list marker below a later paragraph of a footnote is lazy' => ["[^1]: note\n\n  more\n- item", 'hl-property', false];
        yield 'list marker below a second footnote is lazy' => ["[^1]: note\n[^2]: note\n- item", 'hl-property', false];
        yield 'indented item in a footnote' => ["[^1]: note\n  - item", 'hl-property">-', true];
        yield 'item below an item of a footnote' => ["[^1]: - one\n- two", 'hl-property">-</span> two', true];
        yield 'item below a blank line and a footnote' => ["[^1]: note\n\n- item", 'hl-property">-', true];
        yield 'item below a link definition and a footnote' => ["[^1]: note\n[r]: /url\n- item", 'hl-property">-', true];
        yield 'heading shape in a quote below a footnote is lazy' => ["[^1]: note\n\n> quote\n[r]: /url\n= H", 'hl-keyword', false];
        yield 'heading below a quote in a footnote' => ["[^1]: note\n\n  > quote\n[r]: /url\n= H", 'hl-keyword">= H', true];
        yield 'item below footnote-shaped text of an item' => ["- one\n[^1]: text\n- two", 'hl-property">-</span> two', true];
        yield 'item below an indented footnote shape in an item' => ["- one\n  [^1]: text\n- two", 'hl-property">-</span> two', true];
        yield 'list marker below an indented abbreviation is lazy' => ["  *[A]: text\n- item", 'hl-property', false];
        yield 'list marker below a quoted abbreviation is lazy' => ["> *[A]: text\n- item", 'hl-property">-', false];
        yield 'item below an abbreviation shape in an item' => ["- one\n  *[A]: text\n- two", 'hl-property">-</span> two', true];
        yield 'item below a link definition shape in an item' => ["- one\n  [r]: /url\n- two", 'hl-property">-</span> two', true];
        yield 'heading below the title of a definition' => ["[r]: /u\n  \"T\"\n# H", 'hl-keyword"># H</span>', true];
        yield 'U-001 lazy heading' => ["text\n# Heading\n", 'hl-keyword', false];
        yield 'U-014 plus attachment' => ["- first\n+\n> note\n", 'hl-property">+</span>', true];
        yield 'U-031 one-line attribute' => ["{.note}\nParagraph.\n", 'hl-attribute', true];
        yield 'U-032 wrapped attribute' => ["{.a\n .b}\nParagraph.\n", 'hl-attribute', false];
        yield 'U-044 underscore break removed' => ["para\n\n___\n", 'hl-comment', false];
        yield 'U-045 spaced break removed' => ["* * *\n\n- - -\n", 'hl-comment', false];
        yield 'U-049 indented closer' => ["```\ncode\n   ```\nafter\n", 'carve-code">after</span>', false];
        yield 'C2-B-109 indented closer ends the fence' => ["```php\nx\n  ```\n# Real\n", 'hl-keyword"># Real</span>', true];
        yield 'C2-B-029 dedented body line is code' => ["  ```php\n# example\n  ```\n# Real\n", 'carve-code"># example</span>', true];
        yield 'C2-B-029 heading below a dedented body' => ["  ```php\n# example\n  ```\n# Real\n", 'hl-keyword"># Real</span>', true];
        yield 'C2-B-108 comment opener with text hides a heading' => ["%%% note\n# hidden\n%%%\n# Real\n", 'hl-keyword"># hidden', false];
        yield 'C2-B-110 heading below a comment with opener text' => ["%%% note\n# hidden\n%%%\n# Real\n", 'hl-keyword"># Real</span>', true];

        foreach (['- [!] ', '1. [x] ', '-{.a} ', '3){#i} [>] '] as $marker) {
            yield 'fence behind ' . $marker => [$marker . "```php\n  # In code\n  ```\n  regular text\n", 'carve-code">  # In code</span>', true];
            yield 'text below the fence behind ' . $marker => [$marker . "```php\n  # In code\n  ```\n  regular text\n", 'carve-code">  regular', false];
            yield 'heading behind ' . $marker => [$marker . "# Done\n", 'hl-keyword"># Done</span>', true];
        }

        yield 'C2-B-046 unknown task state is text' => ["- [y] # Done\n", 'hl-keyword', false];

        foreach (['{.row}', ' {.row}', ' %% note', '{.row} %% note'] as $suffix) {
            yield 'heading below a row with ' . $suffix => ['| a |' . $suffix . "\n# Heading\n", 'hl-keyword"># Heading</span>', true];
        }

        yield 'C2-B-166 text behind the last pipe is no row' => ["| a | b\n# Heading\n", 'hl-keyword', false];
        yield 'C2-B-069 heading below a term' => [":: Term\n= Heading\n", 'hl-keyword">= Heading</span>', true];
        yield 'C2-B-148 heading below a caption' => ["| a |\n^ Cap\n= Heading\n", 'hl-keyword">= Heading</span>', true];
        yield 'caret line below text is no caption' => ["text\n^ Cap\n= Heading\n", 'hl-keyword', false];
        yield 'C2-B-245 heading below an effective plus' => ["- a\n+\n# h\nz\n", 'hl-keyword"># h</span>', true];
        yield 'plus outside a container is text' => ["a\n+\n# h\n", 'hl-keyword', false];
        yield 'marker without content opens no item' => ["- \n- # h\n", 'hl-keyword', false];

        foreach (['A. Smith', 'II. Background', '1234567890. test', 'civil. work', '. . . gone', '+ [x] text'] as $text) {
            yield 'paragraph ' . $text => [$text . "\n", '<span', false];
        }

        yield 'C2-B-046 ordered task' => ["a) [x] yes\n", 'a)</span> <span class="hl-value">[x]</span>', true];
        yield 'C2-B-046 Roman ordered task' => ["II) [!] blocked\n", 'II)</span> <span class="hl-value">[!]</span>', true];
        yield 'C2-B-123 markers in a line block are text' => ["::: |\n- one\n1. two\n> three\n. four\n:::\n", "\n- one\n1. two\n&gt; three\n. four\n", true];
        yield 'C2-B-123 quote marks that hold a line block keep their color' => ["> ::: |\n> > three\n> :::\n", 'hl-property">&gt;</span> &gt; three', true];

        foreach (["---yaml\n", "Text\n\n---yaml\n"] as $opener) {
            yield 'metadata payload is literal below ' . $opener => [$opener . "# foo\n- item\nurl: *var*\n```txt\n%%%\n---\n# Heading\n", "<span class=\"hl-comment\"># foo</span>\n<span class=\"hl-comment\">- item</span>\n<span class=\"hl-comment\">url: *var*</span>\n<span class=\"hl-comment\">```txt</span>\n<span class=\"hl-comment\">%%%</span>\n", true];
        }

        yield 'a fence run in metadata does not hide a definition' => ["---yaml\n```\n---\n\n:: a\n: b\n", 'hl-property">:</span> b', true];

        foreach (['{:fr}', '{ .lead }', '{hidden}'] as $attributes) {
            yield 'C2-B-091 attribute line ' . $attributes => [$attributes . "\nText\n", 'hl-attribute">' . $attributes . '</span>', true];
        }

        yield 'attribute line above a CSV fence' => ["{table}\n```csv\na,b\n```\n", 'hl-attribute">{table}</span>', true];
        yield 'C2-I-036 unattached attributes are text' => ["Plain {.lead} text\n", 'hl-attribute', false];
        yield 'attribute line in a paragraph is text' => ["Text\n{.lead}\n", 'hl-attribute', false];
        yield 'C2-B-171 equals sign glued to text' => ["|=price | unit |\n|=SUM(A1)| b |\n", '|=</span>', false];
        yield 'C2-B-171 empty header cell' => ["|=| a |\n", 'hl-property">|=</span>', true];
        yield 'markers in a paragraph are text' => ["Text\n1.{hidden} [x] hello\n- [x] b\n. c\n", '<span', false];
        yield 'sibling task below an item' => ["- [x] a\n- [ ] b\n", 'hl-value">[ ]</span> b', true];
        yield 'colon in text holds no attribute' => ["Example:{id}\n", 'hl-attribute', false];
        yield 'pipe in text holds no attribute' => ["A|{hidden} B\n", 'hl-attribute', false];
        yield 'symbol with an attribute' => [":smile:{.a}\n", 'hl-attribute">{.a}</span>', true];
        yield 'attribute line below a continued row' => ["| a |\n+ b |\n{.x}\nText\n", 'hl-attribute">{.x}</span>', true];
        yield 'second definition below a comment block' => [":: T\n: a\n  %%%\n  note\n  %%%\n: b\n", 'hl-property">:</span> b', true];
        yield 'colon line without a term' => [": {hidden}\ntext\n", 'hl-attribute', false];
        yield 'attribute line of a definition' => [":: T\n: {.a}\n  Text\n", 'hl-attribute">{.a}</span>', true];
        yield 'task in a definition' => [":: T\n: body\n  - [x] nested\n", 'hl-value">[x]</span>', true];
        yield 'escaped pipe holds no attribute' => ["| a \\|{.x} b |\n", 'hl-attribute', false];
        yield 'continued row outside the quote of the table' => ["> | a |\n+ b |\n{.x}\nText\n", 'hl-attribute', false];
        yield 'colon line below a comment block below a term' => [":: T\n  %%%\n  note\n  %%%\n: body\n", 'hl-property">:</span> body', false];
        yield 'second continued row outside the quote' => ["> | a |\n+ b |\n+ c |\n{.x}\nText\n", 'c <span', false];
        yield 'continued row in a quote in an item' => ["- > | a |\n  > + b |\n  > {.x}\n  > Text\n", 'hl-attribute">{.x}</span>', true];
        yield 'list below text that is no definition' => [":: T\n  %%%\n  note\n  %%%\n: body\n  - [x] test\n", 'hl-value', false];
        yield 'attribute behind a table below a term' => [":: T\n  | cell |\n: {.a}\n  Text\n", 'hl-attribute', false];
        yield 'term text with a pipe' => [":: T\n  | not a row\n: {.a}\n  Text\n", 'hl-attribute">{.a}</span>', true];
        yield 'continued row outside the item of the table' => ["- > | a |\n> + b |\n> {.x}\n> Text\n", 'hl-attribute', false];
        yield 'continued row behind an item with a quote mark in its attribute' => ["-{title=\"a > b\"} | a |\n  + b |\n", 'b <span class="hl-property">|</span>', true];
        yield 'row in a new quote below a table' => ["| a |\n> + b |\n> {.x}\n> Text\n", 'hl-attribute', false];
        yield 'continued row outside the second table' => ["| a |\n- > | b |\n+ c |\n", 'c <span', false];
        yield 'text below a blank line under a term' => [":: T\n\n  | not a row\n: {.a}\n  Text\n", 'hl-attribute', false];
        yield 'continued row outside the inner item of the table' => ["- - | a |\n    | b |\n + c |\n", 'c <span', false];
        yield 'comment below a blank line under a term' => [":: T\n\n  %% note\n: {.a}\n  Text\n", 'hl-attribute">{.a}</span>', true];
        yield 'continued row below a footnote marker in a quote' => ["> [^n]: | a |\n>   | b |\n> + c |\n", 'c <span class="hl-property">|</span>', true];
        yield 'row behind a footnote marker in a quote' => ["> [^n]: | a |\n> + b |\n", 'b <span', false];
        yield 'row behind a quoted footnote label in a quote' => ["> [^\"a\"]: | a |\n", 'hl-property">|', false];
        yield 'footnote text in a single-quoted attribute' => ["-{title='a [^n]: b'} | a |\n", 'hl-property">|', true];
        yield 'footnote text in an attribute' => ["-{title=\"a [^n]: b\"} > | a |\n  > + b |\n", 'b <span class="hl-property">|</span>', true];
        yield 'code over a lazy line that looks like a comment' => ["a `b\n> %% note\nc` end\n", 'hl-comment', false];
        yield 'link behind an unbalanced bracket in a destination' => ["[x](abc[def) [foo](bar)\n", 'hl-type">[foo](bar)</span>', true];
        yield 'format behind code in two backticks' => ["# test ``hi``{=html} tail\n", 'hl-keyword">{=html} tail</span>', true];
        yield 'comment in deep quotes' => [str_repeat('> ', 2000) . "a\n" . str_repeat('> ', 2000) . "%% note\n", 'hl-comment">%% note', true];
        yield 'heading text behind verbatim code with a format' => ["# aa !`hi`{=html} tail\n", 'hl-keyword"> tail</span>', true];
        yield 'heading text behind raw content' => ["# ABC `hello`{=foo1} tail\n", 'hl-keyword"> tail</span>', true];
        yield 'pipe in text' => ["A | B\n", 'hl-property', false];
        yield 'C2-B-166 unclosed row' => ["| not a row\n", 'hl-property', false];
        yield 'continued row keeps its pipes' => ["| a |\n+ b |\n", 'b <span class="hl-property">|</span>', true];
        yield 'escaped pipe and pipe in code separate no cells' => ["| a \\| `b|c` |\n", '`b|c`', true];
        yield 'row behind an item and quote marker' => ["- > | a |\n", 'hl-property">|</span> a <span class="hl-property">|</span>', true];
        yield 'row behind a BOM' => ["\u{FEFF}| a |\n", 'hl-property">|</span> a <span class="hl-property">|</span>', true];
        yield 'C2-I-015 code across lines, first line' => ["line `code\n*hidden*` ok\n", 'hl-value">`code</span>', true];
        yield 'C2-I-015 code across lines, second line' => ["line `code\n*hidden*` ok\n", 'hl-value">*hidden*`</span> ok', true];
        yield 'code across quoted lines keeps the quote marks' => ["> a `b\n> c` d\n", '<span class="hl-property">&gt;</span> <span class="hl-value">c`</span> d', true];
        yield 'code ends with its paragraph' => ["a `b\n\nc` d\n", 'hl-value', false];
        yield 'code ends at a comment line' => ["a `b\n%% c\nd` e\n", 'hl-value', false];
        yield 'code ends with its line of verse' => ["::: |\na `b\nc` d\n:::\n", 'hl-value', false];
        yield 'code ends with its cell' => ["| a `b |\n| c` d |\n", 'hl-value', false];
        yield 'code across a heading continuation' => ["# a `b\n  c` d\n", 'hl-value">c`</span><span class="hl-keyword"> d</span>', true];
        yield 'C2-I-017 unmatched backtick in a heading' => ["# `open %% note\n", 'hl-keyword"># `open </span><span class="hl-comment">%% note</span>', true];
        yield 'unmatched backtick in a caption' => ["| a |\n^ `open %% note\n", ' `open <span class="hl-comment">%% note</span>', true];
        yield 'C2-I-005 code hides a closing star' => ["*a `b* c`\n", '*a <span class="hl-value">`b* c`</span>', true];
        yield 'C2-I-005 escape hides a closing star' => ["*a \\* b*\n", 'b*</span>', true];
        yield 'C2-I-005 link destination hides a closing slash' => ["/a [b](c/d) e/\n", ' e/</span>', true];
        yield 'C2-B-223 emphasis ends with its cell' => ["| *one | two* |\n", 'hl-generic', false];
        yield 'C2-B-223 bold italic ends with its cell' => ["| */one | two/* |\n", 'hl-generic', false];
        yield 'emphasis in a cell' => ["| *one* | two |\n", 'hl-generic">*one*</span>', true];
        yield 'pipe in text does not end emphasis' => ["*a|b*\n", 'hl-generic">*a|b*</span>', true];
        yield 'C2-B-133 comment ends with its cell' => ["| a %% b | *c* |\n", 'hl-generic">*c*</span>', true];
        yield 'C2-I-047 letters outside ASCII bound no emphasis' => ["λ*yes*λ é/foo/é\n", 'hl-generic', false];
        yield 'C2-I-047 strong between underscores' => ["_*a*_\n", '_<span class="hl-generic">*a*</span>_', true];
        yield 'C2-I-048 emphasis between underscores' => ["_/b/_\n", '_<span class="hl-generic">/b/</span>_', true];
        yield 'emphasis in typographic quotes' => ["“*a*”\n", 'hl-generic">*a*</span>', true];
        yield 'C2-I-067 balanced link destination' => ["[docs](https://example.org/a_(b))\n", '(b))</span>', true];
        yield 'C2-I-067 whitespace in a link destination' => ["[bad](a b)\n", 'hl-type', false];
        yield 'C2-I-021 raw format with a digit' => ["`x`{=foo1}\n", 'hl-value">`x`{=foo1}</span>', true];

        foreach (
            [
                'below a dedented description' => ":: T\n: d\n  ```php\n  x\n# H",
                'below a colon line without a list' => ": %%% note\ntext\n\n# H",
                'below a comment in a description' => ":: T\n: %%% c\n  x\n  %%%\n# H",
                'below a fence behind an attributed marker' => "- a\n  -{.x} ```php\n    code\n    ```\n  # H",
                'below the caption of a figure div' => "::: figure\nx\n:::\n^ Cap\n# H",
                'below a sibling item in a description' => ":: T\n: d\n\n  - item\n    %%%\n    x\n  - next\n\n# H",
                'below a fence under a term' => ":: T\n  %%%\nx\n  %%%\n# H",
                'below a fence after a quoted description' => "> :: T\n> : d\n\n  %%% c\nx\n  %%%\n# H",
                'below the caption of a wide figure div' => ":::: figure\n:::\nx\n:::\n::::\n^ Cap\n# H",
                'below the caption of a figure div with colon text' => "::: figure\n:::[x]\n:::\n^ Cap\n# H",
                'below the caption after an item with an open div' => "::: figure\n- ::: note\n  x\n\n:::\n^ Cap\n# H",
                'below a fence after a lazy line of a description' => ":: T\n: d\nlazy\n  ```php\n  x\n# H",
                'below a dedented fence after a description' => ":: T\n: d\n```php\nx\n```\n# H",
                'below a figure in an item with a lazy line' => "- ::: figure\n  text\nlazy\n  :::\n  ^ Cap\n  # H",
                'below a fence after colons in the text of a description' => ":: T\n: d\n:::[x]\n  ```php\n  x\n# H",
                'below a fence in the next quote' => "> - x\nlazy\n\n>   ```php\n> x\n>   ```\n> # H",
                'below a caption after text with a colon run' => "> ::: figure\n> text\nlazy :::\n> :::\n> ^ Cap\n> # H",
                'below the caption of a quote' => "> | a |\n^ Cap\n# H",
                'below the caption of a quoted fence' => "> ```\n> x\n> ```\n^ Cap\n# H",
                'below a plus after a lazy line' => "> text\nlazy\n+\n# H",
            ] as $case => $source
        ) {
            yield 'heading ' . $case => [$source, 'hl-keyword"># H</span>', true];
        }

        foreach (
            [
                'comment' => "%%% c\n%%%\n^ text\n# H",
                'plain div' => "::: note\nx\n:::\n^ text\n# H",
                'table outside the quote' => "| a |\n> ^ text\n> # H",
                'ended quote and a plus' => "> x\n***\n+\n# H",
                'div in a second quote' => "> ::: figure\n> x\n\nplain :::\n\n> :::\n> ^ Cap\n> # H\n> :::",
                'div in a quote below a table' => "- > ::: figure\n  > x\nlazy\n  | a |\n  > :::\n  > ^ Cap\n  > # H\n  > :::",
                'div in the next item' => "- ::: figure\n  x\nlazy\n- y\n  :::\n  ^ Cap\n  # H\n  :::",
                'footnote marker in a figure' => "- ::: figure\n  x\n[^n]: # H\n  :::",
                'tab in a figure' => "  - ::: figure\n    x\n\t2. # H\n    :::",
                'div in the next quote' => "> ::: figure\n> x\n\n> :::\n> ^ Cap\n> # H\n> :::",
                'div in an item of a figure' => "::: figure\n- > ::: note\n  > x\n\n  :::\n  ^ Cap\n  # H\n  :::\n:::",
                'second plus' => "- a\n+\n+\n# H",
            ] as $case => $source
        ) {
            yield 'no heading below a ' . $case => [$source, 'hl-keyword"', false];
        }

        yield 'heading goes on behind a [>] box' => ["- [>] # Head\n       more\n", 'hl-keyword">more</span>', true];
        yield 'U-050 false comment closer' => ["%%%\nhidden\n%%% visible?\nafter\n", 'hl-comment">after', true];
        yield 'U-055 GFM separator removed' => ["| a | b |\n|---|--:|\n", 'hl-property">|---', false];
        yield 'U-056 glued alignment removed' => ["|=< a |=> b |=~ c |\n", 'hl-property">|=&lt;', false];
        yield 'U-063 detached caption' => ["| a | b |\n\n^ Caption\n", 'hl-property">^', false];
        yield 'U-065 bare underline removed' => ["an _underlined_ word\n", 'hl-generic', false];
        yield 'U-066 bare strike removed' => ["a ~struck~ word\n", 'hl-generic', false];
        yield 'U-067 bare mark removed' => ["a =marked= word\n", 'hl-generic', false];
        yield 'U-068 old combined order removed' => ["/*bold italic*/\n", 'hl-generic">/*bold italic*/', false];
        yield 'U-069 substitution removed' => ["{~old~>new~}\n", 'hl-property', false];
        yield 'U-101 equals heading' => ["= Heading\n", 'hl-keyword', true];
        yield 'U-103 letter marker one space' => ["a. one\n", 'hl-property">a.', true];
        yield 'U-104 quoted colon title' => ["::: > \"T\"\nquoted\n:::\n", 'hl-comment', true];
        yield 'U-105 quoted fence title' => ["```=html \"T\"\n<b>x</b>\n```\n", 'hl-comment', true];
        yield 'U-106 definition term continuation' => [":: term\nmore term text\n: first description\n", 'hl-property', true];
        yield 'U-107 caption continuation' => ["| a | b |\n^ first\n^ second\n", 'hl-property">^', true];
        yield 'U-289 include shift' => ["{{ a.crv @shift:1 }}\n", 'hl-', true];
        yield 'CC-112 region marker' => ["a\n%% #region x\nb", 'hl-comment', true];
        yield 'CC-893 glued header alignment removed' => ["|=< a |\n", 'hl-property">|=&lt;', false];
        yield 'CC-894 braced header alignment' => ["|={<} a |\n", 'hl-property">|={&lt;}', true];
        yield 'C2-B-238 leaf extension line' => ["::youtube[dQw4w9WgXcQ]{title=\"T\"}\n", 'hl-keyword">::youtube[</span>', true];
        yield 'C2-B-238 leaf form below text is text' => ["text\n::a[x] y\n", 'hl-keyword">::a[', false];
        yield 'C2-B-236 snippet definition' => ['{$ver}: 0.2.0' . "\n", 'hl-type">{$ver}:</span>', true];
        yield 'U-446 extension name ending in a hyphen' => [":a-[x]\n", 'hl-keyword', false];
        yield 'C2-B-238 consecutive leaf lines' => ["::a[x]\n::b[y]\n", 'hl-keyword">::b[</span>', true];
        yield 'C2-B-236 consecutive snippet definitions' => ['{$a}: x' . "\n" . '{$b}: y' . "\n", 'hl-type">{$b}:</span>', true];
        yield 'C2-B-119 glued div name' => [":::note\nbody\n:::\n", 'hl-comment">:::note', true];
        yield 'C2-B-119 glued label is text' => [":::[x]\n", 'hl-comment', false];
        yield 'task state is a value, not a heading keyword' => ["- [x] done\n", '<span class="hl-value">[x]</span>', true];
        yield 'csv fence with a space before the language' => ['``` csv' . "\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv fence with an attribute block' => ['```csv {.x}' . "\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv fence with a title' => ['```csv "a.csv"' . "\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv fence with a label' => ['```csv [A]' . "\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv fence with a glued attribute block' => ['```csv{.x}' . "\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv field over several rows in a titled fence' => ['```csv "a.csv"' . "\n\"x\ny\",z\n```\n", "<span class=\"hl-value\">&quot;x\ny&quot;</span>", true];
        yield 'csv example in a comment' => ["%%%\n``` csv\n%%%\n\n# real\n", '<span class="hl-keyword"># real</span>', true];
        yield 'csv example in a longer fence' => ["````\n``` csv\nx,y\n```\n````\n", 'hl-property', false];
        yield 'csv fence ends with its item' => ["- a\n\n  ``` csv\n  x,y\n- b, c\n", '<span class="hl-property">-</span> b, c', true];
        yield 'csv fence with an indented closer' => ["```csv\nx,y\n  ```\n\n# real\n", '<span class="hl-keyword"># real</span>', true];
        yield 'indented csv fence with a dedented row' => ["  ```csv\nx,y\n  ```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'csv then tsv fence in an item' => ["- a\n\n  ```csv\n  q,r\n  ```\n\n  ```tsv\n  x\ty\n  ```\n", "x</span><span class=\"hl-property\">\t</span>", true];
        yield 'csv fence after a fence with an indented closer' => ["```php\necho 1;\n  ```\n\n```csv\nx,y\n```\n", '<span class="hl-variable">x</span><span class="hl-property">,</span>', true];
        yield 'fence language that starts with csv' => ["```csvx\nx,y\n```\n", 'hl-property', false];
        yield 'frontmatter closer' => ["---\ntitle: x\n---\n\nText\n", "title: x</span>\n<span class=\"hl-comment\">---</span>", true];
        yield 'front matter payload' => ["---\ntitle: *A*\n---\n\nx", '<span class="hl-comment">title: *A*</span>', true];
        yield 'typed metadata closer' => ["Text\n\n---toml\na = 1\n---\n", "a = 1</span>\n<span class=\"hl-comment\">---</span>", true];
        yield 'C2-B-232 typed metadata after line 1' => ["Text\n\n---toml\na = 1\n---\n", 'hl-comment">---toml', true];
        yield 'C2-B-232 typed opener below paragraph text' => ["Text\n---toml\n", 'hl-comment', false];
        yield 'C2-N-002 include in a sentence is text' => ["See {{ a.crv }} here.\n", 'hl-type', false];
        yield 'U-068 nested emphasis' => ["/a /b/ c/\n", 'hl-generic">/a /b/ c/</span>', true];
        yield 'U-068 nested strong' => ["*a *b* c*\n", 'hl-generic">*a *b* c*</span>', true];
        yield 'C2-B-234 heading label continuation' => ["# A long\n  heading\n", 'hl-keyword">heading</span>', true];
        yield 'C2-B-234 quoted heading continuation' => ["> # A\n>  b\n", 'hl-keyword">b</span>', true];
        yield 'C2-B-234 column-0 line ends the label' => ["# A\nb\n", 'hl-keyword">b', false];
        yield 'C2-B-234 fence line ends the label' => ["# A\n  ```\n", 'hl-keyword">```', false];
        yield 'C2-N-002 include line' => ["{{ a.crv }}\n", 'hl-type">{{ a.crv }}', true];
        yield 'C2-B-204 heading below a quoted include path' => ["{{ \"a}}b.crv\" }}\n# After\n", '<span class="hl-keyword"># After</span>', true];
        yield 'C2-B-201 tab-padded braces open a paragraph' => ["{{\ta.crv }}\n# After\n", 'hl-keyword', false];
        yield 'C2-B-254 code opener attributes' => ["```php {.x}\ncode\n```\n", 'hl-comment">```php</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-254 empty code opener attributes' => ["```{.x}\ncode\n```\n", 'hl-comment">```</span><span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-254 titled code opener attributes' => ["```php \"T\" {#a}\ncode\n```\n", 'hl-comment">```php &quot;T&quot;</span> <span class="hl-attribute">{', true];
        yield 'C2-B-254 glued attribute run' => ["```php {.x}{.y}\ncode\n```\n", 'hl-attribute">{.x}{.y}</span>', true];
        yield 'C2-B-254 div opener attributes' => ["::: note {.x}\nbody\n:::\n", 'hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-254 nameless div attributes' => ["::: {.warning}\nbody\n:::\n", 'hl-comment">:::</span> <span class="hl-attribute">{.warning}</span>', true];
        yield 'C2-B-254 figure group id' => ["::: figure {#f}\nbody\n:::\n", 'hl-attribute">{', true];
        yield 'C2-B-254 raw fence takes no attributes' => ["```=html {.x}\n<b>\n```\n", 'hl-comment">```=html {.x}</span>', true];
        yield 'C2-B-254 sigil div takes no attributes' => ["::: > {.x}\nq\n:::\n", 'hl-comment">::: &gt; {.x}</span>', true];
        yield 'C2-B-254 attributes before a title are words' => ["::: note {.x} \"T\"\nb\n:::\n", 'hl-attribute', false];
        yield 'C2-B-254 two spaces after an empty code opener' => ["```  {.x}\ncode\n```\n", 'hl-attribute', false];
        yield 'C2-B-025 quoted div opener' => ["> ::: note {.x}\n> b\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-025 fence opener in an item' => ["- ```php {.x}\n  b\n  ```\n", '-</span> <span class="hl-comment">```php</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-025 auto-numbered item fence body' => [". ```php\n  ::: note {.x}\n  ```\n", 'carve-code">  ::: note {.x}</span>', true];
        yield 'C2-B-024 quote marker below text is lazy' => ["text\n> ::: note {.x}\n", 'hl-comment', false];
        yield 'C2-B-024 list marker below text is lazy' => ["text\n- ```php {.x}\n", 'hl-comment">```php', false];
        yield 'C2-B-232 metadata after an item fence' => ["- ```php\n  body\n  ```\n\n---yaml\na: 1\n---\n", 'hl-comment">---yaml', true];
        yield 'C2-B-196 opener shape in a line block is text' => ["::: |\n::: note {table}\n:::\n", 'hl-attribute', false];
        yield 'C2-B-196 div opener line in a line block is plain text' => ["::: |\n::: note\n:::\n", "\n::: note\n", true];
        yield 'C2-B-196 div opener line in a quoted line block is plain text' => ["> ::: |\n> ::: note\n> :::\n", '&gt;</span> ::: note', true];
        yield 'C2-B-196 attributed opener line in a quoted line block is plain text' => ["> ::: |\n> ::: note {.x}\n> :::\n", 'hl-comment">::: note', false];
        yield 'C2-B-196 code opener line in a quoted line block is plain text' => ["> ::: |\n> ```php\n> :::\n", '&gt;</span> ```php', true];
        yield 'C2-B-196 quoted line block closer stays a delimiter' => ["> ::: |\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">:::</span>', true];
        yield 'C2-B-196 attributed code opener line in a line block is no fence' => ["::: |\n```php {.x}{.y}\n:::\n", 'hl-comment">```php', false];
        yield 'C2-B-196 span attributes in a line block keep their color' => ["::: |\n[a]{.x}\n:::\n", 'hl-attribute', true];
        yield 'C2-B-196 colon run behind an item marker in a line block is text' => ["::: |\n- :::\n::: note\n:::\n", "\n- :::\n::: note\n", true];
        yield 'C2-B-196 line block in a quote in an item closes' => ["- > ::: |\n  > ::: note\n  > :::\n", '&gt;</span> <span class="hl-comment">:::</span>', true];
        yield 'C2-B-196 colon run behind a quote mark in a quoted line block is text' => ["> ::: |\n> > :::\n> :::\n", "&gt;</span> &gt; :::\n<span", true];
        yield 'C2-B-196 a dedented sibling item ends an item line block' => ["- ::: |\n  a\n- ::: note\n  :::\n", '-</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a dedented quote ends a line block in a quoted item' => ["- > ::: |\n  > a\n  >\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a footnote label with a quote mark holds a line block' => ["[^a>b]: ::: |\n        x\n        ```php\n        y\n        :::\n", 'carve-code', false];
        yield 'C2-B-196 a dedented quote ends an item line block' => ["- ::: |\n  a\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a marker right of the item marker is line-block text' => ["- ::: |\n  a\n - ```php\n   body\n   ```\n  :::\n", 'carve-code', false];
        yield 'C2-B-196 a quote opened on an item continuation line ends at a dedented quote' => ["- first\n\n  > ::: |\n  > x\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a task item holds its quoted line block' => ["- [ ] > ::: |\n  > ```php\n  > x\n  > ```\n  > :::\n", 'carve-code', false];
        yield 'C2-B-196 a glued quote mark is lazy line-block text' => ["- ::: |\n  a\n>abc\n  ```php\n  body\n  ```\n  :::\n", 'carve-code', false];
        yield 'C2-B-196 a lazy line in a quoted item line block' => ["- > ::: |\n  > a\n  plain\n  > :::\n  > ::: note\n  > b\n  > :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a sibling of the outer item ends a line block after a nested list' => ["- outer\n  - inner\n\n  ::: |\n  a\n- ::: note\n  body\n  :::\n", '-</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a thematic break ends the item before a line block' => ["- a\n\n***\n\n  ::: |\n  a\n- ```php\n  body\n  ```\n  :::\n", 'carve-code', false];
        yield 'C2-B-196 a sibling item ends line-block text before its continuation' => ["- ::: |\n  a\n- second\n\n  ::: note\n  b\n  :::\n", '<span class="hl-comment">  ::: note</span>', true];
        yield 'C2-B-196 a line-block example in an indented code fence starts no text' => ["  ```carve\n::: |\n  ```\n::: note\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 an opener shape below text after a closer is a lazy line' => ["- > ::: |\n  > :::\n  > text\n  > - ::: |\n  >   ::: note\n  >   :::\n", 'hl-comment">::: note', true];
        yield 'C2-B-196 a tab before the item marker keeps the opener color' => ["\t- ::: |\n   ::: note\n   :::\n", 'hl-comment">   ::: note', true];
        yield 'C2-B-196 an example after dedented code in an indented fence starts no text' => ["  ```carve\nhello\n::: |\n  ```\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a line-block example in a quoted comment starts no text' => ["> %%%\n> ::: |\n> %%%\n> ::: note\n> x\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-043 auto-number markers in a row start no line-block text' => [". . ::: |\n    ::: note\n    x\n    :::\n", 'hl-comment">    ::: note', true];
        yield 'C2-B-046 a loose task box starts no line-block text' => ["-  [x] ::: |\n       ::: note\n       :::\n", 'hl-comment">       ::: note', true];
        yield 'C2-B-108 a line-block example in a quoted comment with text starts no text' => ["> %%% hidden\n> ::: |\n> %%%\n> ::: note\n> x\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a shorter backtick run keeps a released fence unsure' => ["  ````carve\nhello\n```php\n```\n::: |\n  ````\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-081 a footnote label in a quote starts no line-block text' => ["> [^n]: ::: |\n>       ::: note\n>       x\n>       :::\n", '&gt;</span>       <span class="hl-comment">::: note', true];
        yield 'C2-B-235 a lazy item opener in a div starts no line-block text' => ["- ::: outer\n  text\n  - ::: |\n    ::: note\n    x\n    :::\n  :::\n", 'hl-comment">    ::: note', true];
        yield 'C2-B-024 an opener shape below line-block text is a lazy line' => ["> ::: |\n> - ::: note\n> - - item\n1. ::: |\n    ::: note {.x}\n", 'hl-comment">    ::: note', true];
        yield 'C2-B-108 a comment behind a list and quote marker starts no text' => ["- > %%%\n  > ::: |\n  > %%%\n  > ::: note\n  > x\n  > :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-108 a nested quoted percent run does not close the comment' => ["> %%%\n> > %%%\n> ::: |\n> %%%\n> ::: note\n> x\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-108 an unquoted comment with text starts no text' => ["%%% hidden\n::: |\n::: note\n%%%\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a quoted backtick run does not settle a released fence' => ["  ```carve\n> ```txt\n> ```\n::: |\n  ```\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a shorter release keeps a longer released fence unsure' => ["  ````carve\n ```txt\n```txt\n```\n::: |\n  ````\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-108 a percent run in quoted code leaves the comment state alone' => ["> ```txt\n> %%%\n> ```\n> %%%\n> ::: |\n> %%%\n> ::: note\n> x\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-123 a comment in a line block keeps its color' => ["> ::: |\n> %%%\n> ::: note\n> %%%\n> :::\n", '&gt;</span> ::: note', false];
        yield 'C2-B-109 an indented comment closer closes' => ["> %%%\n>   %%%\n> %%%\n> ::: |\n> %%%\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 released fences at two quote depths stay unsure' => ["> ```php\n\n  ```carve\n> ```txt\n> ```\n::: |\n  ```\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-040 an uppercase Roman marker with one space starts no text' => ["II. ::: |\n    ::: note\n    x\n    :::\n", 'hl-comment">    ::: note', true];
        yield 'C2-B-109 a comment in a sibling item ends the line-block text' => ["> - ::: |\n>   a\n> - %%%\n>   %%%\n>   ::: note\n>   :::\n", '&gt;</span>   <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-109 a percent run behind a list marker closes no comment' => ["> ::: |\n> %%%\n> - %%%\n> ::: note\n> %%%\n> :::\n", '&gt;</span> ::: note', false];
        yield 'C2-B-036 a Roman marker over nine letters starts no text' => ["mmmdccclxx. ::: |\n            ::: note\n            :::\n", 'hl-comment">            ::: note', true];
        yield 'C2-B-046 a marker after a task box keeps its column' => ["- [x] - ::: |\n        a\n      - ::: note\n        b\n        :::\n", '-</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-024 a lazy quoted percent run opens no comment' => ["text\n> %%%\n\n> %%%\n> ::: |\n> ::: note\n> %%%\n", '&gt;</span> ::: note', false];
        yield 'C2-B-081 definition-shaped text in a quote starts no line-block text' => ["> [ref]: /url\n> - ::: |\n>   ::: note\n>   b\n>   :::\n", '&gt;</span>   <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-109 a comment in a sibling item hides its example' => ["- first\n- %%%\n  ::: |\n  ::: note\n  %%%\n", '<span class="hl-comment">  ::: note</span>', true];
        yield 'C2-B-109 a comment closer opens no second comment' => ["%%% hidden\nabc\n%%%\n\n%%%\n::: |\n::: note\n%%%\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a quoted percent run in a line block leaves code detection alone' => ["::: |\n> %%%\n:::\n\n%%%\n```php\n%%%\n# heading\n", 'carve-code', false];
        yield 'C2-B-108 a percent run in released code leaves code detection alone' => ["  ```carve\n%%% hidden\n  ```\n\n%%%\n```php\n%%%\n\n# heading\n", 'hl-keyword"># heading</span>', true];
        yield 'C2-B-081 definition-shaped text in a div starts no line-block text' => ["::: outer\n[ref]: /url\n- ::: |\n  ::: note\n  b\n  :::\n:::\n", '<span class="hl-comment">  ::: note</span>', true];
        yield 'C2-B-196 a fence that ends with its quote leaves no unsure state' => ["> ```php\n> abc\n\n::: |\n::: note\n:::\n", "\n::: note\n", true];
        yield 'C2-B-196 a line block of four colons has text lines' => [":::: |\n::: note\n::::\n", "\n::: note\n", true];
        yield 'C2-B-196 a quoted percent run in a line block opens no comment' => ["::: |\n> %%%\n:::\n\n> %%%\n> ::: |\n> ::: note\n> %%%\n", '&gt;</span> ::: note', false];
        yield 'C2-B-081 snippet-shaped text in a quote starts no line-block text' => ["> {\$v}: text\n> - ::: |\n>   ::: note\n>   b\n>   :::\n", '&gt;</span>   <span class="hl-comment">::: note', true];
        yield 'C2-B-109 a comment in a sibling item after a line block hides its example' => ["- ::: |\n  a\n\n- %%%\n  ::: |\n  ::: note\n  %%%\n", '<span class="hl-comment">  ::: note</span>', true];
        yield 'C2-B-081 footnote-shaped text in a quote starts no line-block text' => ["> [^n]: # heading\n> - ::: |\n>   ::: note\n>   b\n>   :::\n", '&gt;</span>   <span class="hl-comment">::: note', true];
        yield 'C2-B-081 indented definition-shaped text starts no line-block text' => [" [ref]: /url\n- ::: |\n  ::: note\n  x\n  :::\n", '<span class="hl-comment">  ::: note</span>', true];
        yield 'C2-B-024 a lazy item below definition-shaped text opens no comment' => ["> [ref]: /url\n> - %%%\n> %%%\n> ::: |\n> ::: note\n> %%%\n", '&gt;</span> ::: note', false];
        yield 'C2-B-084 an abbreviation continuation starts no line-block text' => ["*[A]: test\n  - ::: |\n    ::: note\n    x\n    :::\n", '<span class="hl-comment">    ::: note</span>', true];
        yield 'C2-B-196 a dedented fence closer leaves later code to the 0.2.2 scan' => ["  ```php\n```\n\n```\n\n::: |\n```\n\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-109 an item-held comment in a quote stops line-block text' => ["> - %%%\n>   %%%\n> %%%\n>\n> ::: |\n> ::: note\n> %%%\n", '&gt;</span> ::: note', false];
        yield 'C2-B-109 a code fence inside a quoted comment stops line-block text' => ["> %%%\n> ```php\n> %%%\n> ```\n> %%%\n>\n> ::: |\n> ```\n> ::: note\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a line that leaves a quoted line block can open a new one' => ["> ::: |\n> plain\n>\n::: |\n::: note\n:::\n", "\n::: note\n", true];
        yield 'C2-B-109 an over-indented fence closer leaves later code to the 0.2.2 scan' => ["```\n  ```\n\n```\n\n::: |\n```\n\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a fence behind a BOM leaves later code to the 0.2.2 scan' => ["\u{FEFF}```carve\n\n::: |\n```\n\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-123 a comment inside a line block keeps the lines after it text' => ["::: |\n::: note\n%%%\nhidden\n%%%\n::: note\n:::\n", '<span class="hl-comment">::: note</span>', false];
        yield 'C2-B-109 an injected fence with an indented closer leaves later code to the 0.2.2 scan' => ["```csv\nx,y\n  ```\n\n```\n\n::: |\n```\n\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-040 a fence behind a doubtful item marker leaves later code to the 0.2.2 scan' => ["II. ```php\n    ```\n\n::: |\n```\n::: note\nx\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-123 a line-block closer inside an open comment leaves the rest to the 0.2.2 scan' => ["::: |\n%%%\n:::\n%%% hi\n%%%\n::: note\nhello\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-232 a metadata line the scan missed leaves the rest to the 0.2.2 scan' => ["> ::: note\n\n---text\n\n::: |\n---\n::: note\nhello\n:::\n", "\n<span class=\"hl-comment\">::: note</span>", true];
        yield 'C2-B-123 an indented closer inside an open comment leaves the rest to the 0.2.2 scan' => ["::: |\n%%%\n  :::\n%%% hi\n%%%\n::: note\nhello\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a fence line in a line block the scan cannot place leaves the rest to the 0.2.2 scan' => ["- first\n\n  > ::: |\n> ```carve\n> :::\n>\n> ::: |\n> ```\n> ::: note\n> hello\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a long colon run in a line block with a comment does not warn' => [str_repeat(':', 70000) . " |\n%%%\nx\n%%%\n", 'hl-comment', true];
        yield 'C2-B-196 a shorter run in an unlisted line block leaves the rest to the 0.2.2 scan' => ["# H\n:::: |\n:::\n```foo\n::::\n```\n\n::: |\n```\n::: note\nhello\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-123 a percent run inside inline code keeps line-block text' => ["Use `%%%` to hide text.\n\n> ::: |\n> ::: note\n> :::\n", '&gt;</span> ::: note', true];
        yield 'C2-B-196 a line block with a bare dash line keeps the next line literal' => ["::: |\n---\n::: note\n:::\n", "\n::: note\n", true];
        yield 'C2-B-196 a comment in an unlisted line block keeps a later code closer' => ["# H\n:::: |\n%%%\nx\n%%%\n:::\n```foo\n::::\n```\n\n::: |\n```\n::: note\nhello\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a shorter run behind a shifted quote mark keeps a later code closer' => ["> :::: |\n > :::\n> ```foo\n> ::::\n> ```\n>\n> ::: |\n> ```\n> ::: note\n> hello\n> :::\n", '&gt;</span> <span class="hl-comment">::: note</span>', true];
        yield 'C2-B-232 metadata the scan wrongly opens keeps a later code closer' => [":::\n\n---yaml\n```carve\n---\n\n::: |\n```\n::: note\nhello\n:::\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 a line block with a backtick line keeps the next line literal' => ["::: |\n```\n::: note\n:::\n", "\n::: note\n", true];
        yield 'C2-B-196 a comment in an unlisted line block keeps the shorter-run guard' => [" :::: |\n%%%\n%%%\n:::\n```\n::::\n\n---yaml\n```\n\n::: |\n---\n::: note\nhello\n:::\n", "\n<span class=\"hl-comment\">::: note</span>", true];
        yield 'C2-B-072 a comment on a description marker leaves the rest to the 0.2.2 scan' => [":: t\n: %%%\n%%%\n\n---yaml\n%%%\n\n::: |\n---\n::: note\nhello\n:::\n", "\n<span class=\"hl-comment\">::: note</span>", true];
        yield 'C2-B-161 a four-dash line keeps later line-block text' => ["Text\n\n----\n\n> ::: |\n> ::: note\n> :::\n", '&gt;</span> ::: note', true];
        yield 'C2-B-196 an attributed div opener line in a quoted line block has no attribute token' => ["> ::: |\n> ::: note {.x}\n> :::\n", 'hl-attribute', false];
        yield 'C2-B-196 a span attribute in line-block text keeps its token' => ["::: |\n[x]{.y}\n:::\n", 'hl-attribute', true];
        yield 'C2-B-123 a comment behind a task marker leaves the rest to the 0.2.2 scan' => ["- [x] %%%\n%%%\n%%%\n\n::: |\n::: note\n:::\n%%%\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-232 a percent run in a payload the scan took for metadata leaves the rest to the 0.2.2 scan' => [":::\n\n---yaml\n%%% hidden\n---\n\n::: |\n::: note\n:::\n%%%\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-162 a four-dash line in a line block keeps it listed' => ["::: |\n::: note\n----\n:::\n", "\n::: note\n", true];
        yield 'C2-B-196 an inline span after a colon run in line-block text keeps its attribute' => ["::: |\n:::[x]{.y}\n:::\n", 'hl-attribute', true];
        yield 'C2-B-196 attributes after a line-block text opener line keep their tokens' => ["::: |\n::: note {.x}\n:::\n\n[a]{.b}\n", '<span class="hl-attribute">{.b}</span>', true];
        yield 'C2-B-232 a code opener in a payload the scan took for metadata leaves the rest to the 0.2.2 scan' => [":::\n\n---yaml\n```carve\n---\n```\n%%% hidden\n```\n\n::: |\n::: note\n:::\n%%%\n:::\n", '<span class="hl-comment">::: note</span>', true];
        yield 'C2-B-196 line block closer stays a delimiter' => ["::: |\na\n:::\n", "\n<span class=\"hl-comment\">:::</span>", true];
        yield 'C2-B-196 lazy line in an item line block' => ["- first\n\n  ::: |\n  a\nb\n  :::\n\n::: note {.x}\n", 'hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-196 backtick run in a line block opens no fence' => ["::: |\n```php\nx\n:::\n", 'carve-code', false];
        yield 'C2-B-196 quoted line block ends with its quote' => ["> ::: |\n> a\n\n::: note {.x}\nb\n:::\n", 'hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-196 item line block ends with its item' => ["- first\n\n  ::: |\n  a\n\n::: note {.x}\nb\n:::\n", 'hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-196 tab before the sigil opens no line block' => [":::\t|\n::: note {.x}\n:::\n:::\n", 'hl-comment">::: note</span> <span class="hl-attribute">{.x}</span>', true];
        yield 'C2-B-025 glued quote mark opens no div' => [">::: note {table}\n", 'hl-comment', false];
        yield 'C2-B-025 mixed-case roman marker is text' => ["iV. ```php\n    x\n", 'carve-code', false];
        yield 'C2-B-238 leaf line after an auto-numbered item fence' => [". ```php\n  body\n  ```\n::a[x]\n", 'hl-keyword">::a[</span>', true];
        yield 'C2-B-232 metadata after an unclosed item fence' => ["- ```php\n  body\n\n---yaml\na: 1\n---\n", 'hl-comment">---yaml', true];
        yield 'C2-B-118 inline code in an item paragraph' => [". ```foo``` bar\n::a[x]\n", 'hl-keyword">::a[', false];
        yield 'C2-B-238 leaf line after a quoted item fence' => [">   - ```php\n>     b\n>     ```\n> ::a[x]\n", 'hl-keyword">::a[</span>', true];
        yield 'C2-B-196 a dedented fence ends an item line block' => ["- first\n\n  ::: |\n  >>\n```php\nx\n  :::\n", 'carve-code">x</span>', true];
        yield 'C2-B-196 a dedented colon run opens a div' => ["- first\n\n  ::: |\n  a\n::: note {.x}\n", 'hl-attribute">{.x}</span>', true];
        yield 'C2-B-036 a word with a dot is no roman marker' => [">   civil. # title\n> ::a[x]\n", 'hl-keyword">::a[', false];
        yield 'C2-B-036 sibling opener after an overlong number' => ["- first\n  1234567890. another\n- ::: note {.x}\n", 'hl-attribute">{.x}</span>', true];
        yield 'C2-B-118 inline code line is no fence' => ["```foo``` bar\n\n::: note {.x}\n", 'hl-comment">```foo', false];
        yield 'C2-B-254 opener shape inside a code body' => ["````\n```php {.x}\n````\n", 'hl-attribute', false];
    }

    public function testManyLeafLinesAreAllHighlighted(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        $html = $highlighter->parse(str_repeat("::a[x]\n", 20000), 'carve');

        self::assertSame(20000, substr_count($html, 'hl-keyword">::a[</span>'));
    }

    public function testManySnippetUsesTakeLinearTime(): void
    {
        $pattern = new CarveIncludePattern();
        $times = [];
        foreach ([4000, 16000] as $count) {
            $source = str_repeat("See {{ \$x }}\n", $count);
            $times[$count] = PHP_INT_MAX;
            for ($run = 0; $run < 3; $run++) {
                $start = hrtime(true);
                self::assertCount($count, $pattern->match($source)['match']);
                $times[$count] = min($times[$count], hrtime(true) - $start);
            }
        }

        self::assertLessThan(10 * $times[4000], $times[16000]);
    }

    public function testLongOpenerValuesKeepTheirAttributes(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        $html = $highlighter->parse('::: note "' . str_repeat('a', 10000) . '" {title="' . str_repeat('b', 10000) . '"}', 'carve');

        self::assertStringContainsString('<span class="hl-attribute">{title=', $html);
    }

    public function testLongContainerPrefixKeepsLaterOpeners(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        $html = $highlighter->parse(str_repeat('> ', 40) . "text\n\n::: note {table}\n", 'carve');

        self::assertStringContainsString('<span class="hl-attribute">{table}</span>', $html);
    }

    public function testPublicRegistration(): void
    {
        $language = new CarveLanguage();
        self::assertSame('carve', $language->getName());
        self::assertContains('crv', $language->getAliases());
    }

    public function testInlineDirectivesAndFenceBodies(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        foreach (['wiki', 'term', 'cite', 'index', 'color', 'spoiler'] as $name) {
            self::assertStringContainsString('hl-keyword">:' . $name . '[</span>', $highlighter->parse(':' . $name . '[value]', 'carve'));
        }
        self::assertStringNotContainsString('hl-keyword">:wiki[</span>', $highlighter->parse("```\n:wiki[body]\n```", 'carve'));
        self::assertStringNotContainsString('hl-keyword">:wiki[</span>', $highlighter->parse(':wiki[unfinished and [other]', 'carve'));
        self::assertStringContainsString('hl-keyword">:wiki[</span>', $highlighter->parse(':wiki[' . str_repeat('[x]', 3000) . ']', 'carve'));
        self::assertStringContainsString('hl-keyword">:wiki[</span>', $highlighter->parse(':wiki[`[`]', 'carve'));
    }

    public function testRetainedInlineAndFenceShapes(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        foreach (['{^sup^}', '{,sub,}', '{_under_}', '{~strike~}', '{=mark=}', '*/both/*'] as $source) {
            self::assertStringContainsString('hl-generic', $highlighter->parse($source, 'carve'));
        }
        self::assertStringNotContainsString('hl-comment', $highlighter->parse("~~~\ntext\n~~~", 'carve'));
    }

    public function testReviewCasesFollowTheModel(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        self::assertStringContainsString('hl-keyword', $highlighter->parse("text\n\n# Heading\n", 'carve'));
        self::assertSame(2, substr_count($highlighter->parse("# One\n# Two\n", 'carve'), 'hl-keyword'));
        self::assertStringContainsString('hl-keyword', $highlighter->parse("```\ncode\n```\n# After\n", 'carve'));
        $strike = $highlighter->parse('{~old~>new~}', 'carve');
        self::assertStringContainsString('hl-generic', $strike);
        self::assertStringNotContainsString('hl-attribute', $strike);
        self::assertStringContainsString('hl-property', $highlighter->parse("a.  one\n", 'carve'));
        $code = $highlighter->parse("```\n%%%\n```\n# Heading\nplain\n", 'carve');
        self::assertStringContainsString('hl-keyword', $code);
        self::assertStringNotContainsString('hl-comment">plain', $code);
    }
}
