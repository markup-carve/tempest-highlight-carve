# Report: rare shapes with other colors than Carve reads

Base: `main` at 53a373b. Engine for the expected reading: carve-php 0.2.4. Spec: carve `main` at 1699cd06e.

## What changed

All seven shapes reproduced on the base, and all seven are fixed.

| # | Shape | Cause | Fix |
|---|---|---|---|
| 1 | `%%` in alt text | `%%` always started a comment | `InlineText::alternatives()` pairs the brackets with each `%%` read as text; inside an image that forms, `%%` is no comment (C2-I-074) |
| 2 | Attributes behind emphasis over two lines | Hosts came from one-line matches only | The same emphasis patterns also run with the joined lines of a paragraph as one line, and only where a block has no host yet |
| 3 | Text below a comment below an abbreviation | The comment did not end the definition | It does now, whatever its indent (C2-B-084, C2-B-137) |
| 4 | Fence of a description in a list item | The colon was looked for without the indentation before it | The indentation is allowed |
| 5 | Quote mark in a wrapped label | The link was one token over both lines | The token is split at the quote marks |
| 6 | `![^label](image){.style}` | The caret was read as a footnote before the image tail | The tail of an image is read first |
| 7 | Footnote with a fence below a byte order mark | The label had to follow a line break or the start of the file | It may follow the byte order mark too |

Four small commits follow the seven. Three correct side effects that the comparison found: `{*{.c}` is no closing mark with attributes, a `%%` in a failed label stays a comment, and `1. {.b}` in a footnote below a byte order mark stays text. The fourth skips work in documents without quotes.

The fix of shape 1 is the largest, about 45 net lines in `src`. That is slightly over the limit of about 40 in the task. It was kept because this shape is a regression.

Nothing in an existing test, fixture or gate was changed.

## Tests

- PHPUnit, PHP 8.4.29 and 8.5: 1122 tests, 1743 assertions, all green. The base has 1108 tests.
- PHPStan level 9: no errors. phpcs: no findings. Both on PHP 8.4, as in CI.
- The new tests against the source of the base: 8 tests fail, at least one for each of the seven shapes. The tests of the three follow-up fixes do not fail on the base. They failed on this branch before those fixes.

PHP 8.4 and 8.5 came from nix, because the container has PHP 8.3 only. The packages were installed on PHP 8.3 with `--ignore-platform-req=php`.

## Repro

Save as `repro.php` and run `php repro.php .` in a checkout with installed packages:

```php
<?php
require $argv[1] . '/vendor/autoload.php';
$h = (new Tempest\Highlight\Highlighter())->addLanguage(new MarkupCarve\TempestHighlight\CarveLanguage());
foreach (["![a %% b](img.png) then [site](home)", "*strong\ncontinued*{.hot}", "*[HT]: a\n%% n\n  more *text*", "- :: t\n  : ```php\n    a\n    ```", "> [foo][r\n> s]\n\n[r s]: /u", '![^label](image){.style}', "\u{FEFF}[^a]: ```php\n  a\n  ```"] as $i => $s) {
    echo $i + 1, ': ', str_replace("\n", '\n', $h->parse($s, 'carve')), "\n";
}
```

Base:

```
1: <span class="hl-type">![a %% b](img.png)</span> then [site](home)
2: *strong\ncontinued*{.hot}
3: <span class="hl-type">*[HT]:</span> a\n<span class="hl-comment">%% n</span>\n  more *text*
4: <span class="hl-property">-</span> <span class="hl-property">::</span> t\n  <span class="hl-property">:</span> ```php\n<span class="carve-code">    a</span>\n<span class="hl-comment">    ```</span>
5: <span class="hl-property">&gt;</span> <span class="hl-type">[foo][r\n&gt; s]</span>\n\n<span class="hl-type">[r s]:</span> <span class="hl-value">/u</span>
6: <span class="hl-type">![^label](image)</span>{.style}
7: <BOM><span class="hl-type">[^a]</span>: ```php\n<span class="carve-code">  a</span>\n<span class="hl-comment">  ```</span>
```

This branch:

```
1: <span class="hl-type">![a %% b](img.png)</span> then <span class="hl-type">[site](home)</span>
2: *strong\ncontinued*<span class="hl-attribute">{.hot}</span>
3: <span class="hl-type">*[HT]:</span> a\n<span class="hl-comment">%% n</span>\n  more <span class="hl-generic">*text*</span>
4: <span class="hl-property">-</span> <span class="hl-property">::</span> t\n  <span class="hl-property">:</span> <span class="hl-comment">```php</span>\n<span class="carve-code">    a</span>\n<span class="hl-comment">    ```</span>
5: <span class="hl-property">&gt;</span> <span class="hl-type">[foo][r</span>\n<span class="hl-property">&gt;</span> <span class="hl-type">s]</span>\n\n<span class="hl-type">[r s]:</span> <span class="hl-value">/u</span>
6: <span class="hl-type">![^label](image)</span><span class="hl-attribute">{.style}</span>
7: <BOM><span class="hl-type">[^a]</span>: <span class="hl-comment">```php</span>\n<span class="carve-code">  a</span>\n<span class="hl-comment">  ```</span>
```

## Comparison with the base

Every changed `%%` and every changed `{` was checked by script against the syntax tree of carve-php 0.2.4.

