<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * The attribute blocks that end a code fence or div opener (C2-B-254): one block or a glued run, last on the line.
 */
#[PatternTest(input: '```php {.x #id}', output: '{.x #id}')]
#[PatternTest(input: '```{.x}', output: '{.x}')]
#[PatternTest(input: '``` {.x}', output: '{.x}')]
#[PatternTest(input: '```php{.x}', output: '{.x}')]
#[PatternTest(input: '```php  {.x}  ', output: '{.x}')]
#[PatternTest(input: '```php "T" [l]{.x}', output: '{.x}')]
#[PatternTest(input: '```c++ {.x}{ .y}', output: '{.x}{ .y}')]
#[PatternTest(input: '```csv {table}', output: '{table}')]
#[PatternTest(input: '```` {#a}{#b}', output: '{#a}{#b}')]
#[PatternTest(input: '```  {.x}', output: null)]
#[PatternTest(input: '```=html {.x}', output: null)]
#[PatternTest(input: '```=html{.x}', output: null)]
#[PatternTest(input: '```php foo {.x}', output: null)]
#[PatternTest(input: '```php"T"{.x}', output: null)]
#[PatternTest(input: '```php' . "\t" . '{.x}', output: null)]
#[PatternTest(input: '```php {.x} {.y}', output: null)]
#[PatternTest(input: '```php {.x} z', output: null)]
#[PatternTest(input: '```php {.x "T"}', output: null)]
#[PatternTest(input: '```php {.x}{bad!}', output: null)]
#[PatternTest(input: '```php {}', output: null)]
#[PatternTest(input: '::: note {.x}', output: '{.x}')]
#[PatternTest(input: ':::note{.x}', output: '{.x}')]
#[PatternTest(input: '::: {.warning}', output: '{.warning}')]
#[PatternTest(input: '::: figure {#f}', output: '{#f}')]
#[PatternTest(input: '::: note "T"{.x}', output: '{.x}')]
#[PatternTest(input: '::: [l] {.x}', output: '{.x}')]
#[PatternTest(input: '   ::: note {.x}{.y}', output: '{.x}{.y}')]
#[PatternTest(input: ':::{.x}', output: null)]
#[PatternTest(input: '::: > {.x}', output: null)]
#[PatternTest(input: '::: | {.x}', output: null)]
#[PatternTest(input: '::: note {.x} "T"', output: null)]
#[PatternTest(input: '::: note foo {.x}', output: null)]
#[PatternTest(input: ':::note"T"{.x}', output: null)]
#[PatternTest(input: ':::' . "\t" . 'note' . "\t" . '{.x}', output: null)]
#[PatternTest(input: '```' . "\n" . '```php {.x}' . "\n" . '```', output: null)]
#[PatternTest(input: '```foo``` {.x}', output: null)]
#[PatternTest(input: '```js} {.x}', output: null)]
#[PatternTest(input: '```c# {.x}', output: '{.x}')]
#[PatternTest(input: '```a/b.c {.x}', output: '{.x}')]
#[PatternTest(input: '::: note {.x}{id="oops}', output: null)]
#[PatternTest(input: '::: note {.a' . "\t" . '.b}', output: null)]
#[PatternTest(input: '- ```php' . "\n" . '  body' . "\n" . '  ```' . "\n\n" . '::: note {.x}', output: '{.x}')]
#[PatternTest(input: '- ```php' . "\n" . '  body' . "\n\n" . '::: note {.x}', output: '{.x}')]
#[PatternTest(input: '```foo```' . "\n\n" . '::: note {.x}', output: '{.x}')]
#[PatternTest(input: '%%% visible' . "\n\n" . '::: note {.x}', output: '{.x}')]
#[PatternTest(input: '---yaml' . "\n" . '::: note {.x}' . "\n" . '---', output: null)]
#[PatternTest(input: '::: note "' . 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa' . '" {.x}', output: '{.x}')]
#[PatternTest(input: '%%%' . "\n" . '::: note {.x}' . "\n" . '%%%', output: null)]
final readonly class CarveOpenerAttributePattern implements Pattern
{
    use IsPattern;

    private const string OPENER = '(?:`{3,}|' . LineShape::COLON_FENCE . ')';

    public function getPattern(): string
    {
        return '/^' . LineShape::CONTAINER_PREFIX . '[ \\t]*' . self::OPENER . '[^\\n]*$/m';
    }

    /**
     * @return array{match: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_values(array_filter(array_column(LineShape::openers($content, self::OPENER), 'attributes')))];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::ATTRIBUTE;
    }
}
