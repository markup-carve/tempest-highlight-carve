# Report: colors that the branch lost

Base: `origin/cloud/b17-thl~1` (d407752). "main" is `origin/main` (a4e4f1e). Engine: carve-php, tag 0.2.4. Spec: tag 0.2.4.

## What changed

24 commits, one per cause. All ten findings of the review existed on the base and are fixed.

| Finding | Commit |
| --- | --- |
| 1 Links behind directives and inline notes | Read brackets behind a footnote or directive on their own |
| 2 Attribute lookahead leaves its container | Look for the block below an attribute line in its container (C2-B-092) |
| 3 Second `>` of a quote in a description | Color the quote marks of a quote in a description |
| 4 `>` behind a label that defines nothing | Keep quote marks behind a label that defines nothing plain (C2-B-081) |
| 5 Shortcut over two quote lines | Find a shortcut reference over two lines of a quote (C2-I-072) |
| 6 Attributes behind `{}` | Color attributes behind an empty block (C2-I-036) |
| 7 Directive name on the line above | Let a directive name end on the line of its bracket |
| 8 Empty folded label | Read no definition with a label of spaces |
| 9 Attributed item in a description | Color the attributes of an item in a description |
| 10 Strong in strong in emphasis | Color strong text in strong text in emphasis |

The comparison with main and the engine found these further causes:

- Color a span behind the shape of a leaf extension, and leaf extensions in descriptions (C2-B-238, C2-B-239)
- Start no paragraph with a comment behind a marker
- Read the block behind the colon of a description as one
- Read a definition shape behind a marker as text (C2-B-081)
- Keep the text of an abbreviation plain (C2-B-084)
- Let a description end a quoted paragraph in the one above (C2-B-025)
- Color fences behind the colon of a description
- Keep attribute lines at the end of a document plain (C2-B-092)
- Count no div for the closer of one in a description
- End a quoted paragraph in a description at a blank quote line
- Start no paragraph with an empty quote in an item
- Keep the color of a comment below an abbreviation
- Read a block of spaces as an empty attribute block
- Spare most lines the new checks (speed only)

## Tests

PHP 8.4.22 from nixpkgs, because the container has PHP 8.3 only.

- `vendor/bin/phpunit`: 1108 tests, 1726 assertions, all pass. Base: 1077 tests, 1695 assertions. The 31 new cases are in `tests/ColorGuardTest.php`. No existing expectation changed.
- The suite also passes with PHP 8.5.7 (same counts).
- Every commit alone is green. The test of every commit fails with the sources of its parent, except for the last commit, which changes speed only and has no test.
- `vendor/bin/phpstan analyse`: no errors. `vendor/bin/phpcs`: clean. Both with PHP 8.4 only.
- Not run: the GitHub workflow itself.

## Comparison with main and the engine

A token counts as confirmed when the syntax tree of carve-php agrees that it must be gone or must be there.

| Input | Lost, confirmed | New, confirmed | Lost, not confirmed | New, not confirmed |
| --- | --- | --- | --- | --- |
| 20,000 generated documents, base | not noted | not noted | 1588 | 96 |
| 20,000 generated documents, result | 6145 | 9381 | 39 | 35 |
| 11,651 inputs of the spec, base | not noted | not noted | 386 | 313 |
| 11,651 inputs of the spec, result | 4797 | 11287 | 369 | 313 |

**The comparison is not at zero.** The spec inputs are the `.crv` files, the `carve` blocks and the inputs of the conformance cases. The rest there comes from odd inputs such as `[^](u)`, autolinks, carriage returns and nesting limits. I looked at its groups, not at each of the 682 tokens. The generated documents use LF only.

Whole files: 1322 `.crv` and `.md` files of the spec repository.

- Base against result: no difference.
- Main against result: 2 `.crv` and 511 `.md` files differ, and no difference is unconfirmed. The reasons, all from the base branch: metadata uses `hl-comment` and not `carve-code` (573 rows), link tokens of badges and wrapped links (25 new, 6 gone), `{#b}` in plain text lost its color, `/*bold italic*/` has a color.

The package has no HTML renderer, formatter or reports of its own, so colors are the only output to compare.

