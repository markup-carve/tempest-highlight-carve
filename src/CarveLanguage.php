<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use MarkupCarve\TempestHighlight\Injections\DelimitedFenceInjection;
use MarkupCarve\TempestHighlight\Patterns\CarveAttributeBlockPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveAutolinkPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveAutoNumberMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveBareUrlPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveBlockquoteMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveBoldItalicPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveBoldPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCaptionMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCodeBodyPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCodeFencePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveColonFencePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCommentFencePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCommentPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveContinuationMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCriticMarkupPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveCrossReferencePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveDefinitionBodyPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveDefinitionTermPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveDelimitedCommentPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveEscapePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveFootnoteReferencePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveFrontmatterDelimiterPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveHeadingPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveHighlightPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveImagePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveIncludePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveInlineCodePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveInlineDirectivePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveItalicPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveLeafExtensionPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveLinkPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveMathPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveMentionPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveOpenerAttributePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveOrderedListMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveRawInlinePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveReferenceDefinitionPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveSmartTypographyPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveSnippetDefinitionPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveSpanPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveStrikePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveSubscriptPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveSuperscriptPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveTableCellPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveTableHeaderCellPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveTaskMarkerPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveThematicBreakPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveUnderlinePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveUnorderedListMarkerPattern;
use Tempest\Highlight\Languages\Base\BaseLanguage;
use Tempest\Highlight\Languages\Base\Patterns\InjectionTokenPattern;
use Tempest\Highlight\Tokens\TokenTypeEnum as T;

class CarveLanguage extends BaseLanguage
{
    public function getName(): string
    {
        return 'carve';
    }

    /**
     * @return array<int, string>
     */
    public function getAliases(): array
    {
        return ['crv'];
    }

    /**
     * @return array<int, \Tempest\Highlight\Injection>
     */
    public function getInjections(): array
    {
        return [new DelimitedFenceInjection('csv'), new DelimitedFenceInjection('tsv')];
    }

