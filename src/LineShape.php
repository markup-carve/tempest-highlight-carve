<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use MarkupCarve\TempestHighlight\Patterns\CarveLeafExtensionPattern;

/**
 * Line checks the flat 0.2 line-shape patterns share.
 */
final class LineShape
{
    /**
     * An attribute part other than an id (C2-I-029 to C2-I-033): a class, a language, a key=value pair or a bare
     * key, whose key is not `id`.
     *
     * @var string
     */
    public const NON_ID_PART = '(?:\\.[A-Za-z0-9_-]+|:(?:[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*)?'
        . '|(?!(?i:id)(?:=|[\\s}]))[A-Za-z_][A-Za-z0-9_-]*=(?:"(?:[^"\\\\\\n]++|\\\\.)*+"|\'(?:[^\'\\\\\\n]++|\\\\.)*+\'|[^\\s"\'\\\\|}]+)'
        . '|(?!(?i:id)(?:=|[\\s}]))[A-Za-z][A-Za-z0-9_-]*)';

    /**
     * Any attribute part, an id included.
     *
     * @var string
     */
    public const ATTRIBUTE_PART = '(?:#[A-Za-z0-9_-]+|(?i:id)=(?:"(?:[^"\\\\\\n]++|\\\\.)*+"|\'(?:[^\'\\\\\\n]++|\\\\.)*+\'|[^\\s"\'\\\\|}]+)|(?i:id)(?=[\\s}])|' . self::NON_ID_PART . ')';

    /**
     * Cell alignment, with the attributes that share its braces (C2-B-182).
     *
     * @var string
     */
    public const CELL_ALIGNMENT = '\\{(?:[<>~][\\^~v]?|\\?[\\^~v])(?: *' . self::ATTRIBUTE_PART . '(?: +' . self::ATTRIBUTE_PART . ')*)? *\\}';

    /**
     * A whole attribute block (C2-I-028).
     *
     * @var string
     */
    public const ATTRIBUTE_BLOCK = '\\{ *' . self::ATTRIBUTE_PART . '(?: +' . self::ATTRIBUTE_PART . ')* *\\}';

    /**
     * The quote and item markers a fence or div opener may stand behind (C2-B-025): bullets, task boxes, numbers,
     * auto-numbers, letters, roman numerals and footnote labels. `+` opens no list.
     *
     * @var string
     */
    public const CONTAINER_PREFIX = '(?>(?:[ \t]*+(?:> [ \t]*+|' . self::ITEM_OPENER . '))*+)';

    /**
     * @var string
     */
    private const UPPERCASE_NUMBER = '(?:(?=[IVXLCDM]{2,9}[.)])M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3})|[A-Z])';

    /**
     * @var string
     */
    private const LOWERCASE_NUMBER = '(?:(?=[ivxlcdm]{2,9}[.)])m{0,3}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3})|[a-z])';

    /**
     * A numbered marker (C2-B-034, C2-B-036), but not an uppercase letter or number with a dot.
     *
     * @var string
     */
    private const NUMBER = '(?:\d{1,9}[.)]|' . self::LOWERCASE_NUMBER . '[.)]|' . self::UPPERCASE_NUMBER . '\))';

    /**
     * Marker, glued attributes and required spaces of one item. An uppercase letter or number with a dot needs two
     * spaces (C2-B-040), and a dot takes no second dot (C2-B-043).
     *
     * @var string
     */
    private const ITEM_MARKER = '(?:(?:[-*]|' . self::NUMBER . '|\.(?!(?:' . self::ATTRIBUTE_BLOCK . ')*+[ \t]++\. ))(?:' . self::ATTRIBUTE_BLOCK . ')*+|'
        . self::UPPERCASE_NUMBER . '\.(?:' . self::ATTRIBUTE_BLOCK . ')*+ ) ';

    /**
     * @var string
     */
    private const WITH_CONTENT = '(?=[ \t]*[^ \t\r\n])';

    /**
     * @var string
     */
    private const TASK_BOX = '\[[ xX_>\/!?-]\](?= ' . self::WITH_CONTENT . ')';

    /**
     * The next quote mark, footnote label or item marker of a line. An item marker without content on its line is text,
     * and a task box stands directly after the spaces the marker needs (C2-B-046).
     *
     * @var string
     */
    private const MARKER_STEP = '/\G(?:^\[\^[^\]\n]+\]: |[ \t]*+(?:(?<quote>>)(?: |(?=\r?$))|(?<item>' . self::ITEM_MARKER . ')' . self::WITH_CONTENT . '(?<task>' . self::TASK_BOX . ')?))/';

    /**
     * The item marker that a marker-line plus stands behind (C2-B-241).
     *
     * @var string
     */
    private const LAST_ITEM = '/(?:^|[ \t])\K' . self::ITEM_MARKER . '(?=(?:\[.\] )?[ \t]*$)/';

    /**
     * The markers of a footnote definition that holds no item on its first line.
     *
     * @var string
     */
    private const FOOTNOTE_PREFIX = '/^\[\^[^\]]++\]: +(?:> *)*$/';

    /**
     * One item marker with its task box, or a footnote label at the start of a line (C2-B-081), and the spaces behind it.
     *
     * @var string
     */
    public const ITEM_OPENER = '(?:' . self::ITEM_MARKER . '(?:' . self::TASK_BOX . ' )?|(?:(?<![^\n])|(?<=\A\xEF\xBB\xBF))\[\^[^\]\n]+\]: )[ \t]*+';

    /**
     * Code and div opener heads that leave an attribute slot at the end of the line (C2-B-119, C2-B-122, C2-B-254):
     * no raw format, no sigil, spaces and no tabs between the parts.
     *
     * @var array<int, string>
     */
    private const OPENER_HEADS = [
        '`{3,}(?![^`\n]*`) ?(?:(?:[-#+.\/0-9A-Za-z_]+(?: +"(?:[^"\\\\\n]++|\\\\.)*+")?|"(?:[^"\\\\\n]++|\\\\.)*+")(?: +\[[^\]\n]*\])? *|\[[^\]\n]*\] *)?',
        ':{3,}(?: *[-0-9A-Za-z_]+(?: +"(?:[^"\\\\\n]++|\\\\.)*+")?(?: +\[[^\]\n]*\])?|(?= )(?: +"(?:[^"\\\\\n]++|\\\\.)*+")?(?: +\[[^\]\n]*\])?) *',
    ];

    /**
     * The offset in `$line` where the attribute blocks that end a code or div opener start (C2-B-254), or null where
     * the line has none that apply.
     */
    public static function openerAttributeStart(string $line): ?int
    {
        foreach (self::OPENER_HEADS as $head) {
            $shape = '/^[ \t]*' . $head . '\K(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*\r?$/';
            if (preg_match($shape, $line, $match, PREG_OFFSET_CAPTURE) === 1) {
                return $match[0][1];
            }
        }

        return null;
    }