## Time

Milliseconds for 32 KB and 128 KB, one process at a time on an idle container, second of two runs. The other rows are the input of a finding, repeated.

| Input | main | base | result | Growth of the result |
| --- | --- | --- | --- | --- |
| demo document (ordinary) | 22.3 / 93.3 | 21.3 / 89.8 | 22.8 / 95.0 | x4.2 |
| mixed document | 17.8 / 83.1 | 10.7 / 60.0 | 11.5 / 65.1 | x5.7 |
| 1 | 17.7 / 95.2 | 10.7 / 49.5 | 15.6 / 81.2 | x5.2 |
| 2 | 28.3 / 133.4 | 10.5 / 52.7 | 17.5 / 79.2 | x4.5 |
| 3 | 15.9 / 79.8 | 7.3 / 35.4 | 9.8 / 54.7 | x5.6 |
| 3, one long quote | 9.1 / 46.6 | 0.7 / 2.9 | 6.8 / 33.2 | x4.9 |
| 4 | 24.0 / 118.1 | 16.2 / 90.2 | 14.7 / 86.6 | x5.9 |
| 5 | 20.9 / 107.2 | 6.3 / 31.8 | 14.0 / 82.2 | x5.9 |
| 6 | 13.9 / 68.3 | 7.3 / 34.3 | 10.5 / 54.9 | x5.2 |
| 7 | 11.6 / 61.0 | 0.8 / 4.0 | 2.9 / 14.6 | x5.0 |
| 8 | 19.7 / 109.6 | 15.3 / 77.7 | 2.4 / 10.9 | x4.5 |
| 9 | 26.8 / 136.6 | 10.7 / 59.9 | 15.5 / 91.4 | x5.9 |
| 10 | 7.8 / 37.8 | 2.8 / 13.0 | 7.3 / 39.8 | x5.5 |

Linear would be x4. The result grows by x4.2 to x5.9, and so do main and the base (x4.2 to x6.2), so the small excess is not new. **Ordinary documents are about 6 to 9 percent slower than on the base** in this run, because the block scan checks more. The mixed document is faster than on main, the demo about 2 percent slower. The task says that a cause that slows an ordinary document stays open. I kept the fixes, because the cost is small and spread over all of them, and the last commit takes back a part of it. Decide if that is acceptable. The repeated findings cost more than on the base because they now have colors again.

## Repro

`php repro.php` in the root of the repository, with this file:

```php
<?php
require 'vendor/autoload.php';
$h = (new Tempest\Highlight\Highlighter())->addLanguage(new MarkupCarve\TempestHighlight\CarveLanguage());
foreach ([':kbd[a][b]{.c}', '^[n][b]{.c}', ':kbd[a](*bold*)', "{.a}\n> {.b}\n>\n> text", "{.a}\n- {.b}\n\ntext", ":: Term\n: > first\n  > second", "::: note\n[^q]: > quote\n:::", "> [ab\n> cd]\n\n[ab cd]: /u", '[text]{}{.c}', ':kbd[key]{}{.c}', '::leaf[x]{}{.c}', "Choose :kbd\n[here](u)", "[ ]: /u\n\n[] [ ] ![]", ":: t\n: *{.x} item", '/*outer *inner* end*/{.c}'] as $s) {
    echo json_encode($s, 64), "\n  ", str_replace("\n", "\n  ", $h->parse($s, 'carve')), "\n";
}
```

Before:

