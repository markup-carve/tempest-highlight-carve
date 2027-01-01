# Report: small open points of the Carve colors

Base: `origin/main` (a4e4f1e). Engine: carve-php, tag 0.2.4. The repository has no lock file. The spec tag is named `0.2.4`, not `v0.2.4`.

## What changed

One commit per cause. Every open box of the issue still existed on the base and is fixed.

| Commit | Cause | Issue point |
| --- | --- | --- |
| Color metadata payloads like their delimiters | The payload used `carve-code`, which no theme colors. It now uses `hl-comment`: rouge-carve names it `Comment::Special`, and the Prism grammar of carve-grammars gives generic metadata the alias `comment`. Every bundled theme colors it. | Metadata class |
| Keep emphasis around references, spans, footnotes and directives whole | Only inline links bounded emphasis. C2-I-007 says that every bracket construct does. By C2-I-075 a full or collapsed reference forms without a definition too. | `*a [b* c][r] d*` |
| Color every quote mark, and none in lazy text | Quote marks came from a separate line expression. They now come from the block scan. | `[^a]: > q` |
| Open no block behind a footnote label that defines nothing | A label in a quote, item, div or attached block counted as a container (C2-B-081). | `- [^n]: {{ a.crv }}`, `> [^{note}]: \| a \|` |
| Color an include behind a colon only in a description | No check for the term above. | `: {{ a.crv }}` |
| Color a definition label only where a definition stands | No check for divs, attached blocks or text behind the destination (C2-B-081, C2-B-083, C2-B-089). | `[r]: /u` in a div |
| Read a list marker below a quote as text of the quote that ended the list | The scan kept the item open below the quote. | last `-` in the quote case |
| Color glued attributes only behind a formed host | The character before the braces decided. Now the formed construct does (C2-I-036). | `a*{.b}`, `a>{.b}` |
| Look for a reference label only behind brackets that have one | Time only: deep brackets looked ahead for a label. It repairs a slowdown of the second commit and has no test of its own, because a time limit was not reliable. | none |
| Color strong text in emphasis | `/*a*/` stayed plain, also in the demo document (C2-I-008, example 40 of `syntax-inline.md`). | found by the comparison |
| Color the brackets of every formed link, reference and span | Badges `[![i](j)](k)`, links over two lines and shortcut references stayed plain in part. | found by the comparison |
| Keep an attribute line above a blank line plain | C2-B-092. | found by the comparison |
| Read a quote mark left of its item as text | `[^a]: > b` and `> c` below it (C2-B-025). | found by the comparison |

`README.md` names the new class of metadata.

The checked boxes of the issue: lazy list markers, emphasis that closes in an inline link, and `(x){.b}` were right on the base. Related forms were open and are fixed above: quote marks in lazy lines, the other bracket constructs, and `a]{.b}`, ``a`{.b}``, `a/{.b}`, `a}{.b}`.

## Changed expectations of existing tests

- `metadata payload is literal below ...` (2 cases): class `carve-code` to `hl-comment`, named by the task.
- `plus below more of a quoted footnote`: the `>` behind a footnote label has a color, named by the task.
- `tail shape below a definition shape in a div`: `[r]:` is text, named by the task.
- `definition shapes`: `[r]:` is text in a div (named by the task), and two spaces before the attributes make the line text (C2-B-083).
- `definition shape in an attached block`: C2-B-081. The engine prints `[r]: /u`.
- `comment in a reference label`: `[t]` is no reference (C2-I-077).
- `U-068 old combined order removed`: it demanded that `/*bold italic*/` has no color. It is now `C2-I-008 strong in emphasis`.
- `CarveIncludePattern`, input `> : {{ a.crv }}`: no include without a term, named by the task. The same line below a term is a new case.

## Checks

PHP 8.4.22 from nixpkgs, because the container has PHP 8.3 only.

- `vendor/bin/phpunit`: 1077 tests, 1695 assertions, all pass. Base: 1029 tests, 1646 assertions.
- With the sources of the base, 42 of the final tests fail.
- `vendor/bin/phpstan analyse`: no errors. `vendor/bin/phpcs`: clean.
- Not run: the PHP 8.5 job of the CI.

## Repro

`php repro.php` in the root of the repository, with this file:

```php
<?php
require 'vendor/autoload.php';
$h = (new Tempest\Highlight\Highlighter())->addLanguage(new MarkupCarve\TempestHighlight\CarveLanguage());
foreach (["*a [b* c][r] d*\n\n[r]: /u", '[^a]: > q', "::: note\n[r]: /u\n:::", "- a\n\n> text\n- b", 'a*{.b}', 'a>{.b}', ': {{ a.crv }}', '- [^n]: {{ a.crv }}', '> [^{note}]: | a |', "---\ntitle: a\n---", '(x){.b}'] as $s) {
    echo json_encode($s, 64), "\n  ", str_replace("\n", "\n  ", $h->parse($s, 'carve')), "\n";
}
```

Before:

```html
"*a [b* c][r] d*\n\n[r]: /u"
  <span class="hl-generic">*a [b*</span> c][r] d*
  
  <span class="hl-type">[r]:</span> <span class="hl-value">/u</span>
