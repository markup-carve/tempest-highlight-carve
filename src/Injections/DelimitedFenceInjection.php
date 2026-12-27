<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Injections;

use MarkupCarve\TempestHighlight\CsvLanguage;
use MarkupCarve\TempestHighlight\LineShape;
use MarkupCarve\TempestHighlight\TsvLanguage;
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
        foreach (LineShape::injectedBodies($content) as [$language, $offset, $length]) {
            $parsed = $highlighter->parse(substr($content, $offset, $length), $language === 'csv' ? new CsvLanguage() : new TsvLanguage());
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
}
