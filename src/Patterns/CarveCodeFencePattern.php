<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\IsPattern;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Code fence line with its info string, up to the attribute blocks that end an opener (C2-B-254).
 */
#[PatternTest(input: '```php', output: '```php')]
#[PatternTest(input: '```', output: '```')]
#[PatternTest(input: '```=html', output: '```=html')]
#[PatternTest(input: '```php {.x #id}', output: '```php')]
#[PatternTest(input: '```{.x}', output: '```')]
#[PatternTest(input: '```  {.x}', output: '```  {.x}')]
#[PatternTest(input: '```=html {.x}', output: '```=html {.x}')]
#[PatternTest(input: '```php foo {.x}', output: '```php foo {.x}')]
#[PatternTest(input: '~~~', output: null)]
#[PatternTest(input: '```foo``` bar', output: null)]
#[PatternTest(input: '> ```php', output: '```php')]
#[PatternTest(input: '- [ ] ```php {.x}', output: '```php')]
#[PatternTest(input: '+ ```php', output: null)]
final readonly class CarveCodeFencePattern implements Pattern
{
    use IsPattern;

    /**
     * A backtick in the info string makes the line text (C2-B-118).
     */
    private const string OPENER = LineShape::CODE_FENCE;

    public function getPattern(): string
    {
        return '/^' . LineShape::CONTAINER_PREFIX . '[ \\t]*' . self::OPENER . '[^\\n]*$/m';
    }

    /**
     * @return array{match: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_column(LineShape::openers($content, self::OPENER), 'head')];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
