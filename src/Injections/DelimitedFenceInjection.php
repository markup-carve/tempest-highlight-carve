<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Injections;

use MarkupCarve\TempestHighlight\CsvLanguage;
use MarkupCarve\TempestHighlight\LineShape;
use MarkupCarve\TempestHighlight\TsvLanguage;
use Tempest\Highlight\Escape;
use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Injection;
use Tempest\Highlight\ParsedInjection;

final readonly class DelimitedFenceInjection implements Injection
{
    /**
     * The fence scan finds the bodies, so a literal CSV or TSV example cannot consume the next real fence.
     * Both languages go in one pass, because a rendered body would change the lines the scan reads.
     */
    public function parse(string $content, Highlighter $highlighter): ParsedInjection
    {
        if (preg_match('/``` ?[ct]sv/', $content) !== 1) {
            return new ParsedInjection($content);
        }
        $replacements = [];
        $out = '';
        $from = 0;
        foreach (LineShape::injectedBodies($content) as [$language, $offset, $length, $quotes]) {
            $parsed = $this->highlight(substr($content, $offset, $length), $language, $quotes, $highlighter);
            $out .= substr($content, $from, $offset - $from) . $parsed;
            $replacements[] = [$offset, $length, strlen($parsed)];
            $from = $offset + $length;
        }

        $out .= substr($content, $from);

        // Tempest 2.28 has no replacement map for shifting earlier injection tokens.
        return property_exists(ParsedInjection::class, 'replacements')
            ? new ParsedInjection($out, replacements: $replacements)
            : new ParsedInjection($out);
    }

    /**
     * Mark the highlighted body as finished, so no Carve pattern reads it. Quote marks and indentation stay outside the
     * spans: they tell the later scan which container holds the row.
     *
     * @param string $body
     * @param string $language
     * @param list<int> $quotes
     * @param \Tempest\Highlight\Highlighter $highlighter
     */
    private function highlight(string $body, string $language, array $quotes, Highlighter $highlighter): string
    {
        $prefixes = [];
        $rows = [];
        foreach (explode("\n", $body) as $index => $row) {
            $quote = $quotes[$index] ?? 0;
            $width = $quote + strspn($row, $language === 'csv' ? " \t" : ' ', $quote);
            $prefixes[] = substr($row, 0, $width);
            $rows[] = substr($row, $width);
        }
        $split = $quotes !== [];
        $table = $language === 'csv' ? new CsvLanguage($split) : new TsvLanguage($split);
        $out = '';
        foreach (explode("\n", $highlighter->parse(implode("\n", $rows), $table)) as $index => $row) {
            $out .= ($index === 0 ? '' : "\n" . $prefixes[$index]) . ($split && $row !== '' ? Escape::injection($row) : $row);
        }

        return $prefixes[0] . ($split ? $out : Escape::injection($out));
    }
}
