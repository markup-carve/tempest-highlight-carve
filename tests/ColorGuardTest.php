<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempest\Highlight\Highlighter;

/**
 * Every mark of a construct gets a class, and the bundled themes color that class.
 */
final class ColorGuardTest extends TestCase
{
    /**
     * Classes without a color of their own: code bodies, and the wrapper around the tokens of a data fence.
     */
    private const array UNSTYLED = ['carve-code', 'hl-injection'];

    /**
     * What a source keeps outside of every span, line breaks and spaces folded.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function constructs(): iterable
    {
        yield 'heading' => ['= Head', ''];
        yield 'break' => ['***', ''];
        yield 'comments' => ["%% note\n\n%%%\nx\n%%%\n\na {% b %} c", 'a c'];
        yield 'quoted items' => ["> - a\n> 1. b\n> - [x] c", 'a b c'];
        yield 'nested items' => ["- - a\n- 1. [ ] b\n- > - c", 'a b c'];
        yield 'item in a footnote' => ["x[^1]\n\n[^1]: - a", 'x a'];
        yield 'item in a description' => [":: T\n: - [x] a", 'T a'];
        yield 'descriptions in a quote and an item' => ["> :: T\n> : d\n\n- :: U\n  : e\n\n  : f", 'T d U e f'];
        yield 'description shape in the text of an item' => ["- a\n  :: T\n  : d", 'a :: T : d'];
        yield 'description below a quote in the one above' => [":: T\n: a\n\n  > q\n\n: b", 'T a q b'];
        yield 'description below a nested list' => [":: T\n: a\n\n  :: U\n  : c\n\n: b", 'T a U c b'];
        yield 'description marks before tabs' => [":: \tT\n: \tbody", 'T body'];
        yield 'comment in a term' => [":: t\n%% note\n  more\n: d", 't more d'];
        yield 'description shape below a fence that ends the text above' => [":: t\n: d\n```\nx\n```\n: e", 't d : e'];
        yield 'description shape below a row' => [":: t\n: d\n| a |\n: e", 't d a : e'];
        yield 'description shape below a break' => [":: t\n: d\n***\n: e", 't d : e'];
        yield 'description shape in a second quote' => ["> :: t\n> : d\n\n> : e", 't d : e'];
        yield 'items' => ["-{.a} a\n\n. b\n\na) c\n\nII. d", 'a b c II. d'];
        yield 'C2-B-024 item shape in a quote below an item' => ["- a\n\n> text\n- b\n\n1. c\n\n> text\nmore\n2. d", 'a text - b c text more 2. d'];
        yield 'item shapes in quotes below quoted and nested items' => ["- a\n  - b\n\n> text\n  - c\n\n> - d\n>\n> > e\n> - f", 'a b text - c d e - f'];
        yield 'item below a quote in an item' => ["- a\n\n  > text\n- b", 'a text b'];
        yield 'item in lazy text' => ["text\n- a", 'text - a'];
        yield 'item shape in verse' => ["::: |\n- - a\n:::", '- - a'];
        yield 'item shape behind a quoted footnote label' => ['> [^1]: - a', ': - a'];
        yield 'plus below an item' => ["- a\n+\nb", 'a b'];
        yield 'plus below a quote' => ["> a\n+\n%% c\nb", 'a b'];
        yield 'plus on a marker line' => ["- +\n# H", ''];
        yield 'plus on a task line' => ["- [ ] +\nb", 'b'];
        yield 'plus before a sibling' => ["- +\n- b", '+ b'];
        yield 'plus as the target of a plus' => ["- +\n+", '+'];
        yield 'plus in an attached paragraph' => ["- a\n+\n> b\n+\nc", 'a b + c'];
        yield 'plus below an attached heading' => ["- a\n+\n# H\n+\nc", 'a c'];
        yield 'plus below a second heading' => ["- a\n+\n# H\n# I\n+\nc", 'a + c'];
        yield 'plus below another list' => ["- a\n+\n# H\n* b\n+\nc", 'a b c'];
        yield 'plus in an attached paragraph below a comment' => ["- a\n+\n%% c\n> b\n+\nc", 'a b + c'];
        yield 'plus above an automatic number' => ["1. +\n. b", '+ b'];
        yield 'plus below a sibling' => ["- a\n+\n> b\n- c\n+\nd", 'a b c d'];
        yield 'plus in a div' => ["- a\n  ::: note\n  b\n+\nc\n  :::", 'a b + c'];
        yield 'plus below more of an attached quote' => ["- a\n+\n> # H\n> b\n+\nc", 'a b + c'];
        yield 'plus below more of an attached list' => ["- a\n+\n* # H\n* b\n+\nc", 'a b + c'];
        yield 'plus below an attached term' => ["- a\n+\n:: T\n+\nc", 'a T + c'];
        yield 'plus on a marker line above a break' => ["- +\n***", ''];
        yield 'plus below a div in an item' => ["- ::: note\n  - b\n  :::\n+\nc", 'b c'];
        yield 'plus below a nested item' => ["- a\n  - b\n\n  c\n+\nd", 'a b c d'];
        yield 'plus in a div on a marker line' => ["- ::: note\n  b\n+\nc\n  :::", 'b + c'];
        yield 'plus in an open quoted div' => ["> ::: note\n> b\n+\nc", 'b + c'];
        yield 'quote in a footnote' => ["[^a]: > > q\n  > > r", 'q r'];
        yield 'quote in an item of a footnote' => ['[^a]: - > q', 'q'];
        yield 'quote behind a footnote label without a footnote' => ["text\n[^a]: > q\n\n- [^b]: > r", 'text : > q : > r'];
        yield 'quote in a description' => [":: T\n: > - q\n\n> :: U\n> : > r", 'T q U r'];
        yield 'quote mark in lazy text' => ["a\n> b\n\n> c\n> > d\n\n- e\n  > f", 'a > b c > d e > f'];
        yield 'C2-B-025 quote mark left of its item' => ["[^a]: > b\n> c\n\n- > d\n  > e\n> f\n\n> - > g\n>   > h\n> > i", 'b > c d e > f g h > i'];
        yield 'quotes around a fence' => ["> > ```\n> > x\n> > > y\n> > ```", ''];
        yield 'C2-B-081 blocks behind a label in an item' => ["- [^n]: {{ a.crv }}\n- [^n]: # h\n- [^n]: | a |\n- [^n]: ```\n  x", ': {{ a.crv }} : # h : | a | : ``` x'];
        yield 'C2-B-081 blocks behind a label in a quote' => ["> [^{note}]: | a |\n\n> [^n]: {.a}", ': | a | : {.a}'];
        yield 'C2-B-081 blocks behind a label in a div' => ["::: note\n[^n]: | a |\n\n[^n]: - a\n\n[^n]: {{ a.crv }}\n:::", ': | a | : - a : {{ a.crv }}'];
        yield 'C2-B-081 blocks behind a label in an attached block' => ["- a\n+\n[^n]: | a |", 'a : | a |'];
        yield 'blocks behind a footnote label' => ["[^{n}]: | a |\n\n[^m]: {{ a.crv }}", 'a'];
        yield 'include in a description' => [":: t\n: {{ a.crv }}\n\n> :: t\n> : - {{ a.crv }}", 't t'];
        yield 'include behind a colon without a term' => [": {{ a.crv }}\n\n> : {{ a.crv }}", ': {{ a.crv }} : {{ a.crv }}'];
        yield 'plus below a term in an item' => ["- :: T\n+\nc", 'T + c'];
        yield 'plus below a comment in an item' => ["- # H\n%% note\n+\n# Next", ''];
        yield 'plus below more of a quoted footnote' => ["[^a]: > q\n\n  more\n+\n# H", 'q more + # H'];
        yield 'plus in a div of an attached list' => ["- a\n+\n* # H\n* ::: note\n+\n# h", 'a + # h'];
        yield 'plus above a region marker' => ["- a\n+\n%% #region x\nb", 'a + b'];
        yield 'plus above another number style' => ["1. +\na. b", 'b'];
        yield 'plus below text' => ["a\n+\nb", 'a + b'];
        yield 'plus above a blank line' => ["- a\n+\n\nb", 'a + b'];
        yield 'table' => ["|= A |={>}{.c} B |\n| a |{>}{.c} b |{.d} e |\n+ c | d |", 'A B a b e c d'];
        yield 'glued cell alignment' => ['|{>}a|{>^.c}b|{?v .n} c |', 'a b c'];
        yield 'column span' => ['| a | < |', 'a'];
        yield 'row span' => ["| a |\n%% c\n|^|", 'a'];
        yield 'row span in an item' => ["- | a | b |\n  | ^ | c |", 'a b c'];
        yield 'span marks that join nothing' => ["| < | ^ |\n\n| a | < |\n| ^ | b |", '< ^ a ^ b'];
        yield 'row span below the head' => ["|= a |\n| ^ |", 'a ^'];
        yield 'row span in a declared head' => ["{header-rows=2}\n|= a |\n| ^ |", 'a'];
        yield 'row span into a declared body' => ["{body-rows=\"1,1\"}\n| a |\n| ^ |", 'a ^'];
        yield 'row span below a quoted key' => ["{title=\"a header-rows=1 b\"}\n| a |\n| ^ |", 'a'];
        yield 'row span below a cell of a plus row' => ["| a |\n+ b | c |\n| ^ | ^ |", 'a b c'];
        yield 'row span in a second table' => ["{header-rows=1}\n|= a |\n{.x}\n| b |\n| ^ |", 'a b'];
        yield 'plus row with attributes' => ["| a |\n+ b |{.r}\n| ^ |", 'a + b |{.r} ^'];
        yield 'row span into a declared foot' => ["{footer-rows}\n| a |\n| ^ |", 'a ^'];
        yield 'caption' => ["![a](b)\n^ cap", 'cap'];
        yield 'caption of an image with parentheses' => ["![a](b(c).png)\n^ cap", 'cap'];
        yield 'caption shape below text' => ["![a](b c)\n^ cap\n\n![][]\n^ cap", '![a](b c) ^ cap ![][] ^ cap'];
        yield 'caption of code' => ["{{ a.php @code:php }}\n^ cap\n\n{{ a@code:php }}\n^ cap", 'cap cap'];
        yield 'caret below an include' => ["{{ \"a @code b\" }}\n^ cap", '^ cap'];
        yield 'caret below an include with a bad code option' => ["{{ f@code:bad!@code:php }}\n^ cap", '^ cap'];
        yield 'caption below an include with a bad line option' => ["{{ f @lines:x @code:php }}\n^ cap", 'cap'];
        yield 'caption of a quote in an item' => ["- > a\n  ^ cap", 'a cap'];
        yield 'captions in items' => ["- ![a](b)\n  ^ cap\n- | a |\n  ^ cap\n- ![a][r]\n  ^ cap", 'cap a cap cap'];
        yield 'caption behind a tab' => ["| a |\n^ \tcap", 'a cap'];
        yield 'caption outside the item' => ["- > a\n^ cap", 'a ^ cap'];
        yield 'caret on the first line' => ['^ cap', '^ cap'];
        yield 'caret below a region marker' => ["![a](b)\n%% #region x\n^ cap", '^ cap'];
        yield 'csv' => ["```csv\na,b\n```", ''];
        yield 'emphasis' => ['*a* /b/ */c/* {*d*} {/e/} {_f_} {~g~} {=h=} {^i^} {,j,} {+k+} {-l-} {#m#}', ''];
        yield 'escapes' => ["a\\* b\\\nc\\ d\\\\", 'a b c d'];
        yield 'code, math, raw' => ['`a` $`b` !`c` `d`{=html} \!`e`', ''];
        yield 'links' => ['[a](/u "t") [](/u) ![b](c) <https://a.b> <me@x.org>{.c} </#h>', ''];
        yield 'references' => ["[a][r] [r][] ![i][r] ![r][] [][r]\n\n[r]: /u \"T\"", ''];
        yield 'emphasis marks in a definition' => ["[r]: /u/ '*T*' {.c}", ''];
        yield 'definition over three lines' => ["[r]: /u\n  \"*T*\"\n  {.c}\n= H", ''];
        yield 'definition with its tail on one line' => ["[r]: /u\n 'T' {.c}\n- a", 'a'];
        yield 'second tail of a definition' => ["[r]: /u \"T\"\n  \"U\"", '"U"'];
        yield 'text below a definition and a comment' => ["[r]: /u\n%% c\n  \"T\"", '"T"'];
        yield 'tail shape below a definition shape in a div' => ["::: note\n[r]: /u\n  \"T\"\n:::", '[r]: /u "T"'];
        yield 'definition shape in an attached block' => ["- a\n+\n[r]: /u\n  \"T\"\n# H", 'a [r]: /u "T" # H'];
        yield 'definition with a bracket in its label' => ["[a[b]: /u\n  \"T\"\n# H", '[a[b]: /u "T" # H'];
        yield 'definition with an escaped bracket in its label' => ["[a\\]b]: /u\n  \"T\"", ''];
        yield 'link behind percent signs in alt text' => ['![a %% b](img.png)', ''];
        yield 'C2-I-074 link behind percent signs in alt text' => ["![a %% b](img.png) c [d](e)\n\n![a\nb %% c][r] d [e](f)\n\n![a [b] %% c](u){.x} d", 'c a b %% c d a [b] %% c d'];
        yield 'C2-I-024 comment behind an image opener without an image' => ["![a %% b] [c](d)\ne\n\n![a](b) %% [c](d)\n\n%% ![\na %% b](c)\n\n[a %% ]\nb](c) ![d](e)", '![a e a a b'];
        yield 'comment behind an image opener and a footnote' => ['![a [^n](b]c) %% d](e) [f](g)', ''];
        yield 'link shape over two cells' => ['| [a `]` | b](u) |', '[a b](u)'];
        yield 'backtick in a reference label' => ['[x][a`b] and `code` and [y](u)', 'and and'];
        yield 'comment in a reference label' => ["[t][`a` %% b]\n[x][][ %% ]", '[t][ ['];
        yield 'description shape in a quote below a blank one' => [":: T\n> \n: d", 'T : d'];
        yield 'link shape in a braced comment' => ['[` ] ` {% ](fake) %} end](real)', ''];
        yield 'definition below a long abbreviation' => ["*[HT]: ab\n  mm\n[r]: /u", 'ab mm'];
        yield 'item below a long abbreviation' => ["*[HT]: ab\n  mm\n- a", 'ab mm a'];
        yield 'footnote below a definition shape in a footnote' => ["[^1]: a\n[r]: <u v>\n[^2]: b", 'a [r]: <u v> b'];
        yield 'definition with an angle bracket' => ["[r]: <https://a.b/c>\n- a", 'a'];
        yield 'bare URL' => ['see https://a.b/c/ d/', 'see https://a.b/c/ d/'];
        yield 'extensions' => ["x :kbd[a [b]] y^[note :kbd[c]]\n\n::toc[a]{.c}", 'x a [b] y note c a'];
        yield 'extensions over two lines' => ["^[a\nb] :kbd[c {% ] %} d\ne]", 'a b c d e'];
        yield 'brackets behind a comment in a cell' => ['| a %% b | :kbd[c] ^[d] |', 'a c d'];
        yield 'open bracket before a comment in a cell' => ['| :kbd[a %% b | c] ^[d] |', ':kbd[a c] d'];
        yield 'brackets in a trailing comment' => ["a %% ^[b\nc ^[d] e]", 'a c d e]'];
        yield 'note shapes' => ['x \^[a] ^[b ^[c] d] ^[e', 'x [a] b ^[c] d ^[e'];
        yield 'definition shapes' => ["::: note\n[r]: /u {.c}\n:::\n\n[r]: /u  {.c}", '[r]: /u {.c} [r]: /u {.c}'];
        yield 'C2-B-081 definitions in a div' => ["::: note\n[^a]: b\n\n*[HT]: c\n:::\n\n[r]: /u", ': b *[HT]: c'];
        yield 'C2-B-083 definition shape with more text' => ['[r]: /u v', '[r]: /u v'];
        yield 'C2-I-036 attributes behind a lone mark' => ['a*{.b} a>{.b} a]{.b} a/{.b} a`{.b} a}{.b} </#a>{.b} a:b:{.b}', 'a*{.b} a>{.b} a]{.b} a/{.b} a`{.b} a}{.b} {.b} a:b:{.b}'];
        yield 'C2-I-036 attributes behind hosts' => ['*a*{.b} {=a=}{.b} {^a^}{.b} {+a+}{.b}{.c} `a`{.b} $`a`{.b} [a][r]{.b} ![a](u){.b} <a:b>{.b} [^a]{.b} ^[a]{.b} :a:{.b} :kbd[a]{.b} x', 'a :a: a x'];
        yield 'C2-I-036 attributes behind emphasis over two lines' => ["*a\nb*{.c} d\n\n> /a\n> b/{.c} {=a\n> b=}{.c} d\n\n- [*a\n  b*{.c}](u)", '*a b* d /a b/ {=a b=} d *a b*'];
        yield 'attributes behind marks in two blocks' => ["*a\n\nb*{.c}\n\n- *a\n- b*{.c}\n\n| *a |\n| b*{.c} |", '*a b*{.c} *a b*{.c} *a b*{.c}'];
        yield 'attributes behind a mark that pairs with no list marker or value' => ["*{.x} a\n  b*{.c}\n\n[a]{title=\"*b\"}\nc*{.d}", 'a b*{.c} c*{.d}'];
        yield 'attributes with marks in a run' => ["[a]{title=\"*\"}{lang=\"*\"}\nc*{.d}\n\n*{title=\"*b\"} a\n  c*{.d}", 'c*{.d} a c*{.d}'];
        yield 'attributes with a mark in a highlight' => ["[x](u){=[a]{title=\"*b\"}=}\nc*{.d}\n\n[x](u){a=[b]{title=\"*b\"}\nc*{.d}", '{= =} c*{.d} {a= c*{.d}'];
        yield 'attributes behind strong with a highlight' => ["*{=hi=} there\nworld*{.c} d", '* there world* d'];
        yield 'attributes behind hosts in verse and cells' => ["::: |\na*{.b} *a*{.c} {+a+}{.d}\n:::\n\n| a*{.b} | *a*{.b} |{.c}", 'a*{.b} a*{.b}'];
        yield 'attributes behind a number' => ['1){.a} x', 'x'];
        yield 'strong in emphasis' => ['/*a b*/, /*c /d/ e*/{.x} and x/*.js, y/*.css or /* f */', ', and x/*.js, y/*.css or /* f */'];
        yield 'links around brackets' => ["[![i](j)](k){.c} [a [b] c][r] [[a]{.x}]{.y} ![a [b]](u)\n\n> [a\n> b](c)", 'a [b] c a [b] a b'];
        yield 'C2-I-072 shortcut references' => ["[r] [s] `[r]` ![r]\n\n[r]: /u", '[s]'];
        yield 'C2-I-034 braces that are no attributes' => ['[a]{:en_US} [b]{.c', '[a]{:en_US} [b]{.c'];
        yield 'C2-B-092 attribute lines above a blank line' => ["{.a}\n{.b}\n\nx\n\n> {.c}\n>\n> y\n\n{.d}\n%% n\n\nz", '{.a} {.b} x {.c} y {.d} z'];
        yield 'attribute lines above a block' => ["{.a}\n{.b}\nx\n\n> {.c}\n> y\n\n{.d}\n%% n\nz\n\n- {.e}\n  w", 'x y z w'];
        yield 'brackets behind a directive or inline footnote' => [':kbd[a][b]{.c} ^[n][b]{.c} :kbd[a](*b*) ^[n](/b/)', 'a n a ( ) n ( )'];
        yield 'C2-B-238 link behind the shape of a leaf extension' => ['::a[x](u) b', '::a b'];
        yield 'quote marks in a quote of a description' => [":: T\n: > a\n  > b\n\n:: U\n: - > c\n    > d\n\n> :: V\n> : > e\n>   > f", 'T a b U c d V e f'];
        yield 'C2-B-025 quote mark left of its description' => [":: T\n: > a\n> b\n\n:: U\n: > c\n  >\n  > d\n  > e\n> f", 'T a > b U c d e > f'];
        yield 'C2-B-081 quotes behind a label in a div or attached block' => ["::: note\n[^q]: > a\n:::\n\n- b\n+\n[^q]: > c", ': > a b : > c'];
        yield 'C2-I-101 shortcut over two lines of a quote' => ["> [ab\n> cd]\n\n- > > [ab\n  > > cd]\n\n[ab cd]: /u", 'ab cd ab cd'];
        yield 'C2-I-036 attributes behind an empty block' => ["[a]{}{.b} [a]{.b}{}{.c} :kbd[a]{}{.b}\n\n::a[x]{}{.b}", '{} a {} x {}'];
        yield 'attributes behind an empty block of other hosts' => ['*a*{}{.b} [a](u){}{.b} ^[a]{}{.b} `a`{}{.b}', '{}{.b} {}{.b} a {}{.b} {}{.b}'];
        yield 'link below the name of a directive' => ["a :kbd\n[b](u)\n\na ^\n[b](u)", 'a :kbd a ^'];
        yield 'C2-I-079 definition shape with a label of spaces' => ["[ ]: /u\n# H\n\n[] [ ] ![]", '[ ]: /u # H [] [ ] ![]'];
        yield 'attributes of an item in a description' => [":: t\n: *{.x} a\n\n> :: t\n> : -{.x} 1){.y} a", 't a t a'];
        yield 'C2-B-092 attribute lines above a container' => ["{.a}\n> {.b}\n>\n> x\n\n{.a}\n- {.b}\n\ny\n\n{.a}\n:: t\n: {.b}\n\nz", '{.b} x {.b} y t {.b} z'];
        yield 'C2-B-092 attribute lines at the end of their container' => ["- {.a}\n- b\n\n> {.c}\nd\n\n- e\n\n  {.f}\ng\n\n:: t\n: {.h}\n: i", '{.a} b {.c} d e {.f} g t {.h} i'];
        yield 'attribute lines above a block in their container' => ["- {.a}\n  - b\n\n> {.c}\n> > d\n\n- e\n+\n{.f}\ng\n\n:: t\n: - {.h}\n    i\n: {.j}\n  k", 'b d e g t i k'];
        yield 'U-068 strong in strong in emphasis' => ['/*a *b* c*/{.d} /*a *b* /', '/*a /'];
        yield 'C2-B-239 span behind the shape of a leaf extension' => ["a\n::a[b]{.c}\n\nd ::a[e]{}{.c}\n\n: ::a[f]{.c}", 'a ::a d ::a : ::a'];
        yield 'leaf extension in a description' => [":: t\n: ::a[b]{.c}\n: - ::a[d]{.c}\n\n: > ::a[e]", 't b d e'];
        yield 'quote marks below a marker with a comment' => ["1. %% n\n> a\n> b\n\n- > %% n\n> - c", 'a b c'];
        yield 'quote marks below a block in a description' => [":: t\n: {.a}\n- > b\n\n:: t\n: {{ a.crv }}\n  > c\n  > d", 't {.a} b t c d'];
        yield 'C2-B-081 definition shape in an item' => ["1. [r]: /u\n:: t\n: > a", '[r]: /u :: t : > a'];
        yield 'C2-B-084 marks in the text of an abbreviation' => ["*[HT]: /*a*/ *b* [c](u){.d} `e`\n  *f* %% g\n\n*h*", '/*a*/ *b* [c](u){.d} `e` *f* %% g'];
        yield 'abbreviation shape in a paragraph' => ["- *a*\n*[HT]: /b/", '*[HT]:'];
        yield 'next description below a quoted paragraph' => [":: t\n: > a\n\n  > b\n: > c", 't a b c'];
        yield 'fences in a description' => [":: t\n: ```php\n  *x*\n  ```\n  a\n: > ```php {.x}\n  > *x*\n  > ```\n  > b\n: - %%%\n    x\n    %%%\n    c\n: ::: note\n  d\n  :::", 't a b c d'];
        yield 'C2-B-092 attribute lines at the end of the source' => ["a\n\n{.b}\n\n:: t\n: {.c}\n  {.d}", 'a {.b} t {.c} {.d}'];
        yield 'definitions below a div in a description' => [":: t\n: ::: note\n  a\n  :::\n\n[r]: /u\n\n:: t\n: ::: |\n  *b* %% c\n  :::\n\n[^n]: ::: note\n  d\n  :::", 't a t %% c d'];
        yield 'blank line in a quote of a description' => [":: t\n: > a\n  >\n  > > b\n  > > c\n  >\n  > - d", 't a b c d'];
        yield 'blank quote left of its description' => [":: t\n: > a\n> b\n>\n> :: c", 't a > b > > :: c'];
        yield 'quote marks below an empty quote in an item' => ["- >\n  > a\n  > b\n\n- > >\n> c", 'a b c'];
        yield 'comment below an abbreviation' => ["*[HT]: a\n%% b\nc", 'a c'];
        yield 'attributes behind a block of spaces' => ['[a]{ }{.b} [c]{  }', ''];
        yield 'C2-B-084 text below a comment below an abbreviation' => ["*[HT]: a *b*\n%% n\n  *c* `d` [e](f){.g}\n\n*[HT]: a\n  *b*\n  %% n\n  *c*\n# d\n\n*[HT]: a\n%% n\n# d\n\n*[HT]: a\n%% n\n- d", 'a *b* a *b* # d a a d'];
        yield 'fences in a description in an item' => ["- :: t\n  : ```php {.x}\n    *a*\n    ```\n\n  : - ::: note {.x}\n      b\n      :::\n\n> 1. :: t\n>    : ```\n>      *c*\n>      ```\n\nd\n  : ```", 't b t d : ```'];
        yield 'C2-I-074 attributes behind an image with a caret' => ["![^a](b){.c} ![^a][r]{.c} ![^a [b]](c){.d}\n\n[^a](b){.c} ![^a]{.c} d\n\n[r]: /u", '^a [b] (b){.c} ! d'];
        yield 'fence in a footnote below a byte order mark' => ["\xEF\xBB\xBF[^a]: ```php {.x}\n  *a*\n  ```\n\nb", "\xEF\xBB\xBF : b"];
        yield 'div in a footnote below a byte order mark' => ["\xEF\xBB\xBF[^a]: ::: note {.x}\n  b\n  :::", "\xEF\xBB\xBF : b"];
        yield 'C2-I-043 attributes behind the mark of a braced opener' => ["*a\nb{*{.c}\n\n{*a\nb*{.c}", '*a b{*{.c} {*a b*{.c}'];
        yield 'C2-B-092 attribute line of an item below a byte order mark' => ["\xEF\xBB\xBF[^a]: 1. {.b}\n     c", "\xEF\xBB\xBF : 1. {.b} c"];
        yield 'typography' => ['a -- b --- c ... d --> e <= f != g (tm) h +- i', 'a b c d e f g h i'];
    }

    public function testQuoteMarksInALinkLabelKeepTheirColor(): void
    {
        $html = $this->highlight("> [foo][r\n> s] a\n\n> > ![foo\n> > b][r\n> s\n> > t]{.x}\n\n[r s]: /u");

        self::assertStringContainsString('<span class="hl-property">&gt;</span> <span class="hl-type">s]</span> a', $html);
        self::assertStringContainsString('<span class="hl-property">&gt;</span> <span class="hl-type">t]</span><span class="hl-attribute">{.x}</span>', $html);
        self::assertSame(9, substr_count($html, '<span class="hl-property">&gt;</span>'));
    }

    #[DataProvider('constructs')]
    public function testMarksAreColoredAndTextIsNot(string $source, string $text): void
    {
        $html = $this->highlight($source);
        do {
            $html = (string)preg_replace('/<span class="[^"]*">(?:[^<]|<(?!\/?span))*<\/span>/', ' ', $html, -1, $count);
        } while ($count > 0);

        self::assertSame($text, trim((string)preg_replace('/\s+/', ' ', htmlspecialchars_decode($html, ENT_QUOTES))));
    }

    public function testBundledThemesColorEveryClass(): void
    {
        $html = '';
        foreach (self::constructs() as [$source]) {
            $html .= $this->highlight($source);
        }
        preg_match_all('/<span class="([^"]+)">/', $html, $classes);
        $classes = array_diff(array_unique($classes[1]), self::UNSTYLED);
        self::assertGreaterThan(7, count($classes));

        foreach (['light', 'dark'] as $mode) {
            $css = (string)file_get_contents(dirname(__DIR__) . "/vendor/tempest/highlight/src/Themes/Css/github-{$mode}-default.css");
            foreach ($classes as $class) {
                self::assertStringContainsString(".{$class} {", $css);
            }
        }
    }

    private function highlight(string $source): string
    {
        return (new Highlighter())->addLanguage(new CarveLanguage())->parse($source, 'carve');
    }
}
