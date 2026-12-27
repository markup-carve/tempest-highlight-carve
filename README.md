# Tempest Highlight Carve

[![CI](https://img.shields.io/github/actions/workflow/status/markup-carve/tempest-highlight-carve/ci.yml?branch=main&style=flat-square)](https://github.com/markup-carve/tempest-highlight-carve/actions)
[![Latest Stable Version](https://img.shields.io/packagist/v/markup-carve/tempest-highlight-carve?style=flat-square)](https://packagist.org/packages/markup-carve/tempest-highlight-carve)
[![Total Downloads](https://img.shields.io/packagist/dt/markup-carve/tempest-highlight-carve?style=flat-square)](https://packagist.org/packages/markup-carve/tempest-highlight-carve)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%209-brightgreen.svg?style=flat-square)](https://phpstan.org/)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.4-8892BF.svg?style=flat-square)](https://php.net)
[![Software License](https://img.shields.io/badge/license-MIT-green.svg?style=flat-square)](LICENSE)

Server-side syntax highlighting for [Carve](https://markup-carve.github.io/carve/) in [tempest/highlight](https://github.com/tempestphp/highlight). Use it to display Carve source in PHP applications.

**[View the live demo →](https://markup-carve.github.io/tempest-carve-demo/code-lines/)** The last block on the page is Carve source highlighted by this package.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/markup-carve/tempest-highlight-carve/main/docs/screenshots/carve-dark.png">
  <img src="https://raw.githubusercontent.com/markup-carve/tempest-highlight-carve/main/docs/screenshots/carve-light.png" width="800" alt="Carve source with colored headings, emphasis, links, task markers, a table and a CSV fence">
</picture>

Shown with the `github-light-default` and `github-dark-default` themes from `tempest/highlight`, plus an `.hl-operator` color.

## Install

Requires PHP 8.4 or newer and `tempest/highlight` 2.28 or newer within the 2.x series.

```bash
composer require markup-carve/tempest-highlight-carve
```

## Usage

Register `CarveLanguage` and parse with `carve` or `crv`:

```php
use MarkupCarve\TempestHighlight\CarveLanguage;
use Tempest\Highlight\Highlighter;

$html = (new Highlighter())->addLanguage(new CarveLanguage())->parse($source, 'carve');
```

An attribute block at the end of a code fence or div opener, as in ```` ```php {.x} ```` or `::: note {#tip}`, gets `hl-attribute` like an attribute line; the rest of the opener stays `hl-comment`. CSV and TSV fences highlight fields and separators. Separators use `hl-operator`, which your theme may need to style. Other code-fence bodies use the unstyled `carve-code` class. Flat patterns cannot track arbitrary container depth or parser state.

```css
.hl-operator { color: #c2410c; }
```

The supported syntax is covered by `tests/CarveLanguageTest.php` and the pattern examples in `tests/PatternAttributesTest.php`.

## Documentation

- [Carve documentation](https://markup-carve.github.io/carve/)