"[^a]: > q"
  <span class="hl-type">[^a]:</span> &gt; q
"::: note\n[r]: /u\n:::"
  <span class="hl-comment">::: note</span>
  <span class="hl-type">[r]:</span> /u
  <span class="hl-comment">:::</span>
"- a\n\n> text\n- b"
  <span class="hl-property">-</span> a
  
  <span class="hl-property">&gt;</span> text
  <span class="hl-property">-</span> b
"a*{.b}"
  a*<span class="hl-attribute">{.b}</span>
"a>{.b}"
  a&gt;<span class="hl-attribute">{.b}</span>
": {{ a.crv }}"
  : <span class="hl-type">{{ a.crv }}</span>
"- [^n]: {{ a.crv }}"
  <span class="hl-property">-</span> <span class="hl-type">[^n]</span>: <span class="hl-type">{{ a.crv }}</span>
"> [^{note}]: | a |"
  <span class="hl-property">&gt;</span> <span class="hl-type">[^{note}]</span>: <span class="hl-property">|</span> a <span class="hl-property">|</span>
"---\ntitle: a\n---"
  <span class="hl-comment">---</span>
  <span class="carve-code">title: a</span>
  <span class="hl-comment">---</span>
"(x){.b}"
  (x){.b}
```

After:

```html
"*a [b* c][r] d*\n\n[r]: /u"
  <span class="hl-generic">*a [b* c][r] d*</span>
  
  <span class="hl-type">[r]:</span> <span class="hl-value">/u</span>
"[^a]: > q"
  <span class="hl-type">[^a]:</span> <span class="hl-property">&gt;</span> q
"::: note\n[r]: /u\n:::"
  <span class="hl-comment">::: note</span>
  [r]: /u
  <span class="hl-comment">:::</span>
"- a\n\n> text\n- b"
  <span class="hl-property">-</span> a
  
  <span class="hl-property">&gt;</span> text
  - b
"a*{.b}"
  a*{.b}
"a>{.b}"
  a&gt;{.b}
": {{ a.crv }}"
  : {{ a.crv }}
"- [^n]: {{ a.crv }}"
  <span class="hl-property">-</span> <span class="hl-type">[^n]</span>: {{ a.crv }}
"> [^{note}]: | a |"
  <span class="hl-property">&gt;</span> <span class="hl-type">[^{note}]</span>: | a |
"---\ntitle: a\n---"
  <span class="hl-comment">---</span>
  <span class="hl-comment">title: a</span>
  <span class="hl-comment">---</span>
"(x){.b}"
  (x){.b}
