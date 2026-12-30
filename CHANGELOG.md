# Changelog

All notable changes to this package are documented here.

## [Unreleased]

## [0.2.4] - 2026-12-30

Colors match what the Carve engine renders in many more places: nested lists and quotes, tables, links, code and CSV data.

### Fixes

- CSV and TSV fields stay literal: a URL or a mark such as `{*b*}` in a field no longer breaks the output. Fields are also colored in fences behind list, quote and footnote markers (#57).
- Code fences close at any indentation and end with the item, quote or description that holds them. Headings below terms, captions, table rows and `+` lines are colored (#57).
- List and task markers, attributes, table pipes and cell marks are colored only where Carve reads them, so `A. Smith`, verse and metadata stay plain (#58, #62).
- An include directive follows the 0.2 grammar, with quoted paths and any number of options. A tab as padding, an unknown word or an empty path makes the line plain text (#59).
- Code spans may continue on the next line, and emphasis no longer runs into code, comments, links or the next table cell (#60, #62).
- Link and image destinations may hold balanced parentheses, and a raw format may hold digits (#60).
- A bare URL stays plain, and `^` is colored as a caption mark only below a block that takes a caption (#63, #65).
- A link next to inline code that holds a bracket, as in `` `[` and [x](u) ``, is colored (#65).
- A `+` line is colored only where it attaches a block, also below a div in an item (#63, #65).
- Long lines of repeated snippet uses or `{{ @code` are highlighted in linear time (#59, #65).

### Improvements

- Marks that stayed plain get a color: a lone `+`, the `+` of a continued table row, markers behind other markers, the closing brackets of extensions and notes, email autolinks, hard breaks and row or column spans (#63).
- The target, title and attributes of a link definition are colored, also on the lines below it (#63, #65).
- Description lists in quotes and list items are colored (#65).
- Typography and CSV separators use `hl-property`, which the bundled themes color. If your stylesheet sets `.hl-operator` for this package, style `.hl-property` instead (#63).
- `composer.json` lists the `ctype` extension, which the package already used (#65).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.2.3...0.2.4

## [0.2.3] - 2026-12-27

Task boxes, front matter and CSV fences get the colors a reader expects.

### Fixes

- Task boxes such as `[x]` use `hl-value` instead of the heading color, so a theme with red headings no longer makes a finished task look like an error. `[/]` and `[!]` are colored too, and `- [x](/path)` stays a link (#55).
- The closing `---` of front matter and typed metadata blocks is colored like the opening one (#54).
- CSV and TSV fences color their fields when the opener has a space, title, label or attributes, as in ```` ```csv "a.csv" ````. CSV examples inside comments or longer fences stay uncolored, and a fence ends with its list item (#56).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.2.2...0.2.3

## [0.2.2] - 2026-12-19

Fence and div openers color the attribute block they end with (Carve 0.2.3), and container-held fences, line blocks and lazy lines follow the 0.2.3 engines.

### Fixes

- Fence and div openers behind quote and list markers are highlighted, a quote or list marker directly below paragraph text stays text, and auto-numbered, letter, roman and task items hold fences (#46).
- A line block opens behind any container and ends with it, its body opens no code fence, and a metadata block after a list-held fence is recognized again (#46).
- A line with inline code such as ```` ```foo``` bar ```` is no longer painted as a fence (#46).
- A quote or list line directly below paragraph text stays in that paragraph, so a fence opener or embed on it is no longer highlighted and the lines after it are not painted as code (#49).
- A line inside a top-level or quoted line block that looks like a fence or div opener, as in `> ::: |` followed by `> ::: note`, stays plain text again, without comment or attribute tokens; only the closing `:::` is highlighted (#50).
- Line-block text, also in list items and indented line blocks, no longer takes table, attribute, id, line-comment or fence colors that carve keeps literal (#52).

### Improvements

- The attribute block at the end of a code fence or div opener, as in ```` ```php {.x} ```` and `::: note {#tip}`, is highlighted as an attribute (#43).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.2.1...0.2.2

## [0.2.1] - 2026-12-12

### Fixes

- Highlight all twelve exact Carve 0.2.1 arrows and standalone comparison signs without coloring prefixes of longer runs (#41).

## [0.2.0] - 2026-12-04

`CarveLanguage` highlights Carve 0.2 syntax.

### Breaking

- `CarveLanguage`, registered as `carve` and `crv`, highlights Carve 0.2 instead of 0.1. The 0.1 highlighter and the interim `Carve2Language` and `crv2` names are gone (#25, #26, #27).

### Fixes

- An include is highlighted only when the directive stands alone on its line, and a glued `:::` opener only with a div name (#33).

### Improvements

- 0.2 code and CSV/TSV fences, heading and comment bodies, inline syntax and table cells are highlighted, covering the published 0.2 upgrade cases (#25).
- `=` headings and inline directive openers such as `:wiki[...]` and `:cite[...]` are highlighted (#29).
- Leaf extension lines and snippet definitions are highlighted (#31).
- Typed metadata blocks after line 1 are highlighted (#33).
- Heading continuation lines and nested emphasis of the same kind are highlighted (#36).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.1.4...0.2.0

## [0.1.4] - 2026-11-12

Highlighting follows the Carve 0.1.13 and 0.1.14 readings, and braced emphasis keeps its braces.

### Fixes

- Braced emphasis (`{* *}`, `{_ _}`) and CriticMarkup braces stay in the output instead of being read as tempest/highlight annotation markup (#22).
- `{--}` is a braced en dash, not a CriticMarkup deletion, and include options (`@rows`, `@cols`, `@lines`) are not mentions (#22).
- `->`, `<-`, `<->`, `(c)` and `(r)` are text (#23).
- A letter or roman marker with a dot needs two spaces, so `J. Smith` is paragraph text (#23).
- A mention or tag name needs an ASCII letter: `#2v` is a tag, `#123` and `@5` are text (#23).

### Improvements

- Braced cell alignment (`|={>}`, `|{>}`, `|={<^ .x}`) is scoped as the cell marker; the deprecated glued prefix still is (#23).
- Doubled arrows, comparisons, `+-` and data-cell alignment runs follow the 0.1.13 typography and table readings (#22).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.1.3...0.1.4

## [0.1.3] - 2026-10-24

List highlighting now follows Carve syntax for plus-prefixed paragraphs and Roman ordered markers.

### Fixes

- Plus-prefixed paragraph text stays unstyled when it does not open a list (#18).
- Roman ordered list markers receive ordered-list highlighting (#20).

**Full Changelog**: https://github.com/markup-carve/tempest-highlight-carve/compare/0.1.2...0.1.3

## [0.1.2] - 2026-10-23

### Added

- `csv` and `tsv` fence bodies are highlighted, with every unquoted field its
  own token and the separator colored apart from the fields. (#10, #11)

### Fixed

- A lone `+` is scoped as a continuation marker only where the engine reads
  one: at an open container's marker column with a non-list block below, or
  as the first block after an opener. (#13)
- A `+` glued to a quote prefix (`>+`, `>>+`, `>> +`) is paragraph text. (#14)
- Every quote marker in a line's leading run of openers is scoped, so the
  second `>` of `> > q` and the `>` of `- > q` are markers. `- > +` is scoped
  as a continuation marker where it takes the next block
  (markup-carve/carve#3421). (#15)
- A tab after a quote or list marker no longer opens one: `>\tq` and `-\t> q`
  are paragraph text, as in the engine. (#15)
- A code fence body is no longer highlighted as Carve: headings, emphasis,
  markers and comments inside a fence stay plain code, in a quote or list item
  too. (#16)
- A `csv` or `tsv` fence closed by a longer fence line ends there, instead of
  coloring the rest of the document as fields. (#16)

## [0.1.1] - 2026-10-08
### Fixed

- An include directive is highlighted only where carve-php expands one. The
  pattern accepted any `{{...}}` pair, so `{{child.crv}}` and
  `{{child.crv#pick}}`, which are ordinary text, read as directives, as did a
  pair holding only whitespace. Whitespace immediately inside both braces is
  now required, which is what the engine requires.
- Heading text is separated from verbatim spans and comments: a verbatim span
  closes only on its full backtick run, a comment after multiline paragraph
  code survives, and unclosed-verbatim protection is limited to headings and
  captions.

## [0.1.0] - 2026-09-30

### Added

- Initial release: a `CarveLanguage` for tempest/highlight, registered as
  `carve` with the alias `crv`, covering the Carve core syntax across 44
  patterns.

[0.1.0]: https://github.com/markup-carve/tempest-highlight-carve/releases/tag/0.1.0