    /**
     * The lines in `$content` that start with `$opener` behind optional container markers, each as its head, the
     * opener up to the attribute blocks that apply, and those blocks, with their offsets. Lines of code, comment and
     * metadata bodies keep no attribute blocks.
     *
     * @return array<int, array{head: array{string, int}, attributes: array{string, int}|null}>
     */
    public static function openers(string $content, string $opener): array
    {
        preg_match_all('/^(?:\A\xEF\xBB\xBF)?' . self::CONTAINER_PREFIX . '(?<colon>[ \t]*: ' . self::CONTAINER_PREFIX . ')?(?<opener>[ \t]*' . $opener . '[^\n]*)$/m', $content, $candidates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = self::states($content);
        $bodyText = self::text($content)->ends;
        $descriptions = self::scan($content)->descriptionLines;
        $openers = [];
        foreach ($candidates as $candidate) {
            [$text, $offset] = $candidate['opener'];
            $state = $states[$candidate[0][1]] ?? null;
            // A new quote or item marker below paragraph text is a lazy line of that paragraph (C2-B-024).
            if ($state === null || $state['continues']) {
                continue;
            }
            if (isset($bodyText[$candidate[0][1]]) || ($candidate['colon'][1] >= 0 && $candidate['colon'][0] !== '' && !isset($descriptions[$candidate[0][1]]))) {
                continue;
            }
            $run = $state['opaque'] || $state['lineBlock'] ? null : self::openerAttributeStart($text);
            $openers[] = $run === null
                ? ['head' => [$text, $offset], 'attributes' => null]
                : ['head' => [rtrim(substr($text, 0, $run)), $offset], 'attributes' => [rtrim(substr($text, $run)), $offset + $run]];
        }

        return $openers;
    }

    public static function text(string $content): LineBlockText
    {
        return self::scan($content)->text;
    }

    /**
     * The offset in `$rest`, the text after an opening `[`, of the `]` that closes it: brackets nest, a backslash
     * escapes one, and a code span hides them (C2-B-238).
     */
    public static function closingBracket(string $rest): ?int
    {
        $depth = 0;
        $length = strlen($rest);
        for ($i = 0; $i < $length; $i++) {
            $char = $rest[$i];
            if ($char === '\\') {
                $i++;
            } elseif ($char === '`') {
                $run = strspn($rest, '`', $i);
                $close = self::codeSpanEnd($rest, $i + $run, $run);
                $i = $close === null ? $i + $run - 1 : $close - 1;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            }
        }

        return null;
    }

    /**
     * The body of an email autolink (C2-I-123).
     *
     * @var string
     */
    public const EMAIL = '[A-Za-z0-9._+-]++@[A-Za-z0-9._+-]+\\.[A-Za-z]++';

    /**
     * A colon run that opens or closes a div: a glued run needs a div name character (C2-B-119), so `:::[x]` is text.
     *
     * @var string
     */
    /**
     * A code fence run; a backtick in the info string makes the line text (C2-B-118).
     *
     * @var string
     */
    public const CODE_FENCE = '`{3,}(?![^`\n]*`)';

    /**
     * @var string
     */
    public const COLON_FENCE = ':{3,}(?=[-0-9A-Za-z_ \t]|$)';

    /**
     * An include directive (C2-B-201 to C2-B-206): spaces inside the braces, a bare or quoted path, at most one section
     * and any number of options.
     *
     * @var string
     */
    public const INCLUDE = '\\{\\{ +' . self::INCLUDE_PATH
        . '(?: *+' . self::INCLUDE_OPTION . ')*+(?: *+#[A-Za-z0-9_][A-Za-z0-9_-]*+(?: *+' . self::INCLUDE_OPTION . ')*+)? +\\}\\}';

    /**
     * @var string
     */
    private const INCLUDE_PATH = '(?:"(?:[^"\\\\\n]|\\\\[^\n])++"|“(?:(?!”)[^\n])++”|(?:(?!“)[^ #@}"\n])++)';

    /**
     * @var string
     */
    private const INCLUDE_OPTION = '@[A-Za-z_][A-Za-z0-9_-]*+(?::(?:"(?:[^"\\\\\n]|\\\\[^\n])*+"|\'(?:[^\'\\\\\n]|\\\\[^\n])*+\'|(?!["\'])[^@} \t\n]++))?';

    /**
     * @var string
     */
    private const COMMENT_OR_ATTRIBUTES = '/^[ \t]*(?:%%(?!%).*|(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*\r?)$/';

    /**
     * @var string
     */
    private const CODE_INCLUDE = '(?=\{\{ +' . self::INCLUDE_PATH . '(?: *(?:(?!@code(?![A-Za-z0-9_-]))' . self::INCLUDE_OPTION . '|#[A-Za-z0-9_][A-Za-z0-9_-]*))*? *@code(?::(?:[-\w+#.\/]+|"[-\w+#.\/]+"|\'[-\w+#.\/]+\'))?[ @#])' . self::INCLUDE;

    /**
     * Block shapes that never open a paragraph, so the line below them is no lazy line.
     *
     * @var list<string>
     */
    private const CLOSED_BLOCKS = [
        '/^[ \t]*(?:#{1,6}|={1,6})[ \t]/',
        '/^[ \t]*\*{3,}[ \t]*$/',
        '/^[ \t]*' . self::INCLUDE . '[ \t]*\r?$/',
        '/^[ \t]*(?:`{3,}(?![^`\n]*`)|' . self::COLON_FENCE . '|%{3,})/',
        '/^\*\[[^\]\n]+\]:[ \t]/',
        LinkDefinition::LINE,
        '/^[ \t]*::[A-Za-z_][A-Za-z0-9_-]*\[[^\n]*\](?:\{[^}\n]*\})*[ \t]*$/',
        '/^\{\$[A-Za-z0-9_][^}\n]*\}(?:\{[^}\n]*\})*: \S/',
    ];

    /**
     * An image line, a display math line or an include of code (C2-B-147, C2-B-197, C2-B-198). Only the first `@code`
     * counts, and only with a valid value (C2-B-206).
     *
     * @var string
     */
    private const CAPTIONED_LINE = '/^[ \t]*(?:!(?!\[\s*\]\[\s*\])\[[^\]\n]*\](?:\((?<target>(?:[^()\s\\\\]++|\\\\.|\((?&target)\))*+)(?: (?:"(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\') *)?\)|\[[^\]\n]*\])|\$\$(?<run>`++)[^`\n]+\k<run>|' . self::CODE_INCLUDE . ')(?:' . self::ATTRIBUTE_BLOCK . ')*[ \t]*\r?$/';

    // Whole expressions: a constant is joined once, not once per line.

    /**
     * @var string
     */
    private const CONTAINERS = '/^' . self::CONTAINER_PREFIX . '/';

    /**
     * @var string
     */
    private const INNER_LABEL = '/^' . self::CONTAINER_PREFIX . '[ \t]*+\K(?<!^)\[\^(?=[^\]\n]+\]: )/';

    /**
     * @var string
     */
    private const DESCRIPTION = '/^' . self::CONTAINER_PREFIX . '(?:: [ \t]*)?/';

    /**
     * @var string
     */
    private const ITEM = '/^[ \t]*' . self::ITEM_OPENER . '/';

    /**
     * @var string
     */
    private const ITEM_WITH_CONTENT = '/^[ \t]*' . self::ITEM_OPENER . '(?!\r?$)/';

    /**
     * @var string
     */
    private const HEADING = '/^(' . self::CONTAINER_PREFIX . '[ \t]*)((?:#{1,6}|={1,6}) +(?![ \t]*$)[^\n]+)$/';

    /**
     * @var string
     */
    private const LABEL = '/^(' . self::CONTAINER_PREFIX . '[ \t]*)(?:(?<term>::) [ \t]*|\^ [ \t]*)[^ \t\r]/';

    /**
     * @var string
     */
    private const LINE_BLOCK = '/^(?<prefix>' . self::CONTAINER_PREFIX . ')(?<indent>[ \t]*)(?<run>:{3,}) +\|/';

    /**
     * @var string
     */
    private const ATTRIBUTE_LINE = '/^[ \t]*(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*$/';

    /**
     * @var string
     */
    private const FENCE_OR_BREAK = '/^[ \t]*(?:`{3,}(?![^`\n]*`)|' . self::COLON_FENCE . '|%{3,}|\*{3,}[ \t]*$)/';

    /**
     * A definition of a link, footnote, abbreviation or snippet, which is text behind a marker (C2-B-081).
     *
     * @var string
     */
    private const DEFINITION_SHAPE = '/^[ \t]*(?:\*?\[[^\]]+\]|\{\$[^}]+\}): /';

    private static ?self $cache = null;

    /**
     * @var array<int, array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, continues: bool}>
     */
    private array $lines = [];

    private FenceTracker $fences;

    private LinkDefinition $definitions;

    private LineBlockText $text;

    private bool $open = false;

    private ?int $itemColumn = null;

    /**
     * @var list<\MarkupCarve\TempestHighlight\ItemColumn>
     */
    private array $itemColumns = [];

    private int $itemDepth = 0;

    /**
     * Whether that item is a footnote definition, which has no sibling items.
     */
    private bool $footnote = false;

    /**
     * Whether that item stands in a footnote definition or is one.
     */
    private bool $inFootnote = false;

    /**
     * The width of the marker of an open heading, term or caption, or null: indented lines below continue its text.
     */
    private ?string $labelPrefix = null;

    private bool $headingLabel = false;

    /**
     * The column of an open description list.
     */
    private ?int $descriptionColumn = null;

    /**
     * The number of quotes around that list.
     */
    private int $descriptionDepth = 0;

    /**
     * The quotes, column and open entry of each list around that list.
     *
     * @var list<array{int, int, \MarkupCarve\TempestHighlight\ItemColumn|null}>
     */
    private array $outerDescriptions = [];

    /**
     * The open entry of that list, which its first `: ` line opens.
     */
    private ?ItemColumn $description = null;

    /**
     * The marks before the open paragraph that starts in a quote behind the colon of a description.
     */
    private ?FencePrefix $describedQuote = null;

    /**
     * The item or description around each attribute line that holds no marker of its own, by offset.
     *
     * @var array<int, \MarkupCarve\TempestHighlight\ItemColumn>
     */
    private array $attributeOwners = [];

    /**
     * Whether the block that ended on the line above takes a caption (C2-B-147).
     */
    private bool $captionable = false;

    /**
     * The width of the prefix before the mark of the caption that starts on this line, or null.
     */
    private ?int $captionPrefix = null;

    /**
     * The width of the prefix before the mark of the term on this line, or null.
     */
    private ?int $termPrefix = null;

    /**
     * The quote depth of the line above, 0 for a blank one.
     */
    private int $quotesAbove = 0;

    /**
     * The offsets of the cell separators of each table row, by the offset of its line.
     *
     * @var array<int, list<int>>
     */
    private array $rows = [];

    /**
     * The cell separators of the line behind its quote marks.
     *
     * @var list<int>|null
     */
    private ?array $separators = null;

    /**
     * Whether the line above is a table row, which a `+` line continues.
     */
    private bool $rowAbove = false;

    private ?FencePrefix $rowPrefix = null;

    /**
     * Each open div: its container, the item that holds it, the width of its run and whether it takes a caption.
     *
     * @var list<array{\MarkupCarve\TempestHighlight\FencePrefix, \MarkupCarve\TempestHighlight\ItemColumn|null, int, bool}>
     */
    private array $captionableDivs = [];

    /**
     * Whether the line is a lone `+` that attaches the next block.
     */
    private bool $plus = false;

    /**
     * The offset of each `+` that attaches a block or continues a table row.
     *
     * @var list<int>
     */
    private array $plusMarks = [];

    /**
     * The marker of the list, or `>` for a quote, that hosts the block a plus attached, while lines may belong to it.
     */
    private string $region = '';

    private int $regionDivs = 0;

    private bool $targetSeen = false;

    /**
     * The first line of the block a plus attached.
     */
    private string $target = '';

    private string $listMarker = '-';

    /**
     * @var list<int>
     */
    private array $captionMarks = [];

    /**
     * The lines that open a description, by offset.
     *
     * @var array<int, true>
     */
    private array $descriptionLines = [];

    /**
     * The `::` and `:` of the description lists.
     *
     * @var list<array{string, int}>
     */
    private array $descriptionMarks = [];

    /**
     * The rows of each table, a continuation row as the number of its cells, and the attribute lines above it.
     *
     * @var list<array{attributes: string, rows: list<list<int>|int>}>
     */
    private array $tables = [];

    private string $tableAttributes = '';

    /**
     * @var array<int, string>
     */
    private array $headingLines = [];

    private int $quotes = 0;

    private int $divs = 0;

    private bool $pendingId = false;

    private bool $pendingAttributes = false;

    private bool $blankAbove = true;

    private bool $blankBody = false;

    private bool $definitionText = false;

    private bool $abbreviation = false;

    private bool $payload = false;

    /**
     * @var list<array{string, int}>
     */
    private array $metadata = [];

    /**
     * @var array<int, true>
     */
    private array $inert = [];

    /**
     * The inline content of the document that holds more than text and emphasis, by its start and up to the last such
     * line.
     *
     * @var array<int, array{end: int, verse: bool, rows: list<int>, literal: bool}>
     */
    private array $regions = [];

    /**
     * @var array<int, int>
     */
    private array $quotePrefixes = [];

    /**
     * The lines that hold more text of a paragraph or label, by offset.
     *
     * @var array<int, true>
     */
    private array $lazyLines = [];

    /**
     * @var array{items: list<array{string, int}>, quotes: list<array{string, int}>}|null
     */
    private ?array $markers = null;

    /**
     * The lines that go on with the inline content above them, by offset.
     *
     * @var array<int, true>
     */
    private array $joinedLines = [];

    private bool $inlineOpen = false;

    private int $inlineStart = 0;

    private ?InlineText $inline = null;

    /**
     * @var array{prefix: \MarkupCarve\TempestHighlight\FencePrefix, width: int, counted: int}|null
     */
    private ?array $lineBlock = null;

    /**
     * A line-block opener, `::: |` behind optional container markers (C2-B-196): the quote depth it stands at and the
     * column its body lines keep, or null.
     *
     * @return array{prefix: \MarkupCarve\TempestHighlight\FencePrefix, width: int}|null
     */
    public static function lineBlockOpener(string $line, ?ItemColumn $itemColumn = null): ?array
    {
        if (preg_match(self::LINE_BLOCK, $line, $match) !== 1) {
            return null;
        }

        return ['prefix' => new FencePrefix($match['prefix'], $itemColumn), 'width' => strlen($match['run'])];
    }

    /**
     * How `$line` relates to an open line block: `close` for its closer, `exit` where the quote or item that holds
     * it has ended, so the line is outside it, and `stay` for a body line, which is text. A dedented line ends an item
     * below a blank line or where it opens a block; other text directly below a body line is a lazy line (C2-B-024,
     * C2-B-026).
     */
    private function lineBlockLine(string $line, FencePrefix $prefix, int $width): string
    {
        $rest = $prefix->body($line);
        if ($rest !== null && (trim($rest) === '' || FencePrefix::indentation($rest) >= $prefix->indent)) {
            return self::bareRun($rest, ':', $width) ? 'close' : 'stay';
        }
        $text = $rest ?? $line;
        if ($this->blankBody || self::closedBlock($text) || preg_match('/^[ \t]*> /', $text)) {
            return 'exit';
        }
        if ($rest !== null && preg_match(self::ITEM, $rest)) {
            return 'exit';
        }

        return 'stay';
    }

    public static function bareRun(string $line, string $char, int $width): bool
    {
        $text = trim($line, " \t\r");

        return strlen($text) >= $width && strspn($text, $char) === strlen($text);
    }

    /**
     * `$line` without its first `$depth` quote marks, or null where it has fewer.
     */
    public static function insideQuotes(string $line, int $depth): ?string
    {
        for ($i = 0; $i < $depth; $i++) {
            if (preg_match('/^[ \t]*>[ \t]?/', $line, $quote) !== 1) {
                return null;
            }
            $line = substr($line, strlen($quote[0]));
        }

        return $line;
    }

    /**
     * The start offsets of the lines in code fences, comment blocks and metadata payloads, closers included.
     *
     * @return array<int, true>
     */
    public static function inertLines(string $content): array
    {
        $scan = self::scan($content);

        return $scan->inert + $scan->fences->inert;
    }

    /**
     * The rows of code fences.
     *
     * @return list<array{string, int}>
     */
    public static function codeBodies(string $content): array
    {
        return self::scan($content)->fences->matches;
    }

    /**
     * The rows of comment blocks and metadata payloads, which render nothing.
     *
     * @return list<array{string, int}>
     */
    public static function commentBodies(string $content): array
    {
        $scan = self::scan($content);

        return [...$scan->metadata, ...$scan->fences->comments];
    }

    /**
     * For each line, keyed by the offset where it starts: whether it would be a lazy line of an open paragraph
     * (C2-B-024, C2-B-239), whether it stands in the body of a line block (`::: |`), whose lines are text, whether it
     * stands in a div, whether a run of attribute lines with an id stands directly above it, and whether it opens a
     * metadata block (C2-B-161, C2-B-232, C2-B-233), and whether it is part of an opaque body: a code fence, comment
     * block or metadata payload, its closer included, and whether it continues an open paragraph behind a quote or item
     * marker (C2-B-024). One pass over the
     * document; the result of the last document is kept for the next pattern.
     *
     * @return array<int, array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, continues: bool}>
     */
    public static function states(string $content): array
    {
        return self::scan($content)->lines;
    }

    /**
     * Bodies of CSV and TSV fences, as language, offset, length, the bytes of the quote marks before each row, where the
     * fence stands in a quote, and the margin.
     *
     * @return list<array{string, int, int, list<int>, int}>
     */
    public static function injectedBodies(string $content): array
    {
        $bodies = [];
        foreach (self::scan($content)->fences->bodies as $start => [$language, $end, $quotes, $margin]) {
            $end ??= strlen($content);
            if ($end > $start) {
                $bodies[] = [$language, $start, $end - $start, $quotes, $margin];
            }
        }

        return $bodies;
    }

    public static function linkDefinitions(string $content): LinkDefinition
    {
        return self::scan($content)->definitions;
    }

    public static function inline(string $content): InlineText
    {
        $scan = self::scan($content);

        return $scan->inline ??= new InlineText($content, $scan->regions, $scan->quotePrefixes, $scan->definitions->labels, CarveLeafExtensionPattern::brackets($content));
    }

    /**
     * The cell separators of each table row, by the offset of its line.
     *
     * @return array<int, list<int>>
     */
    public static function tableRows(string $content): array
    {
        return self::scan($content)->rows;
    }

    /**
     * @return list<int>
     */
    public static function plusMarks(string $content): array
    {
        return self::scan($content)->plusMarks;
    }

    /**
     * @return list<array{string, int}>
     */
    public static function descriptionMarks(string $content, string $mark): array
    {
        return array_values(array_filter(self::scan($content)->descriptionMarks, static fn (array $match): bool => $match[0] === $mark));
    }

    /**
     * The line at `$offset`, with a bullet in place of the colon where it opens a description: both hold lines alike.
     */
    public static function asItem(string $content, int $offset, string $line): string
    {
        return isset(self::scan($content)->descriptionLines[$offset]) ? self::bulleted($line) : $line;
    }

    /**
     * The quotes, items and description that hold what stands behind the markers of a line, which `asItem()` returned.
     */
    public static function container(string $content, int $offset, string $item): FencePrefix
    {
        preg_match(self::CONTAINERS, $offset === 0 && str_starts_with($item, "\xEF\xBB\xBF") ? substr($item, 3) : $item, $prefix);

        return new FencePrefix($prefix[0] ?? '', self::scan($content)->attributeOwners[$offset] ?? null);
    }

    /**
     * @return list<int>
     */
    public static function captionMarks(string $content): array
    {
        return self::scan($content)->captionMarks;
    }

    /**
     * @return list<array{attributes: string, rows: list<list<int>|int>}>
     */
    public static function tables(string $content): array
    {
        return self::scan($content)->tables;
    }

    /**
     * @return array<int, true>
     */
    public static function joinedLines(string $content): array
    {
        return self::scan($content)->joinedLines;
    }

    /**
     * The item markers and task boxes of every line, also those behind other markers, in document order.
     *
     * @return list<array{string, int}>
     */
    public static function itemMarkers(string $content): array
    {
        return self::scan($content)->markers()['items'];
    }

    /**
     * The quote marks of every line, the first one with the indentation before it.
     *
     * @return list<array{string, int}>
     */
    public static function quoteMarkers(string $content): array
    {
        return self::scan($content)->markers()['quotes'];
    }

    /**
     * @return array{items: list<array{string, int}>, quotes: list<array{string, int}>}
     */
    private function markers(): array
    {
        if ($this->markers !== null) {
            return $this->markers;
        }
        $items = $quotes = [];
        foreach ($this->lines as $offset => $state) {
            $end = strpos($this->content, "\n", $offset);
            $line = substr($this->content, $offset, ($end === false ? strlen($this->content) : $end) - $offset);
            $limit = $this->quoteEnd($offset, $state) ?? strlen($line);
            $holdsItems = !$state['continues'] && !$state['opaque'] && !$state['lineBlock'];
            foreach (isset($this->descriptionLines[$offset]) ? [0, strcspn($line, ':') + 1] : [0] as $at) {
                while ($at < $limit && preg_match(self::MARKER_STEP, $line, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $at) === 1) {
                    if (isset($match['quote'][0])) {
                        $start = $at === 0 ? 0 : $match['quote'][1];
                        $quotes[] = [substr($line, $start, $match['quote'][1] + 1 - $start), $offset + $start];
                    }
                    if ($holdsItems && isset($match['item'][0])) {
                        $items[] = [substr($match['item'][0], 0, strcspn($match['item'][0], '{ ')), $offset + $match['item'][1]];
                    }
                    if ($holdsItems && isset($match['task'][0])) {
                        $items[] = [$match['task'][0], $offset + $match['task'][1]];
                    }
                    $at = $match[0][1] + strlen((string)$match[0][0]);
                }
            }
        }

        return $this->markers = ['items' => $items, 'quotes' => $quotes];
    }

    /**
     * Where the quote marks of a line end that opens no container: behind them stands paragraph text, code, a comment or
     * verse.
     *
     * @param int $offset
     * @param array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, continues: bool} $state
     */
    private function quoteEnd(int $offset, array $state): ?int
    {
        return match (true) {
            $state['meta'] => 0,
            isset($this->text->bodies[$offset]) => $this->text->bodies[$offset] - $offset,
            $state['opaque'] => $this->fences->quotePrefixes[$offset] ?? 0,
            isset($this->lazyLines[$offset]) => $this->quotePrefixes[$offset] ?? 0,
            default => null,
        };
    }

    /**
     * Heading and continuation text keyed by its byte offset, excluding container markers.
     *
     * @return array<int, string>
     */
    public static function headingLines(string $content): array
    {
        return self::scan($content)->headingLines;
    }

    private static function scan(string $content): self
    {
        if (self::$cache === null || self::$cache->content !== $content) {
            self::$cache = new self($content);
        }

        return self::$cache;
    }

    private function __construct(private readonly string $content)
    {
        $this->fences = new FenceTracker();
        $this->definitions = new LinkDefinition();
        $this->text = new LineBlockText($content);
        $offset = 0;
        $lines = explode("\n", $content);
        $target = false;
        foreach ($lines as $row => $line) {
            if (trim($line) === '' || ($this->region !== '' && $this->targetSeen && $this->endsRegion($line))) {
                $this->region = '';
            }
            $this->plus = $row > 0 && !$target && !$this->plus && str_starts_with($line, '+') && preg_match('/^\+[ \t]*\r?$/', $line) === 1 && self::attaches($lines, $row);
            $this->readLine($line, $row, $offset);
            if ($this->region === '' && preg_match('/^' . self::ITEM_MARKER . '/', $line, $item) === 1) {
                $this->listMarker = $item[0];
            }
            $target = $this->region === '' && str_ends_with(rtrim($line), '+') && $this->markerPlusAttaches($lines, $row, $offset);
            if ($target) {
                $this->region = $this->listMarker;
                $this->regionDivs = $this->divs;
                $this->plusMarks[] = $offset + strlen(rtrim($line)) - 1;
                $this->open = false;
            }
            $isPlus = $target || $this->plus;
            if (!$isPlus && !$this->targetSeen && preg_match(self::COMMENT_OR_ATTRIBUTES, $line) !== 1) {
                $this->target = $line;
                $this->targetSeen = true;
            }
            $this->targetSeen = $this->targetSeen && !$isPlus;
            $offset += strlen($line) + 1;
        }
    }

    /**
     * Whether a line below the first one of an attached block is none of its lines (C2-B-248 to C2-B-250).
     */
    private function endsRegion(string $line): bool
    {
        if ($this->fences->isOpen() || $this->divs > $this->regionDivs) {
            return false;
        }

        return self::siblings($this->region, $line) || (!$this->continuesTarget($line) && !$this->open && !$this->pendingAttributes && preg_match('/^(?:[ \t+|^]|%%)/', $line) !== 1);
    }

    /**
     * Whether the line stands in the quote, list or description list that a plus attached (C2-B-249).
     */
    private function continuesTarget(string $line): bool
    {
        if (preg_match('/^(?:> |:: )/', $this->target, $mark) === 1) {
            return str_starts_with($line, $mark[0]) || ($mark[0] === ':: ' && str_starts_with($line, ': '));
        }

        return self::siblings($this->target, $line);
    }

    /**
     * Whether text stands above the lone `+` in `$row` and an unindented line follows, comment lines aside (C2-B-242).
     *
     * @param list<string> $lines
     * @param int $row
     */
    private static function attaches(array $lines, int $row): bool
    {
        if (trim($lines[$row - 1], " \t\r>") === '') {
            return false;
        }
        do {
            $next = $lines[++$row] ?? '';
        } while (preg_match('/^[ \t]*%%(?!%|[ \t]*#(?:end)?region\b)/', $next) === 1);

        return $next !== '' && !ctype_space($next[0]) && preg_match('/^%%(?!%)/', $next) !== 1;
    }

    /**
     * Whether the line below a marker-line plus is its target (C2-B-244).
     *
     * @param list<string> $lines
     * @param int $row
     * @param int $offset
     */
    private function markerPlusAttaches(array $lines, int $row, int $offset): bool
    {
        $state = $this->lines[$offset];
        $next = $lines[$row + 1] ?? '';
        if ($state['continues'] || $state['opaque'] || $state['lineBlock'] || $next === '' || ctype_space($next[0])) {
            return false;
        }
        $prefix = substr($lines[$row], 0, (int)strrpos($lines[$row], '+'));
        if (preg_match(self::CONTAINERS, $prefix . '+', $containers) !== 1 || $containers[0] !== $prefix || preg_match(self::LAST_ITEM, $prefix, $item) !== 1) {
            return false;
        }

        return preg_match('/^%%(?!%)/', $next) !== 1 && preg_match(self::ATTRIBUTE_LINE, $next) !== 1
            && !self::siblings($item[0], $next);
    }

    /**
     * Whether two lines start with markers of one list: the same bullet, or the same number style and delimiter
     * (C2-B-049).
     */
    private static function siblings(string $line, string $next): bool
    {
        if (preg_match(self::ITEM_WITH_CONTENT, $next) !== 1) {
            return false;
        }
        $kind = static fn (string $marker): string => (string)preg_replace(['/[0-9]+/', '/[a-z]+/', '/[A-Z]+/'], ['1', 'a', 'A'], str_starts_with($marker, '.') ? '1.' : substr($marker, 0, strcspn($marker, '{ ')));

        return $kind($line) === $kind($next);
    }

    /**
     * Whether an item or quote is the innermost container above (C2-B-242). What a plus attached holds the next one as
     * text while its paragraph is open (C2-B-246).
     */
    private function hostsPlus(): bool
    {
        $quotes = max($this->quotesAbove, $this->open ? $this->quotes : 0);
        $item = end($this->itemColumns) ?: null;
        [$div, $divItem] = end($this->captionableDivs) ?: [null, null];
        if ($div !== null && $divItem === $item && $div->depth >= $quotes) {
            return false;
        }
        if ($this->region !== '') {
            return !$this->open && !$this->pendingAttributes && $this->divs <= $this->regionDivs && !str_starts_with($this->target, ':: ');
        }
        if ($item !== null && $this->descriptionColumn > $item->column) {
            return false;
        }

        return $quotes > ($item->depth ?? 0) || ($item !== null && !$item->footnote);
    }

    private function readLine(string $line, int $row, int $offset): void
    {
        if ($this->definitions->continues($line, $offset)) {
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => false, 'belowId' => false, 'meta' => false, 'opaque' => false, 'continues' => false];
            $this->blankAbove = $this->inlineOpen = false;

            return;
        }
        // A `+` row continues the row above in the same quotes and items.
        $inRow = $this->rowAbove ? $this->rowPrefix?->body($line) : null;
        $rowAbove = $inRow !== null && in_array(self::firstChar($inRow), ['+', '|'], true) && FencePrefix::indentation($inRow) >= $this->rowPrefix->indent;
        $this->separators = null;
        $inlineOpen = $this->inlineOpen;
        $this->inlineOpen = false;
        // C2-B-137, C2-B-175: a comment line does not part two rows.
        $this->rowAbove = $this->rowAbove && preg_match('/^[ \t>]*%%(?!%|[ \t]*#(?:end)?region\b)/', $line) === 1;
        $comment = $this->fences->inComment();
        if ($this->payload || $this->fences->consume($line, $offset, $this->lineBlock['width'] ?? 0)) {
            $closesMetadata = $this->payload && preg_match('/^---[ \t]*\r?$/', $line) === 1;
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => $this->divs > 0, 'belowId' => false, 'meta' => $closesMetadata, 'opaque' => true, 'continues' => false];
            $this->blankAbove = !$this->payload && trim($line) === '';
            $this->captionable = !$this->payload && !$comment && !$this->fences->isOpen();
            $this->quotesAbove = $this->payload || preg_match('/^(?:[ \t]*>(?: |(?=\r?$)))+/', $line, $prefix) !== 1 ? 0 : substr_count($prefix[0], '>');
            if ($this->payload) {
                $this->inert[$offset] = true;
            }
            if ($this->payload && !$closesMetadata && trim($line) !== '') {
                $this->metadata[] = [rtrim($line, "\r"), $offset];
            }
            $this->payload = $this->payload && !$closesMetadata;

            return;
        }
        $inside = $this->trackLineBlock($line, $offset);
        if (!$inside && self::opensMetadata($line, $row, $this->blankAbove, $this->pendingAttributes, $this->divs)) {
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => false, 'belowId' => false, 'meta' => true, 'opaque' => false, 'continues' => false];
            $this->labelPrefix = null;
            $this->payload = true;
            $this->open = $this->pendingId = $this->pendingAttributes = false;

