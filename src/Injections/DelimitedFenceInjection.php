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
    public function __construct(private string $language)
    {
    }

    public function getPattern(): string
    {
        return '/^[ \t]*((`)\2{2,})' . $this->language . '[ \t]*\n(?<match>.*?)(?=\n?^[ \t]*\1\2*[ \t]*$|\z)/ms';
    }

    /**
     * Search the same block view as the fence patterns. Only replace matched payloads in the
     * original source, so a literal CSV or TSV example cannot consume the next real fence.
     */
    public function parse(string $content, Highlighter $highlighter): ParsedInjection
    {
        if (!str_contains($content, '```' . $this->language)) {
            return new ParsedInjection($content);
        }
        $view = LineShape::text($content)->view(false);
        preg_match_all($this->getPattern(), $view, $matches, PREG_OFFSET_CAPTURE);
        $replacements = [];
        $out = '';
        $from = 0;
        foreach ($matches['match'] ?? [] as [$body, $offset]) {
            if ($body === '') {
                continue;
            }
            $parsed = $this->parseContent(substr($content, $offset, strlen($body)), $highlighter);
            $out .= substr($content, $from, $offset - $from) . $parsed;
            $replacements[] = [$offset, strlen($body), strlen($parsed)];
            $from = $offset + strlen($body);
        }

        $out .= substr($content, $from);

        // Tempest 2.28 has no replacement map for shifting earlier injection tokens.
        return property_exists(ParsedInjection::class, 'replacements')
            ? new ParsedInjection($out, replacements: $replacements)
            : new ParsedInjection($out);
    }

    public function parseContent(string $content, Highlighter $highlighter): string
    {
        return $highlighter->parse($content, $this->language === 'csv' ? new CsvLanguage() : new TsvLanguage());
    }
}
