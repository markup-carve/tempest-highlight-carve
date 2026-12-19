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
final readonly class CarveCodeFencePattern implements Pattern
{
    use IsPattern;

    public function getPattern(): string
    {
        return '/^[ \\t]*`{3,}[^\\n]*$/m';
    }

    /**
     * @return array{match: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        return ['match' => array_column(LineShape::openers($content, $this->getPattern()), 'head')];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