```

## Comparison with the syntax tree of the engine

A token that lies whole in a text node of the tree is a wrong color. A byte that no text, no leaf and no token covers is a mark without color.

| Documents | Wrong, before | Wrong, after | Plain marks, before | Plain marks, after |
| --- | --- | --- | --- | --- |
| 10,959 from the spec | 323 | 194 | 8413 | 1463 |
| 12,000 generated | 326 | 76 | 4584 | 47 |

The first row holds the .crv files of the spec, the `carve` blocks of its .md files and the inputs of the conformance cases. Most of these are edge cases on purpose, and nesting tests repeat one mark thousands of times. CSV rows count as plain marks there.

25 of the remaining wrong colors in the generated documents are no fault: the text behind code in a heading has the color of the heading.

### Output of all .crv and .md files of the spec, before and after

2 of 12 .crv files and 511 of 1310 .md files differ. All token changes:

- 573 metadata rows: `carve-code` to `hl-comment`.
- `demo-0.1.crv`: `/*bold italic*/` has a color.
- 22 link tokens more and 3 fewer: the brackets around badges and links with brackets in their text. 3 badge images are tokens of their own now.
- `UPGRADING.md`: 2 times `[][@a]` is no reference (C2-I-078), `{#b}` in `a*{#b}` is text (C2-I-036), and `[^]{}` is no span.

## Time

Milliseconds for 32 KB and 128 KB, best of several runs.

| Input | Before | After |
| --- | --- | --- |
| demo document of the spec, repeated | 21.9 / 91.7 | 21.0 / 87.5 |
| reference case | 39.0 / 165.9 | 40.8 / 181.7 |
| deep brackets | 2.2 / 8.5 | 3.0 / 11.9 |
| footnote quote case | 60.0 / 243.1 | 60.0 / 245.5 |
| div case | 71.7 / 298.1 | 59.8 / 254.0 |
| item below a quote case | 95.9 / 383.4 | 61.0 / 260.9 |
| plain braces case | 20.1 / 101.7 | 10.8 / 43.9 |
| include cases | 42.9 / 176.8 | 28.7 / 126.3 |
| pipes case | 52.0 / 221.8 | 22.6 / 102.0 |
| metadata | 32.9 / 158.0 | 23.5 / 114.0 |
| generated mixed document | 45.5 / 189.2 | 43.9 / 183.7 |
| only links and attributes | 16.0 / 69.2 | 17.4 / 80.2 |

Every input grows about four times from 32 KB to 128 KB. No ordinary input is slower by more than the noise of the machine. Input of only links is about 15 percent slower, because every link is now read as a construct.

## Still open

Rare forms, found by the comparison:

- An attribute line at the end of the source keeps its color, although C2-B-092 makes it text. Six existing pattern tests demand the color for a lone line, and it fits a snippet or a document that is being written.
- `- {.x}` above `- b`, and `{.x}` above the closing `:::`: the braces are text but have a color.
- `*5 * 3 * 2*`: a star between spaces ends the color search, so the outer stars stay plain.
- `[^[a]]{.b}`: the label ends at the first `]` (C2-I-087), so the braces are text but have a color.
- A caption below a figure div that stands in another figure div can have the color of a caption where it is text.
- A list marker in a div in an item that continues a paragraph can have a color (spec example 0507), and a lettered item in a quote in an item can stay plain.
- A footnote reference in an inline footnote has a color, although it is text there (C2-I-089).
- `{_k=v_}`, `{++}` and delimiters that are part of a larger character (spec examples 0388, 0600, 0780) have a color.
- Openers past the nesting limit have a color.
- `/b//` (spec example 41) has the color of emphasis on `/b/`, and some colon runs of the closer cases in C2-W-088 have a color where they are text.
- Single inputs of the nesting cases in C2-I-118 and C2-W-133 keep marks without color, because the nesting of the color search is limited.

Nothing was left open because the spec does not decide it, and no cause needed more than 150 changed lines.

## Changelog lines

- Metadata payloads use `hl-comment`, like their delimiters, so every theme colors them.
- Emphasis goes around a reference, span, inline footnote or directive as a whole.
- Every quote mark has a color, also behind a footnote label and in a description, and a `>` in lazy text has none.
- A footnote label inside a quote, item or div opens no block, so a table, heading or include behind it is plain text.
- An include behind a colon has a color only in a description.
- A definition label has a color only where it defines something, not in a div.
- A list marker below a quote that ended the list is plain text.
- Glued attributes have a color only behind a formed construct, so `a*{.b}` is plain.
- `/*text*/` has the color of emphasis.
- Links around images and brackets, links over two lines and shortcut references have a color.
- An attribute line above a blank line is plain text.
- A quote mark left of the item that holds the quote is plain text.

DONE
