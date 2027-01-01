<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Test;

use MarkupCarve\TempestHighlight\CarveLanguage;
use MarkupCarve\TempestHighlight\CarvePattern;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function linkTexts(): iterable
    {
        yield 'opens before, closes inside' => ['*a [b* c](u)', []];
        yield 'closes behind the link' => ['*a [b* c](u) d*', ['*a [b* c](u) d*']];
        yield 'italic' => ['/a [b/ c](u) d/', ['/a [b/ c](u) d/']];
        yield 'braced' => ['{=a [b=} c](u)', []];
        yield 'image' => ['*a ![b* c](u) d*', ['*a ![b* c](u) d*']];
        yield 'text over two lines' => ["*a [b*\nc](u)", []];
        yield 'opens inside, closes behind' => ['[a *b](u) c*', []];
        yield 'inside' => ['[a *b* c](u) and [/d/](v)', ['*b*', '/d/']];
        yield 'image in a link' => ['[a *b* ![x*](u) c*](v)', ['*b*']];
        yield 'closes inside an image in a link' => ['*a [b *c ![d*](u)](v) f*', ['*a [b *c ![d*](u)](v) f*']];
        yield 'inside an image in a link' => ['[a ![/b/](u) *c*](v)', ['*c*', '/b/']];
        yield 'code in link text' => ['*a [`b*`](u) c*', ['*a [`b*`](u) c*']];
        yield 'multibyte link text' => ['*ä [ö* ü](u) é*', ['*ä [ö* ü](u) é*']];
        yield 'reference' => ["*a [b* c][r] d*\n\n[r]: /u", ['*a [b* c][r] d*']];
        yield 'C2-I-075 reference without a definition' => ['*a [b* c][r] d*', ['*a [b* c][r] d*']];
        yield 'C2-I-076 bracket and emphasis in a label' => ['*a [b* c][*x*[y] d*', ['*a [b* c][*x*[y] d*']];
        yield 'C2-I-080 wrapped label' => ["*a [b* c][r\ns] d*", ["*a [b* c][r\ns] d*"]];
        yield 'collapsed reference' => ['*a [b* c][] d*', ['*a [b* c][] d*']];
        yield 'C2-I-078 citation behind brackets' => ['*a [b* c][@x] d*', ['*a [b*']];
        yield 'C2-I-079 label of spaces' => ['*a [b* c][ ] d*', ['*a [b*']];
        yield 'image reference' => ['*a ![b* c][r] d*', ['*a ![b* c][r] d*']];
        yield 'span' => ['*a [b* c]{.x} d*', ['*a [b* c]{.x} d*']];
        yield 'braces that are no attributes' => ['*a [b* c]{.x .} d*', ['*a [b*']];
        yield 'inline footnote' => ['*a ^[b* c] d*', ['*a ^[b* c] d*']];
        yield 'escaped footnote sigil' => ['*a \\^[b* c] d*', ['*a \\^[b*']];
        yield 'directive' => ['*a :kbd[b* c] d*', ['*a :kbd[b* c] d*']];
        yield 'directive shape in a word' => ['*a x:kbd[b* c] d*', ['*a x:kbd[b*']];
        yield 'C2-I-072 shortcut reference' => ["*a [b*  c] d*\n\n[b* c]: /u", ['*a [b*  c] d*']];
        yield 'C2-I-072 label of another definition' => ["*a [b* c] d*\n\n[c]: /u", ['*a [b*']];
        yield 'no link' => ['*a [b* c]', ['*a [b*']];
    }

    /**
     * @param string $source
     * @param list<string> $expected
     */
    #[DataProvider('linkTexts')]
    public function testEmphasisStaysOnItsSideOfLinkText(string $source, array $expected): void
    {
        $found = [];
        foreach ((new CarveLanguage())->getPatterns() as $pattern) {
            if ($pattern instanceof CarvePattern) {
                array_push($found, ...array_column($pattern->match($source)['match'] ?? [], 0));
            }
        }
        self::assertSame($expected, $found);
    }

    public function testManyOpenBracePairsTakeLinearTime(): void
    {
        $started = hrtime(true);
        $html = (new Highlighter())->addLanguage(new CarveLanguage())->parse(str_repeat('{{ @code ', 40000), 'carve');

        self::assertSame(40000, substr_count($html, 'hl-variable'));
        self::assertLessThan(5, (hrtime(true) - $started) / 1e9);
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
