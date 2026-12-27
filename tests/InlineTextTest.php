<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use MarkupCarve\TempestHighlight\CarvePattern;
use PHPUnit\Framework\TestCase;
use Tempest\Highlight\Highlighter;

final class InlineTextTest extends TestCase
{
    public function testEmphasisInTextWithoutValidUtf8(): void
    {
        $found = [];
        foreach ((new CarveLanguage())->getPatterns() as $pattern) {
            if ($pattern instanceof CarvePattern) {
                array_push($found, ...array_values($pattern->match("\xFF *a*\n")['match'] ?? []));
            }
        }
        self::assertSame([['*a*', 2]], $found);
    }

    public function testManyCodeSpansAndOpenLinksTakeLinearTime(): void
    {
        $highlighter = (new Highlighter())->addLanguage(new CarveLanguage());
        $started = hrtime(true);
        $html = $highlighter->parse(str_repeat("a `b\nc` *d* ``e\n", 5000), 'carve');

        self::assertSame(12500, substr_count($html, 'hl-value'));
        self::assertStringNotContainsString('hl-type', $highlighter->parse(str_repeat('[a](', 20000), 'carve'));
        self::assertLessThan(5, (hrtime(true) - $started) / 1e9);
    }
}