| Input | Documents | Changed | Comment and attribute changes that fit the tree | That do not |
|---|---|---|---|---|
| Generated ordinary documents | 20,000 | 6,181 | 7,139 | 5 |
| Random mixes of marks | 30,000 | 100 | 86 | 4 |
| Spec repository: `.crv` and `.md` files and the sources in the conformance JSON | 17,749 | 45 | 21 | 2 |

The generator writes the seven shapes often on purpose, so many of its documents change. The other changed colors (links, emphasis, markers) were only read in samples.

The changes that do not fit the tree:

- Ordinary, four of five: `{.c}` behind a footnote label below a byte order mark, with a paragraph under it. The tree has the attributes on the paragraph, which the script does not look at. The color is right.
- Ordinary, the fifth: two-line emphasis with attributes in a line block, in a description list that starts behind the colon of another description. Emphasis in verse does not go over two lines, but this package does not see that text as verse, on the base either. The attribute block now has a color and should have none. **This is worse than on the base.**
- Random, three: a lone attribute line in such a footnote at the end of the file. It has the color that it also has without the byte order mark.
- Random, the fourth: `{.c}` behind `[^a]` in the alt text of an image, which was comment color before. Alt text has always had such inner colors.
- Spec, two cases of C2-I-074: see "Still open". **These two are worse than on the base.**

So the rule "no line worse than on main" is not fully met: three known cases are.

The spec repository, every difference:

- The 1,322 `.crv` and `.md` files: none.
- 30 conformance sources with `%%` in alt text (C2-I-074, and captions below such an image): the image is colored and its `%%` is no comment.
- 11 sources with a fence or div behind the colon of a description in an item: the opening line is colored.
- 4 sources with a label wrapped in a quote: the second quote mark has its own color.

This package has colored HTML as its only output, so there was no formatted source and no report to compare.

## Time

128 KB, best of 20 to 30 runs, base and branch in turns. The machine is noisy, by about 10 %.
Time grew linearly from 64 KB to 128 KB for all shapes except 7, which was measured at 128 KB only.

| Input repeated to 128 KB | Base | Branch | |
|---|---|---|---|
| Ordinary document | 125 ms | 124 ms | -2 % |
| `![a %% b](img.png)`, one per paragraph | 108 ms | 114 ms | +5 % |
| `![a](b.png) %% note` | 126 ms | 135 ms | +7 % |
| `*strong*{.hot}` | 140 ms | 138 ms | -2 % |
| Abbreviation, comment, plain text | 185 ms | 195 ms | +5 % |
| `[foo][r]`, in one line | 47 ms | 52 ms | +8 % |
| Shape 7 without the byte order mark | 343 ms | 362 ms | +5 % |
| Shape 1, one per paragraph | 51 ms | 82 ms | +59 % |
| `![a %% b](img.png)`, in one line | 14 ms | 42 ms | +202 % |
| Shape 2 | 84 ms | 103 ms | +22 % |
| Shape 3 | 171 ms | 231 ms | +35 % |
| Shape 4 | 248 ms | 312 ms | +25 % |
| Shape 5 | 257 ms | 305 ms | +18 % |
| Shape 6 | 91 ms | 109 ms | +19 % |

**The limit of 10 % is met where the colors stay the same, and not met for shapes 1 to 6 themselves.** The main reason is that these inputs now have more colored parts. In the 14 ms case the base took the whole rest of the line as one comment. The same inputs without the shape (`![a   b](img.png) then [site](home)`, `*strong continued*{.hot}`) take 77 ms and 78 ms on this branch, so a smaller part is real extra work: a second bracket pass for shape 1 and a second emphasis pass for shape 2.

## Points of the task that did not match

- "Shape 2 has no color": only the attribute block was fixed. The two-line emphasis itself has no color, on the base as in 0.2.4, and the issue asks only for the block.
- The limits on time and on spec examples: see above.
- Skipped as told: codex review, release PR, CI result, corrections through the API.

## Still open

- `x^[[![^[[^][^] %%]` / `![[^] %%](u)`: the second `%%` is a comment in the engine and alt text here. The base had it right. The cause in the engine was not found.
- A spec case that repeats `![^[ %% ]` / `![[^x][[ %% ]](u)]*x` very often: the engine has a comment near the end, probably from its limit on repeated reads. This package has no such limit.
- An alt text with a line that starts with `%%` (`![a` / `%% b](u)`): the engine forms an image, this package shows a comment line. Same on the base.
- An image with a one-line alt text and a wrapped label (`![foo][r` / `s]`) has no color. Same on the base.
- Below a byte order mark, list markers and link definitions on the first line, and the colon of a footnote label, have no color. Same on the base.
- Attributes behind two-line `{^a` / `b^}` and `{,a` / `b,}` have no color; the engine applies them. The other emphasis forms are covered.
- A description list behind the colon of a description (`: :: b`) is not read, so a line block in it is not seen as verse. Same on the base.

## Changelog lines

- Color links behind an image with `%%` in its alternative text.
- Color attributes behind emphasis that goes over more than one line.
- Color the indented text below a comment that ends an abbreviation definition.
- Color the opening line of a fence or div behind the colon of a description in a list item.
- Keep the color of the quote mark where a link label goes over two lines of a quote.
- Color attributes behind an image whose alternative text starts with a caret.
- Color the opening line of a fence or div in a footnote on the first line of a file with a byte order mark.

DONE
