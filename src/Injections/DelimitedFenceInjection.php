<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight\Injections;

use MarkupCarve\TempestHighlight\CsvLanguage;
use MarkupCarve\TempestHighlight\LineShape;
use MarkupCarve\TempestHighlight\TsvLanguage;
use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Injection;
use Tempest\Highlight\IsInjection;

final readonly class DelimitedFenceInjection implements Injection
{
    use IsInjection;

    public function __construct(private string $language)
    {
    }

    public function getPattern(): string
    {
        // The opener may end with attribute blocks (C2-B-254), as in ```csv {table}``` (C2-B-180). `\K` keeps the
        // opener out of the match, which the injection rewrites with str_replace().
        return '/^[ \t]*((`)\2{2,})' . $this->language . '(?: *(?:' . LineShape::ATTRIBUTE_BLOCK . ')+)?[ \t]*\n\K(?<match>.*?)(?=\n^[ \t]*\1\2*[ \t]*$|\z)/ms';
    }

    public function parseContent(string $content, Highlighter $highlighter): string
    {
        return $highlighter->parse($content, $this->language === 'csv' ? new CsvLanguage() : new TsvLanguage());
    }
}