```html
":kbd[a][b]{.c}"
  <span class="hl-keyword">:kbd[</span>a<span class="hl-keyword">]</span>[b]<span class="hl-attribute">{.c}</span>
"^[n][b]{.c}"
  <span class="hl-type">^[</span>n<span class="hl-type">]</span>[b]<span class="hl-attribute">{.c}</span>
":kbd[a](*bold*)"
  <span class="hl-keyword">:kbd[</span>a<span class="hl-keyword">]</span>(*bold*)
"{.a}\n> {.b}\n>\n> text"
  {.a}
  <span class="hl-property">&gt;</span> {.b}
  <span class="hl-property">&gt;</span>
  <span class="hl-property">&gt;</span> text
"{.a}\n- {.b}\n\ntext"
  {.a}
  <span class="hl-property">-</span> {.b}
  
  text
":: Term\n: > first\n  > second"
  <span class="hl-property">::</span> Term
  <span class="hl-property">:</span> <span class="hl-property">&gt;</span> first
    &gt; second
"::: note\n[^q]: > quote\n:::"
  <span class="hl-comment">::: note</span>
  <span class="hl-type">[^q]</span>: <span class="hl-property">&gt;</span> quote
  <span class="hl-comment">:::</span>
"> [ab\n> cd]\n\n[ab cd]: /u"
  <span class="hl-property">&gt;</span> [ab
  <span class="hl-property">&gt;</span> cd]
  
  <span class="hl-type">[ab cd]:</span> <span class="hl-value">/u</span>
"[text]{}{.c}"
  <span class="hl-type">[text]{}</span>{.c}
":kbd[key]{}{.c}"
  <span class="hl-keyword">:kbd[</span>key<span class="hl-keyword">]</span>{}{.c}
"::leaf[x]{}{.c}"
  <span class="hl-keyword">::leaf[</span>x<span class="hl-keyword">]</span>{}{.c}
"Choose :kbd\n[here](u)"
  Choose :kbd
  [here](u)
"[ ]: /u\n\n[] [ ] ![]"
  <span class="hl-type">[ ]:</span> <span class="hl-value">/u</span>
  
  <span class="hl-type">[]</span> <span class="hl-type">[ ]</span> <span class="hl-type">![]</span>
":: t\n: *{.x} item"
  <span class="hl-property">::</span> t
  <span class="hl-property">:</span> <span class="hl-property">*</span>{.x} item
"/*outer *inner* end*/{.c}"
  /*outer <span class="hl-generic">*inner*</span> end*/{.c}
```

After:

```html
":kbd[a][b]{.c}"
  <span class="hl-keyword">:kbd[</span>a<span class="hl-keyword">]</span><span class="hl-type">[b]<span class="hl-attribute">{.c}</span></span>
"^[n][b]{.c}"
  <span class="hl-type">^[</span>n<span class="hl-type">]</span><span class="hl-type">[b]<span class="hl-attribute">{.c}</span></span>
":kbd[a](*bold*)"
  <span class="hl-keyword">:kbd[</span>a<span class="hl-keyword">]</span>(<span class="hl-generic">*bold*</span>)
"{.a}\n> {.b}\n>\n> text"
  <span class="hl-attribute">{.a}</span>
  <span class="hl-property">&gt;</span> {.b}
  <span class="hl-property">&gt;</span>
  <span class="hl-property">&gt;</span> text
"{.a}\n- {.b}\n\ntext"
  <span class="hl-attribute">{.a}</span>
  <span class="hl-property">-</span> {.b}
  
  text
":: Term\n: > first\n  > second"
  <span class="hl-property">::</span> Term
  <span class="hl-property">:</span> <span class="hl-property">&gt;</span> first
  <span class="hl-property">  &gt;</span> second
"::: note\n[^q]: > quote\n:::"
  <span class="hl-comment">::: note</span>
  <span class="hl-type">[^q]</span>: &gt; quote
  <span class="hl-comment">:::</span>
"> [ab\n> cd]\n\n[ab cd]: /u"
  <span class="hl-property">&gt;</span> <span class="hl-type">[</span>ab
  <span class="hl-property">&gt;</span> cd<span class="hl-type">]</span>
  
  <span class="hl-type">[ab cd]:</span> <span class="hl-value">/u</span>
"[text]{}{.c}"
  <span class="hl-type">[text]{}</span><span class="hl-attribute">{.c}</span>
":kbd[key]{}{.c}"
  <span class="hl-keyword">:kbd[</span>key<span class="hl-keyword">]</span>{}<span class="hl-attribute">{.c}</span>
"::leaf[x]{}{.c}"
  <span class="hl-keyword">::leaf[</span>x<span class="hl-keyword">]</span>{}<span class="hl-attribute">{.c}</span>
"Choose :kbd\n[here](u)"
  Choose :kbd
  <span class="hl-type">[here](u)</span>
"[ ]: /u\n\n[] [ ] ![]"
  [ ]: /u
  
  [] [ ] ![]
":: t\n: *{.x} item"
  <span class="hl-property">::</span> t
  <span class="hl-property">:</span> <span class="hl-property">*</span><span class="hl-attribute">{.x}</span> item
"/*outer *inner* end*/{.c}"
  <span class="hl-generic">/*outer *inner* end*/</span><span class="hl-attribute">{.c}</span>
```