    /**
     * @return array<int, \Tempest\Highlight\Pattern>
     */
    public function getPatterns(): array
    {
        $patterns = [];
        foreach (
            [
                new InjectionTokenPattern(),
                new CarveCodeBodyPattern(),
                new CarveFrontmatterDelimiterPattern(),
                new CarveCommentFencePattern(),
                new CarveCommentPattern(),
                new CarveDelimitedCommentPattern(),
                new CarveCodeFencePattern(),
                new CarveColonFencePattern(),
                new CarveOpenerAttributePattern(),
                new CarveHeadingPattern(),
                new CarveThematicBreakPattern(),
                new CarveAttributeBlockPattern(),
                new CarveBlockquoteMarkerPattern(),
                new CarveContinuationMarkerPattern(),
                new CarveCaptionMarkerPattern(),
                new CarveDefinitionTermPattern(),
                new CarveDefinitionBodyPattern(),
                new CarveTaskMarkerPattern(),
                new CarveUnorderedListMarkerPattern(),
                new CarveOrderedListMarkerPattern(),
                new CarveAutoNumberMarkerPattern(),
                new CarveTableHeaderCellPattern(),
                new CarveTableCellPattern(),
                new CarveReferenceDefinitionPattern(),
                new CarveSnippetDefinitionPattern(),
                new CarveIncludePattern(),
                new CarveEscapePattern(),
                new CarveRawInlinePattern(),
                new CarveMathPattern(),
                new CarveInlineCodePattern(),
                new CarveLeafExtensionPattern(),
                new CarveInlineDirectivePattern(),
                new CarveCrossReferencePattern(),
                new CarveAutolinkPattern(),
                new CarveBareUrlPattern(),
                new CarveImagePattern(),
                new CarveSpanPattern(),
                new CarveLinkPattern(),
                new CarveFootnoteReferencePattern(),
                new CarveSuperscriptPattern(),
                new CarveSubscriptPattern(),
                new CarveCriticMarkupPattern(),
                new CarveBoldItalicPattern(),
                new CarveBoldPattern(),
                new CarveItalicPattern(),
                new CarveUnderlinePattern(),
                new CarveStrikePattern(),
                new CarveHighlightPattern(),
                new CarveMentionPattern(),
                new CarveSmartTypographyPattern(),
            ] as $pattern
        ) {
            if ($pattern instanceof CarveCommentFencePattern) {
                $patterns[] = new CarveCommentBodyPattern();
            }
            $replacement = match (true) {
                $pattern instanceof CarveThematicBreakPattern => new CarvePattern('/^(?<match>\\*{3,})[ \\t]*$/m', T::COMMENT, block: true),
                $pattern instanceof CarveOrderedListMarkerPattern => new CarvePattern('/^[^\\S\\n]*(?<match>\\d+[.)](?= )|(?:[A-Za-z]|[ivxlcdm]{2,}|[IVXLCDM]{2,})(?:\\)(?= )|\\.(?= )))/m', T::PROPERTY),
                $pattern instanceof CarveTableHeaderCellPattern => new CarvePattern('(?<match>\\|=(?:\\{(?:[<>~][\\^~v]?|\\?[\\^~v])(?: [^}\\n]*)?\\}(?= ))?)', T::PROPERTY, block: true),
                $pattern instanceof CarveTableCellPattern => new CarvePattern('(?<match>\\|(?:\\{(?:[<>~][\\^~v]?|\\?[\\^~v])(?: [^}\\n]*)?\\}(?= ))?)', T::PROPERTY, block: true),
                $pattern instanceof CarveUnderlinePattern => new CarvePattern('(?<match>\\{_[^}\\n]+_\\})', T::GENERIC),
                $pattern instanceof CarveStrikePattern => new CarvePattern('(?<match>\\{~[^}\\n]+~\\})', T::GENERIC),
                $pattern instanceof CarveHighlightPattern => new CarvePattern('(?<match>\\{=[^}\\n]+=\\})', T::GENERIC),
                $pattern instanceof CarveCriticMarkupPattern => new CarvePattern('(?<match>\\{\\+[^}\\n]*\\+\\}|\\{-(?!-\\})[^}\\n]*-\\}|\\{\\#[^}\\n]*\\#\\})', T::ATTRIBUTE),
                $pattern instanceof CarveBoldItalicPattern => new CarvePattern('(?<match>\\*/(?!\\s)(?:(?!/\\*).)+(?<!\\s)/\\*)', T::GENERIC),
                $pattern instanceof CarveBoldPattern => new CarvePattern('(?<![\\w\\\\*/])(?<match>\\*(?![\\s/])' . self::nested('[^*\\n]', '\\*(?![\\s/])', '\\*(?![\\w*/])') . '(?<!\\s)\\*)(?![\\w*/])', T::GENERIC),
                $pattern instanceof CarveItalicPattern => new CarvePattern('(?<![\\w\\\\/:<*])(?<match>/(?![\\s*])' . self::nested('[^/<>\\n]', '/(?![\\s*])', '/(?![\\w*])') . '(?<!\\s)/)(?![\\w*])', T::GENERIC),
                $pattern instanceof CarveCaptionMarkerPattern => new CarvePattern('/(?<!\\n\\n)^(?<match>\\^)(?= )/m', T::PROPERTY, block: true),
                $pattern instanceof CarveAttributeBlockPattern => $pattern,
                $pattern instanceof CarveContinuationMarkerPattern => null,
                default => $pattern,
            };
            if ($replacement !== null) {
                $patterns[] = $replacement;
            }
        }

        return $patterns;
    }

    /**
     * Span content with up to three levels of the same span nested inside (U-068). Possessive loops keep it linear;
     * a recursive group exhausts the PCRE JIT stack on a long line, and the whole pattern then matches nothing.
     */
    private static function nested(string $char, string $open, string $close): string
    {
        $content = $char . '++';
        for ($depth = 0; $depth < 3; $depth++) {
            $content = '(?:' . $char . '++|(?<=\\s)' . $open . $content . '(?<!\\s)' . $close . ')++';
        }

        return $content;
    }
}
