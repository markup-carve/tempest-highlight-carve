<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Patterns;

use MarkupCarve\TempestHighlight\LineBlockPattern;
use MarkupCarve\TempestHighlight\LineShape;
use Tempest\Highlight\Pattern;
use Tempest\Highlight\PatternTest;
use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Mention and tag.
 *
 * The leading guard is load-bearing: a cross-reference </#id> and an include
 * {{ file.crv#id }} both carry a # that is NOT a tag, and colouring it as one
 * is the defect this construct has produced in several other Carve grammars.
 * An include's options (`@rows`, `@lines`) are not mentions either. A name
 * holds at least one ASCII letter, anywhere (carve#4809): `#v2` and `#2v` are
 * tags, `#123` and `@5` are text.
 */
#[PatternTest(input: 'hi @user', output: '@user')]
#[PatternTest(input: 'see #tag', output: '#tag')]
#[PatternTest(input: 'see #2v', output: '#2v')]
#[PatternTest(input: 'Issue #123', output: null)]
#[PatternTest(input: 'hi @5', output: null)]
#[PatternTest(input: 'x #123..a', output: null)]
#[PatternTest(input: 'x #1.a', output: '#1.a')]
#[PatternTest(input: 'ends the sentence #tag.', output: '#tag')]
#[PatternTest(input: 'a </#intro> ref', output: null)]
#[PatternTest(input: 'an {{ ch.crv#intro }} include', output: null)]
#[PatternTest(input: '{{ data.csv @rows:2-5 @cols:1 }}', output: null)]
#[PatternTest(input: '{{ a.crv @lines:1-2 }} @user', output: '@user')]
#[PatternTest(input: '{{ "a}}b.crv" @lines:1-3 }}', output: null)]
#[PatternTest(input: '- {{ a.crv @cols:"a}},b" @rows:1 }}', output: null)]
#[PatternTest(input: '{{ "oops }} @user said "hi" and {{ file.crv }}', output: '@user')]
final readonly class CarveMentionPattern implements Pattern
{
    use LineBlockPattern;

    private const bool INLINE = true;

    public function getPattern(): string
    {
        return '/^[^{@#\\n]*+' . LineShape::INCLUDE . '[ \\t]*\\r?$(*SKIP)(*F)|\\{\\{\\s[^}\\n]*\\}\\}(*SKIP)(*F)|(?<![\\w\\/:<])(?<match>[@#](?=(?:[\\w-]+\\.(?=[\\w-]))*[\\w-]*[a-zA-Z])[\\w-]+(?:\\.[\\w-]+)*)/m';
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::VARIABLE;
    }
}