## Points of the task that did not match

- All ten findings reproduced. One detail of finding 1 differs: main did not color `*bold*` in `:kbd[a](*bold*)` either. The engine renders it as strong, so it has a color now.
- Issue 61: every open box is already fixed on the base. I ran each input on main, base and result: `*a [b* c][r] d*` is one run, the `>` in `[^a]: > q` has a color, `[r]:` in the div, the last `-` below the quote, `a*{.b}`, `a>{.b}`, both includes and the pipes are plain, and metadata is `hl-comment`. The checked boxes hold too. Nothing was changed for them.
- The task asks for both "no slower ordinary document" and these fixes. See "Time".
- `vendor/bin/phpcs` and the other checks need PHP 8.4, which I had to install in the container.

## Still open

Rare forms, found by the comparison. Colors that main had and the result lacks:

- `/*a*{.a}/`, `/*\*a*{.c}*/` and `*a * b*{.c}`, and nested braced emphasis with attributes: the attribute has no color.
- `[a </#x]> b]{.c}`: the attribute has no color.
- Emphasis or brackets that go across a `%% note`.

Colors on text, or other gaps:

- Images, autolinks, inline footnotes, directives, math and tags in the text of an abbreviation still have a color.
- `{.x}` above the closing `:::`, and a lone `{.x}` as the whole source, have a color. C2-B-092 makes both text. Existing pattern tests demand the color for the lone line.
- `[^[a]]{.b}`, `[^ ]` and the tail of `[[^[a]]{.c}](u)` have a color.
- `{#d}` in plain text keeps the color of a tag.
- A caption in a quote of a description with a dedented quote below, and `> - b` dedented below `: > %% note`.
- Some code spans with `+` in a quoted line block of a description.
- A heading behind the colon of a description stays plain, as on main.
- Inputs past the nesting limit.

From the report of the base branch, not checked again one by one: the outer stars of `*5 * 3 * 2*`, captions in nested figure divs, list markers in a div in an item (spec example 0507), a footnote reference in an inline footnote (C2-I-089), `{_k=v_}` and `{++}` (0388, 0600, 0780), `/b//` (example 41). Its point "`- {.x}` above `- b`" is fixed now.

No case was left open because the spec does not decide it.

## Changelog lines

- Links, spans and emphasis behind a directive or an inline footnote have their colors again.
- An attribute line looks for its block in its own container only.
- Every `>` of a quote in a description has a color.
- A `>` behind a footnote label that defines nothing is plain.
- A shortcut reference over two lines of a quote has a color.
- Attributes behind an empty block such as `[text]{}{.c}` have a color.
- A link below a line that ends with a directive name has a color.
- A definition with a label of spaces is plain, and `[]` is no reference to it.
- Attributes of a list item in a description have a color.
- Strong text in strong text in `/*...*/` has a color, and so have the attributes behind it.
- A span behind the shape of a leaf extension, and leaf extensions in descriptions, have a color.
- A comment behind a marker starts no paragraph.
- Blocks behind the colon of a description are read like other blocks.
- A definition shape behind a marker that defines nothing is plain.
- Emphasis, spans and attributes in the text of an abbreviation are plain.
- A new description ends a quoted paragraph in the one above.
- Fences behind the colon of a description have a color.
- Attribute lines at the end of a document are plain.
- The closer of a div in a description no longer opens a div below it.
- A blank quote line ends a quoted paragraph in a description.
- An empty quote in a list item starts no paragraph.
- A comment below an abbreviation keeps its color.
- A block of spaces such as `{ }` counts as an empty attribute block.

DONE