            return;
        }
        if (!$inside && $this->plus && $this->hostsPlus()) {
            // C2-B-245: it reads as a blank line.
            $this->region = $this->itemColumn !== null || $this->region !== '' ? $this->listMarker : '>';
            $this->regionDivs = $this->divs;
            $this->plusMarks[] = $offset;
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => $this->divs > 0, 'belowId' => false, 'meta' => false, 'opaque' => false, 'continues' => false];
            $this->open = $this->captionable = false;
            $this->labelPrefix = null;
            $this->quotesAbove = 0;

            return;
        }
        $label = $inside ? null : $this->textLabel($line);
        if ($label !== null) {
            // No block opens behind it.
            $line = substr_replace($line, "\x01\x01", $label, 2);
        }
        $bom = $row === 0 && str_starts_with($line, "\xEF\xBB\xBF") ? 3 : 0;
        $this->readBlock(substr($line, $bom), $offset, $inside, $bom, $rowAbove);
        if (!$inside && !$this->lines[$offset]['continues'] && str_contains($line, '|')) {
            $this->trackRow($line, $offset, $rowAbove, $bom);
        }
        $state = $this->lines[$offset];
        if (str_starts_with($line, '[') && !$inside && $this->region === '' && !$state['lazy'] && !$state['continues'] && !$state['inDiv']) {
            $this->definitions->open($line, $offset);
        }
        $this->inlineOpen = $inlineOpen;
        $this->trackInline($line, $offset, $inside);
        // C2-B-084: an abbreviation is defined where a footnote is.
        if ($label === 0 || (str_starts_with($line, '*[') && ($this->divs > 0 || $this->region !== '') && str_contains($line, ']: '))) {
            $this->lines[$offset]['lazy'] = $this->lines[$offset]['continues'] = $this->lazyLines[$offset] = true;
        }
    }

    /**
     * The offset of a footnote label that defines nothing: only one at the start of a line outside divs and attached
     * blocks does (C2-B-081).
     */
    private function textLabel(string $line): ?int
    {
        if (!str_contains($line, '[^')) {
            return null;
        }
        if (($this->divs > 0 || $this->region !== '') && preg_match('/^\[\^[^\]\n]+\]: /', $line) === 1) {
            return 0;
        }

        return preg_match(self::INNER_LABEL, $line, $label, PREG_OFFSET_CAPTURE) === 1 ? $label[0][1] : null;
    }

    private function readBlock(string $line, int $offset, bool $inside, int $bom, bool $rowAbove): void
    {
        $markers = '';
        if (self::firstChar($line) === '>' && preg_match('/^(?:[ \t]*>(?: |(?=\r?$)))*/', $line, $prefix) === 1) {
            $markers = $prefix[0];
        }
        $depth = substr_count($markers, '>');
        $body = substr($line, strlen($markers));
        $item = self::startsLikeItem($body) && preg_match(self::ITEM_WITH_CONTENT, $body) === 1;
        $owner = end($this->itemColumns);
        if ($owner && self::firstChar($body) === '^' && $depth === $owner->depth && FencePrefix::indentation($body) <= $owner->column) {
            // C2-B-146: a caption belongs to the container of its block.
            $this->captionable = false;
            $this->quotesAbove = $depth;
        }
        if ($this->endsParagraph($line, $body, $depth)) {
            $this->open = false;
        }
        $continues = $this->continuesParagraph($body, $line, $depth, $item);
        $this->lines[$offset] = ['lazy' => $this->open, 'lineBlock' => $inside, 'inDiv' => $this->divs > 0, 'belowId' => $this->pendingId, 'meta' => false, 'opaque' => false, 'continues' => $continues];
        $this->blankAbove = trim($line) === '';
        if ($continues) {
            // A lazy prefix belongs to the paragraph. It cannot change the owning containers.
            $this->captionable = false;

            return;
        }
        if ($this->continuesLabel($line, $offset)) {
            $this->lines[$offset]['lazy'] = true;
            $this->lines[$offset]['continues'] = true;

            return;
        }
        if (!$inside && $this->invalidPrefix($line)) {
            $this->open = true;
            $this->quotes = $depth;

            return;
        }
        if ($inside) {
            $this->fences->open($line, $this->lineBlock['prefix'] ?? null, null);
        } else {
            // Paragraph text, lazy lines included, stays in the containers of the paragraph.
            $text = $this->open && trim($body) !== '' && !self::interrupts($body);
            // C2-B-137: a comment line closes no container either.
            $stays = $text || (self::firstChar($body) === '%' && preg_match('/^[ \t]*%%(?!%|[ \t]*#(?:end)?region\b)/', $body) === 1);
            $owner = $stays ? (end($this->itemColumns) ?: null) : $this->itemOwner($line, $depth);
            if ($this->descriptionColumn !== null && !$stays) {
                $this->leaveDescriptions($line, $body, $depth);
            }
            $opens = !$text && $this->openFence($line, $body, $depth, $owner);
            if ($opens) {
                $this->descriptionLines[$offset] = true;
                $mark = strlen($line) - strlen($body) + strspn($body, " \t");
                $this->descriptionMarks[] = [':', $offset + $bom + $mark];
            }
            $this->trackDiv($opens ? self::bulleted($line) : $line, $body, $owner);
            $this->separators = TableRow::separators($body);
            $row = $this->separators !== null || ($rowAbove && TableRow::separators(self::continuationRow($body)) !== null);
            if (!$this->open && $this->outsideQuotedItem($line, $depth)) {
                $this->inFootnote = false;
                // A plus keeps the list open around the quote it attaches (C2-B-248).
                $this->itemColumn = $this->region === '' ? null : $this->itemColumn;
            }
            $this->trackParagraph($body, $depth, $item, $row, $opens);
            $this->open = $this->open && !$this->fences->isOpen();
            if (!$text) {
                $this->describedQuote = $opens && str_contains($line, '> ') ? self::describedQuote($line) : null;
            }
            $inner = self::firstChar($body) === '{' ? $this->innermost($owner) : null;
            if ($inner?->owns($line, $depth) === true) {
                $this->attributeOwners[$offset] = $inner;
            }
            $this->trackLabel($line, $body, $depth, $this->lines[$offset]['lazy'], $row, $text);
            if ($this->termPrefix !== null) {
                $this->descriptionMarks[] = ['::', $offset + $bom + $this->termPrefix];
            }
            if ($this->captionPrefix !== null) {
                $this->captionMarks[] = $offset + $bom + $this->captionPrefix;
            }
            if (!$this->open && (str_contains($line, '# ') || str_contains($line, '= ')) && preg_match(self::HEADING, $line, $heading)) {
                $this->labelPrefix = self::blank($heading[1]);
                $this->headingLabel = true;
                $this->headingLines[$offset + $bom + strlen($heading[1])] = $heading[2];
            }
        }
    }

    /**
     * Paragraph and label lines continue the inline content above, up to a comment line.
     */
    private function trackInline(string $line, int $offset, bool $inside): void
    {
        if (!$this->inlineOpen && trim($line) === '') {
            return;
        }
        $state = $this->lines[$offset];
        // The `>` of a lazy line is text beyond the quotes of its paragraph.
        $comment = !$inside && str_contains($line, '%%') && preg_match('/^((?:[ \t]*> )*+)[ \t]*%%/', $line, $marks) === 1
            && (!$this->inlineOpen || !$state['lazy'] || substr_count($marks[1], '>') <= $this->quotes);
        $lazy = !$inside && $state['lazy'] && ($state['continues'] || $this->open);
        if ($lazy) {
            $this->lazyLines[$offset] = true;
            $at = $depth = 0;
            if ($this->describedQuote !== null) {
                $at = $this->describedQuote->marks($line)[1];
                $depth = $this->quotes;
            }
            // A quote inside an item or description goes on only in lines indented past the marker (C2-B-025).
            $owner = $this->quotes > 0 ? $this->innermost(end($this->itemColumns) ?: null) : null;
            while ($depth++ < $this->quotes && ($owner === null || $depth !== $owner->depth + 1 || FencePrefix::indentation(substr($line, $at)) > $owner->column) && preg_match('/\G[ \t]*>[ \t]?/', $line, $quote, 0, $at) === 1) {
                $at += strlen($quote[0]);
            }
            if ($at > 0) {
                $this->quotePrefixes[$offset] = $at;
            }
        }
        if ($lazy && $this->inlineOpen && !$comment) {
            $this->joinedLines[$offset] = true;
        } else {
            $this->inlineStart = $offset;
            $this->inlineOpen = !$inside && !$comment;
        }
        $rows = $this->rows[$offset] ?? [];
        $literal = $this->regions[$this->inlineStart]['literal'] ?? ($this->abbreviation && !$comment && !$state['lazy']);
        if ($rows !== [] || $literal || strpbrk($line, InlineText::MARKS) !== false) {
            $this->regions[$this->inlineStart] = ['end' => $offset + strlen($line), 'verse' => isset($this->text->ends[$offset]), 'rows' => $rows, 'literal' => $literal];
        }
    }

    private function rowStart(string $line): int
    {
        preg_match($this->descriptionColumn === null ? self::CONTAINERS : self::DESCRIPTION, $line, $prefix);

        return strlen($prefix[0] ?? '');
    }

    private function trackRow(string $line, int $offset, bool $rowAbove, int $bom): void
    {
        $start = $line[$bom] === '|' ? $bom : $this->rowStart($line);
        $row = substr($line, $start);
        $separators = $line[$bom] === '|' ? $this->separators : TableRow::separators($rowAbove ? self::continuationRow($row) : $row);
        if ($separators === null) {
            return;
        }
        $this->rowAbove = $this->captionable = true;
        if (!$rowAbove) {
            $this->rowPrefix = new FencePrefix(substr($line, 0, $start), end($this->itemColumns) ?: null);
        }
        foreach ($separators as $at) {
            if ($line[$start + $at] === '|') {
                $this->rows[$offset][] = $offset + $start + $at;
            } else {
                $this->plusMarks[] = $offset + $start + $at;
            }
        }
        if (!$rowAbove) {
            $this->tables[] = ['attributes' => $this->tableAttributes, 'rows' => [$this->rows[$offset]]];
            $this->tableAttributes = '';
        } else {
            $this->tables[count($this->tables) - 1]['rows'][] = $line[$start + $separators[0]] === '|' ? $this->rows[$offset] : count($separators) - 1;
        }
    }

    /**
     * A `+` row (C2-B-175) as the row its cells are read from. Any other line is returned as it is.
     */
    private static function continuationRow(string $row): string
    {
        return (string)preg_replace('/^([ \t]*)\+(?=.*\|[ \t]*\r?$)/', '$1|', $row);
    }

    /**
     * An entry of the open description list (C2-B-016), a caption of the image, math line or quote above (C2-B-017,
     * C2-B-018) and a definition below a footnote end the paragraph, as does a blank line in its quote. An abbreviation takes indented lines only (C2-B-084).
     */
    private function endsParagraph(string $line, string $body, int $depth): bool
    {
        $first = self::firstChar($body);

        return ($first === ':' && $depth <= $this->quotes && $this->listsDescriptionsAt($depth, strspn($body, " \t")) && preg_match('/^[ \t]*::? [ \t]*\S/', $body) === 1)
            || ($first === '^' && (($this->captionable && $depth <= $this->quotesAbove) || $depth < min($this->quotes, $this->quotesAbove)) && preg_match('/^[ \t]*\^ [ \t]*\S/', $body) === 1)
            || ($this->describedQuote !== null && $depth > $this->quotes && trim($body) === '' && $this->describedQuote->marks($line)[0] > 0)
            || ($this->abbreviation && ($depth > 0 || strspn($body, " \t") === 0))
            || ($depth === 0 && $this->inFootnote && $this->itemColumn !== null && str_contains($body, ']: ')
                && (preg_match('/^(?:\*\[|\[\^)[^\]\n]+\]: /', $body) === 1 || preg_match(LinkDefinition::LINE, $body) === 1));
    }

    /**
     * A term (C2-B-069) and a caption (C2-B-146) hold text only: a line not indented past their marker starts a block.
     */
    private function trackLabel(string $line, string $body, int $depth, bool $lazy, bool $row, bool $text): void
    {
        $this->captionPrefix = $this->termPrefix = null;
        $first = self::firstChar($body);
        if ($first === '%' && preg_match('/^[ \t]*%%(?!%)/', $body) === 1) {
            if (preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) === 1) {
                $this->captionable = false;
                $this->quotesAbove = 0;
            }

            return;
        }
        $captionable = $first === '^' && (($this->captionable && $depth === $this->quotesAbove) || $depth < $this->quotesAbove);
        $figure = !$text && $this->closesCaptionableDiv($line);
        $this->captionable = $figure || $row
            || (!$lazy && strpbrk($line, '!$@') !== false && preg_match(self::CAPTIONED_LINE, (string)preg_replace(self::DESCRIPTION, '', $line)) === 1);
        $this->quotesAbove = max($depth, $this->open ? $this->quotes : self::quoteMarks($line));
        $found = !$lazy && (str_contains($line, ':: ') || str_contains($line, '^ ')) && preg_match(self::LABEL, $line, $label) === 1;
        $this->captionPrefix = $found && !isset($label['term']) && $captionable ? strlen($label[1]) : null;
        if ($found && (isset($label['term']) || $captionable)) {
            $this->open = $this->headingLabel = false;
            $this->labelPrefix = self::blank($label[1]);
            if (isset($label['term'])) {
                $this->termPrefix = strlen($label[1]);
                $this->openDescriptions(substr_count($this->labelPrefix, '>'), strlen((string)preg_replace('/^.*> /', '', $this->labelPrefix)));
            }
        }
    }

    private function listsDescriptionsAt(int $depth, int $column): bool
    {
        foreach ([[$this->descriptionDepth, $this->descriptionColumn, null], ...$this->outerDescriptions] as [$listDepth, $listColumn]) {
            if ($listColumn === $column && $listDepth === $depth) {
                return true;
            }
        }

        return false;
    }

    /**
     * A term opens a list, inside the entry of the list around it or as the next entry of the open one.
     */
    private function openDescriptions(int $depth, int $column): void
    {
        if ($this->descriptionColumn !== null && [$depth, $column] !== [$this->descriptionDepth, $this->descriptionColumn]) {
            $this->outerDescriptions[] = [$this->descriptionDepth, $this->descriptionColumn, $this->description];
        }
        $this->description = null;
        [$this->descriptionDepth, $this->descriptionColumn] = [$depth, $column];
    }

    /**
     * Close the lists that `$line` stands outside of. An entry holds the lines indented past its marker once its first
     * description has opened.
     */
    private function leaveDescriptions(string $line, string $body, int $depth): void
    {
        while ($this->descriptionColumn !== null) {
            $marked = $depth === $this->descriptionDepth && strspn($body, " \t") === $this->descriptionColumn && preg_match('/^[ \t]*::? [ \t]*\S/', $body) === 1;
            $blank = trim($body) === '' && $depth === $this->descriptionDepth;
            if ($marked || $blank || ($this->description !== null && (new ItemColumn($this->descriptionDepth, $this->descriptionColumn))->owns($line, $depth))) {
                return;
            }
            [$this->descriptionDepth, $this->descriptionColumn, $this->description] = array_pop($this->outerDescriptions) ?? [0, null, null];
        }
    }

    /**
     * Whether `$line` ends a figure or quote div, the only ones that take a caption (C2-B-146).
     */
    private function closesCaptionableDiv(string $line): bool
    {
        if ($this->lineBlock !== null || ($this->captionableDivs === [] && !str_contains($line, ':::'))) {
            return false;
        }
        $owner = end($this->itemColumns) ?: null;
        while ($this->captionableDivs !== []) {
            [$prefix, $item, $width, $captionable] = $this->captionableDivs[array_key_last($this->captionableDivs)];
            $rest = $prefix->body($line);
            if ($rest !== null && (trim($rest) === '' || FencePrefix::indentation($rest) >= $prefix->indent)) {
                if ($owner !== $item || !self::bareRun($rest, ':', $width)) {
                    break;
                }
                array_pop($this->captionableDivs);

                return $captionable;
            }
            // Its quote or item ended.
            array_pop($this->captionableDivs);
        }
        if (preg_match('/^(' . self::CONTAINER_PREFIX . '[ \t]*)(:{3,})(?=[-0-9A-Za-z_ \t\r]|$)([^\n]*)$/', $line, $run) === 1) {
            $captionable = preg_match('/^ *(?:figure(?![-0-9A-Za-z_])|>)/', $run[3]) === 1;
            $this->captionableDivs[] = [new FencePrefix($run[1], $owner), $owner, strlen($run[2]), $captionable];
        }

        return false;
    }

    private static function quoteMarks(string $line): int
    {
        return str_contains($line, '> ') && preg_match(self::CONTAINERS, $line, $prefix) === 1 ? substr_count(self::blank($prefix[0]), '>') : 0;
    }

    /**
     * The state of a `[>]` task box is no quote mark.
     */
    private static function blank(string $prefix): string
    {
        return (string)preg_replace('/[^> \t]/', ' ', str_replace('[>]', '   ', $prefix));
    }

    /**
     * An open description entry owns its fences like an item does (C2-B-016). Returns whether the line opens one.
     */
    private function openFence(string $line, string $body, int $depth, ?ItemColumn $owner): bool
    {
        $column = strspn($body, " \t");
        $opens = $column === $this->descriptionColumn && $depth === $this->descriptionDepth && preg_match('/^[ \t]*: [ \t]*\S/', $body) === 1;
        if ($opens) {
            $this->description = new ItemColumn($depth, $column);
        } elseif ($this->descriptionColumn === null || $this->description?->owns($line, $depth) === false) {
            $this->description = null;
        }
        $this->fences->open($opens ? self::bulleted($line) : $line, null, $this->innermost($owner));

        return $opens;
    }

    /**
     * The innermost of an item and the open description.
     */
    private function innermost(?ItemColumn $item): ?ItemColumn
    {
        $inner = $this->description;

        return $inner !== null && ($item === null || [$inner->depth, $inner->column] > [$item->depth, $item->column]) ? $inner : $item;
    }

    /**
     * The markers of a line that opens a description, where they hold a quote.
     */
    private static function describedQuote(string $line): ?FencePrefix
    {
        preg_match(self::CONTAINERS, self::bulleted($line), $prefix);
        $marks = new FencePrefix($prefix[0] ?? '');

        return $marks->depth > 0 ? $marks : null;
    }

    private static function bulleted(string $line): string
    {
        return substr_replace($line, '-', strcspn($line, ':'), 1);
    }

    private function continuesParagraph(string $body, string $line, int $depth, bool $item): bool
    {
        if ($this->open && !$this->definitionText && $item && $this->interruptsItem($body, $depth)) {
            $this->open = false;
        }

        return $this->open && ($item || $depth > $this->quotes || $this->outsideQuotedItem($line, $depth));
    }

    /**
     * Exclude paragraph text that resembles a fence behind a marker. Definitions require column zero
     * outside containers (C2-B-081), and abbreviations take indented lines (C2-B-084).
     */
    private function invalidPrefix(string $line): bool
    {
        if (!str_contains($line, ':::') && !str_contains($line, '```')) {
            return false;
        }

        if ($this->abbreviation && preg_match('/^[ \t]+/', $line)) {
            return true;
        }

        return preg_match('/^(?:[ \t]*> )*[ \t]*(?<!^)\[\^/', $line) === 1;
    }

    private function continuesLabel(string $line, int $offset): bool
    {
        $prefix = $this->labelPrefix;
        if ($prefix === null || (str_starts_with($line, '%%') && preg_match('/^%%(?!%|[ \t]*#(?:end)?region\b)/', $line) === 1)) {
            return false;
        }
        $this->labelPrefix = null;
        if (!str_starts_with($line, $prefix) || preg_match('/^[ \t]+(\S.*)$/', substr($line, strlen($prefix)), $match) !== 1) {
            return false;
        }
        $rest = $match[1];
        if (self::interrupts($rest)) {
            return false;
        }
        if ($this->itemColumn !== null && preg_match(self::ITEM, $rest)) {
            return false;
        }
        $this->labelPrefix = $prefix;
        if ($this->headingLabel && !str_starts_with($rest, '%%')) {
            $at = $offset + strlen($line) - strlen($rest);
            $this->headingLines[$at] = substr($this->content, $at, strlen($rest));
        }

        return true;
    }

    /**
     * Whether a line opens a block that ends the paragraph or label above it.
     */
    private static function interrupts(string $body): bool
    {
        return preg_match(self::FENCE_OR_BREAK, rtrim($body, "\r")) === 1 || preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) === 1 || TableRow::separators($body) !== null;
    }

    private function interruptsItem(string $body, int $depth): bool
    {
        $nested = preg_match('/^[ \t]*(?:[-*.]|(?:0*1|[aAiI])[.)])(?:' . self::ATTRIBUTE_BLOCK . ')*+ /', $body) === 1;
        if ($this->description !== null && $depth === $this->description->depth && FencePrefix::indentation($body) > $this->description->column && $nested) {
            return true;
        }
        if ($this->itemColumn === null) {
            // The item may hold a block only, which the paragraph stands in. A footnote marker is text there.
            $owner = end($this->itemColumns);

            return $owner && $depth === $owner->depth && FencePrefix::indentation($body) <= $owner->column && !str_starts_with(ltrim($body), '[^');
        }
        if ($depth !== $this->itemDepth) {
            return false;
        }

        $column = strspn($body, " \t");
        if (str_starts_with(substr($body, $column), '[^')) {
            return $column === 0 && $this->inFootnote;
        }

        // C2-B-015 permits siblings of every value but only value one for a nested ordered list.
        return $column <= $this->itemColumn ? !$this->footnote : $nested;
    }

    private function outsideQuotedItem(string $line, int $depth): bool
    {
        if ($this->itemColumn === null || $depth <= $this->itemDepth) {
            return false;
        }
        $rest = self::insideQuotes($line, $this->itemDepth);

        return $rest !== null && strspn($rest, " \t") <= $this->itemColumn;
    }

    private function trackLineBlock(string $line, int $offset): bool
    {
        if ($this->lineBlock === null) {
            return false;
        }
        $block = $this->lineBlock;
        $role = $this->lineBlockLine($line, $block['prefix'], $block['width']);
        if ($role === 'stay') {
            $body = $block['prefix']->body($line) ?? $line;
            if (!preg_match('/^[ \t]*%{3,}/', $body)) {
                $this->text->add($offset, $line, strlen($line) - strlen($body));
                $this->blankBody = trim($body) === '';
            }
        } else {
            $this->divs = max(0, $this->divs - $block['counted']);
            $this->lineBlock = null;
        }

        return $role !== 'exit';
    }

    private function itemOwner(string $line, int $depth): ?ItemColumn
    {
        while ($this->itemColumns) {
            $owner = end($this->itemColumns);
            if ($owner->owns($line, $depth)) {
                return $owner;
            }
            array_pop($this->itemColumns);
        }

        return null;
    }

    private function trackDiv(string $line, string $body, ?ItemColumn $owner): void
    {
        if (!str_contains($line, ':::')) {
            return;
        }
        $owner = $this->innermost($owner);
        $counted = 0;
        if ($line === $body && preg_match('/^[ \t]*:{3,}[ \t]*$/', $body) === 1) {
            $this->divs = $this->divs === 0 && $owner === null ? 1 : max(0, $this->divs - 1);
        } elseif ($line === $body && preg_match('/^[ \t]*' . self::COLON_FENCE . '[ \t]*\S/', $body) === 1) {
            $this->divs++;
            $counted = 1;
        }
        $opener = self::lineBlockOpener($line, $owner);
        if ($opener !== null) {
            $this->lineBlock = $opener + ['counted' => $counted];
            $this->blankBody = true;
        }
    }

    private function trackParagraph(string $body, int $depth, bool $item, bool $row, bool $description): void
    {
        if (self::firstChar($body) === '%' && preg_match('/^[ \t]*%%(?!%)/', $body) === 1) {
            $this->open = $this->open && !$this->abbreviation && preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) !== 1;
            $this->abbreviation = false;

            return;
        }
        if ($this->definitionIsText($body, $depth)) {
            return;
        }
        $attributeLine = !$this->open && self::firstChar($body) === '{' && preg_match(self::ATTRIBUTE_LINE, $body) === 1;
        $this->pendingId = $attributeLine && ($this->pendingId || self::holdsId($body));
        $this->pendingAttributes = $attributeLine && $depth === 0;
        if ($attributeLine) {
            $this->tableAttributes .= $body;
        } elseif (!$row) {
            $this->tableAttributes = '';
        }
        if (trim($body) === '' || (str_contains('`:%*', self::firstChar($body)) && preg_match(self::FENCE_OR_BREAK, $body) === 1) || $row) {
            $this->open = false;
            if (trim($body) !== '' && strspn($body, " \t") <= $this->itemColumn) {
                $this->itemColumn = null;
            }
        } elseif (!$this->open) {
            $this->startParagraph($body, $depth, $item, $description);
        }
    }

    private function definitionIsText(string $body, int $depth): bool
    {
        $text = (str_contains($body, ']: ') || str_contains($body, '}: '))
            && ($depth > 0 || $this->divs > 0 || $this->region !== '' || strspn($body, " \t") > 0)
            && preg_match(self::DEFINITION_SHAPE, $body) === 1;
        // In an item, the next marker still opens an item below it.
        $inItem = $this->itemColumn !== null && ($this->open || ($depth === $this->itemDepth && strspn($body, " \t") > $this->itemColumn));
        $this->definitionText = $text && !$inItem;
        if ($text || ($this->abbreviation && preg_match('/^[ \t]+\S/', $body))) {
            $this->open = true;
            $this->quotes = $depth;

            return true;
        }
        $this->abbreviation = str_starts_with($body, '*[') && preg_match('/^\*\[[^\]]+\]: /', $body) === 1;

        return false;
    }

    private function startParagraph(string $body, int $depth, bool $item, bool $description): void
    {
        $text = $item || $description ? (string)preg_replace(self::CONTAINERS, '', $description ? self::bulleted($body) : $body) : $body;
        $this->open = match (self::firstChar($text)) {
            '%', '>' => preg_match('/^[ \t]*(?:%%|>[ \t]*\r?$)/', $text) !== 1,
            '*', '[', '{' => (($item || $description) && preg_match(self::DEFINITION_SHAPE, $text) === 1) || !self::closedBlock($text),
            default => !self::closedBlock($text),
        };
        $this->quotes = $depth;
        if ($item) {
            $this->itemColumns[] = new ItemColumn($depth, FencePrefix::indentation($body), $depth === 0 && preg_match(self::FOOTNOTE_PREFIX, substr($body, 0, strlen($body) - strlen($text))) === 1);
        }
        if ($item && (!str_starts_with($text, ':::') || $this->lineBlock !== null)) {
            $column = strspn($body, " \t");
            $prefix = substr($body, 0, strlen($body) - strlen($text));
            $label = $depth === 0 && str_starts_with($prefix, '[^');
            $this->inFootnote = $label || ($column > 0 && $this->itemColumn !== null && $this->inFootnote);
            $this->footnote = $label && preg_match(self::FOOTNOTE_PREFIX, $prefix) === 1;
            $this->itemColumn = $column;
            $this->itemDepth = $depth;
            $this->quotes += substr_count(self::blank($prefix), '>');
        } elseif ($depth < $this->itemDepth || ($depth === $this->itemDepth && strspn($body, " \t") <= $this->itemColumn)) {
            $this->itemColumn = null;
        }
    }

    /**
     * Line 1 opens frontmatter with a bare or typed opener (C2-B-161); a later line only with a typed opener at column
     * 0, outside any div, below a blank line or pending top-level attribute lines (C2-B-164, C2-B-232, C2-B-233).
     */
    private static function opensMetadata(string $line, int $row, bool $blankAbove, bool $pendingAttributes, int $divs): bool
    {
        if ($row === 0) {
            return preg_match('/^(?:\xEF\xBB\xBF)?---(?: ?[A-Za-z0-9]+)?[ \t]*\r?$/', $line) === 1;
        }

        return $divs === 0
            && str_starts_with($line, '---')
            && ($blankAbove || $pendingAttributes)
            && preg_match('/^--- ?[A-Za-z0-9]+[ \t]*\r?$/', $line) === 1;
    }

    private static function holdsId(string $line): bool
    {
        $block = '\{[ \t]*' . self::NON_ID_PART . '(?:[ \t]+' . self::NON_ID_PART . ')*[ \t]*\}';

        return preg_match('/^[ \t]*(?:' . $block . ')+[ \t]*$/', $line) !== 1;
    }

    /**
     * The first byte behind the indentation, a line feed for a blank line.
     */
    private static function firstChar(string $text): string
    {
        return $text[strspn($text, " \t")] ?? "\n";
    }

    /**
     * A cheap check that spares most text lines the marker expression.
     */
    private static function startsLikeItem(string $body): bool
    {
        $start = strspn($body, " \t");
        $end = $start + strcspn($body, '.) ', $start);

        return str_contains('-*.[', $body[$start] ?? "\n") || str_contains('.)', $body[$end] ?? "\n");
    }

    private static function closedBlock(string $text): bool
    {
        if (!str_contains('#=*{`:%[|', self::firstChar($text))) {
            return false;
        }
        if (preg_match(self::ATTRIBUTE_LINE, $text) === 1 || TableRow::separators($text) !== null) {
            return true;
        }
        foreach (self::CLOSED_BLOCKS as $shape) {
            if (preg_match($shape, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function codeSpanEnd(string $text, int $from, int $run): ?int
    {
        $needle = str_repeat('`', $run);
        while (($at = strpos($text, $needle, $from)) !== false) {
            $after = $at + $run;
            if (($at === 0 || $text[$at - 1] !== '`') && ($after >= strlen($text) || $text[$after] !== '`')) {
                return $after;
            }
            $from = $after;
        }

        return null;
    }
}
