<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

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
     * One item marker with the spaces behind it.
     *
     * @var string
     */
    public const ITEM_OPENER = '(?![A-Z]\. (?! ))(?:[-*](?:[ \t]+\[[ xX]\])?|\d{1,9}[.)]|\.|[A-Za-z][.)]|(?:(?=[ivxlcdm]{2})m{0,3}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3})|(?=[IVXLCDM]{2})M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3}))[.)]|\[\^[^\]\n]+\]:) [ \t]*+';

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
        preg_match_all('/^(?:\A\xEF\xBB\xBF)?' . self::CONTAINER_PREFIX . '(?<opener>[ \t]*' . $opener . '[^\n]*)$/m', $content, $candidates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = self::states($content);
        $bodyText = self::text($content)->ends;
        $openers = [];
        foreach ($candidates as $candidate) {
            [$text, $offset] = $candidate['opener'];
            $state = $states[$candidate[0][1]] ?? null;
            // A new quote or item marker below paragraph text is a lazy line of that paragraph (C2-B-024).
            if ($state === null || $state['continues']) {
                continue;
            }
            if (isset($bodyText[$candidate[0][1]])) {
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
    public const INCLUDE = '\\{\\{ +(?:"(?:[^"\\\\\n]|\\\\[^\n])++"|“(?:(?!”)[^\n])++”|(?:(?!“)[^ #@}"\n])++)'
        . '(?: *+' . self::INCLUDE_OPTION . ')*+(?: *+#[A-Za-z0-9_][A-Za-z0-9_-]*+(?: *+' . self::INCLUDE_OPTION . ')*+)? +\\}\\}';

    /**
     * @var string
     */
    private const INCLUDE_OPTION = '@[A-Za-z_][A-Za-z0-9_-]*+(?::(?:"(?:[^"\\\\\n]|\\\\[^\n])*+"|\'(?:[^\'\\\\\n]|\\\\[^\n])*+\'|(?!["\'])[^@} \t\n]++))?';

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
        '/^[ \t]*\|.*\|[ \t]*\r?$/',
        '/^[ \t]*\*?\[(?!\^)[^\]\n]+\]:[ \t]/',
        '/^[ \t]*::[A-Za-z_][A-Za-z0-9_-]*\[[^\n]*\](?:\{[^}\n]*\})*[ \t]*$/',
        '/^\{\$[A-Za-z0-9_][^}\n]*\}(?:\{[^}\n]*\})*: \S/',
    ];

    private static ?self $cache = null;

    /**
     * @var array<int, array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, continues: bool}>
     */
    private array $lines = [];

    private FenceTracker $fences;

    private LineBlockText $text;

    private bool $open = false;

    private ?int $itemColumn = null;

    /**
     * @var list<\MarkupCarve\TempestHighlight\ItemColumn>
     */
    private array $itemColumns = [];

    private int $itemDepth = 0;

    private ?string $headingPrefix = null;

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
        if (preg_match('/^(?<prefix>' . self::CONTAINER_PREFIX . ')(?<indent>[ \t]*)(?<run>:{3,}) +\|/', $line, $match) !== 1) {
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
        if ($rest !== null && preg_match('/^[ \t]*' . self::ITEM_OPENER . '/', $rest)) {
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
     * @return array<int, true>
     */
    public static function inertLines(string $content): array
    {
        return self::scan($content)->fences->inert;
    }

    /**
     * @return list<array{string, int}>
     */
    public static function codeBodies(string $content): array
    {
        return self::scan($content)->fences->matches;
    }

    /**
     * @return list<array{string, int}>
     */
    public static function commentBodies(string $content): array
    {
        return self::scan($content)->fences->comments;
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
     * Bodies of top-level and item-held CSV and TSV fences, as language, offset and length. The scan always tracks
     * containers: the flat convention of the shared one ends an indented fence at a dedented row.
     *
     * @return list<array{string, int, int}>
     */
    public static function injectedBodies(string $content): array
    {
        $bodies = [];
        foreach ((new self($content, true))->fences->bodies as $start => [$language, $end]) {
            $end ??= strlen($content);
            if ($end > $start) {
                $bodies[] = [$language, $start, $end - $start];
            }
        }

        return $bodies;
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

    private function __construct(private readonly string $content, bool $trackContainers = false)
    {
        $this->fences = new FenceTracker($trackContainers || preg_match('/::: +\|/', $content) === 1);
        $this->text = new LineBlockText($content);
        $offset = 0;
        foreach (explode("\n", $content) as $row => $line) {
            $this->readLine($line, $row, $offset);
            $offset += strlen($line) + 1;
        }
    }

    private function readLine(string $line, int $row, int $offset): void
    {
        if ($this->payload || $this->fences->consume($line, $offset, $this->lineBlock['width'] ?? 0)) {
            $closesMetadata = $this->payload && preg_match('/^---[ \t]*\r?$/', $line) === 1;
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => $this->divs > 0, 'belowId' => false, 'meta' => $closesMetadata, 'opaque' => true, 'continues' => false];
            $this->blankAbove = !$this->payload && trim($line) === '';
            $this->payload = $this->payload && !$closesMetadata;

            return;
        }
        $inside = $this->trackLineBlock($line, $offset);
        if (!$inside && self::opensMetadata($line, $row, $this->blankAbove, $this->pendingAttributes, $this->divs)) {
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => false, 'belowId' => false, 'meta' => true, 'opaque' => false, 'continues' => false];
            $this->headingPrefix = null;
            $this->payload = true;
            $this->open = $this->pendingId = $this->pendingAttributes = false;

            return;
        }
        $bom = $row === 0 && str_starts_with($line, "\xEF\xBB\xBF") ? 3 : 0;
        $this->readBlock(substr($line, $bom), $offset, $inside, $bom);
    }

    private function readBlock(string $line, int $offset, bool $inside, int $bom): void
    {
        preg_match('/^(?:[ \t]*>(?: |(?=\r?$)))*/', $line, $prefix);
        $markers = $prefix[0] ?? '';
        $depth = substr_count($markers, '>');
        $body = substr($line, strlen($markers));
        $item = preg_match('/^[ \t]*' . self::ITEM_OPENER . '/', $body) === 1;
        $continues = $this->continuesParagraph($body, $line, $depth, $item);
        $this->lines[$offset] = ['lazy' => $this->open, 'lineBlock' => $inside, 'inDiv' => $this->divs > 0, 'belowId' => $this->pendingId, 'meta' => false, 'opaque' => false, 'continues' => $continues];
        $this->blankAbove = trim($line) === '';
        if ($continues) {
            // A lazy prefix belongs to the paragraph. It cannot change the owning containers.
            return;
        }
        if ($this->continuesHeading($line, $offset)) {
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
            $owner = $this->itemOwner($line, $depth);
            $this->fences->open($line, null, $owner);
            $this->trackDiv($line, $body, $owner);
            $this->trackParagraph($body, $depth, $item);
            if (!$this->open && preg_match('/^(' . self::CONTAINER_PREFIX . '[ \t]*)((?:#{1,6}|={1,6}) +(?![ \t]*$)[^\n]+)$/', $line, $heading)) {
                $this->headingPrefix = (string)preg_replace('/[^> \t]/', ' ', $heading[1]);
                $this->headingLines[$offset + $bom + strlen($heading[1])] = $heading[2];
            }
        }
    }

    private function continuesParagraph(string $body, string $line, int $depth, bool $item): bool
    {
        if ($this->open && !$this->definitionText && $item && $this->interruptsItem($body, $depth)) {
            $this->open = false;
        }

        return $this->open && ($item || $depth > $this->quotes || $this->outsideQuotedItem($line, $depth));
    }

    /**
     * Exclude paragraph text that resembles a fence behind a marker. Uppercase initials, Roman
     * length, bare dots and task spacing follow C2-B-036, 040, 043 and 046. Definitions require
     * column zero outside containers (C2-B-081), and abbreviations take indented lines (C2-B-084).
     */
    private function invalidPrefix(string $line): bool
    {
        if (!str_contains($line, ':::') && !str_contains($line, '```')) {
            return false;
        }

        if ($this->abbreviation && preg_match('/^[ \t]+/', $line)) {
            return true;
        }

        return preg_match('/^(?:[ \t]*> )*[ \t]*(?:[A-Z]+\. (?! )|[ivxlcdmIVXLCDM]{10,}[.)] |\. +\. |[-*]  +\[[xX ]\] |(?<!^)\[\^)/', $line) === 1;
    }

    private function continuesHeading(string $line, int $offset): bool
    {
        $prefix = $this->headingPrefix;
        if ($prefix === null) {
            return false;
        }
        $this->headingPrefix = null;
        if (!str_starts_with($line, $prefix) || preg_match('/^[ \t]+(\S.*)$/', substr($line, strlen($prefix)), $match) !== 1) {
            return false;
        }
        $rest = $match[1];
        if (preg_match('/^(?:`{3,}|:{3,}|%{3,}|\*{3,}[ \t]*\r?$|\|.*\|[ \t]*\r?$|%%[ \t]*#(?:end)?region\b)/', $rest)) {
            return false;
        }
        if ($this->itemColumn !== null && preg_match('/^' . self::ITEM_OPENER . '/', $rest)) {
            return false;
        }
        $this->headingPrefix = $prefix;
        if (!str_starts_with($rest, '%%')) {
            $this->headingLines[$offset + strlen($line) - strlen($rest)] = $rest;
        }

        return true;
    }

    private function interruptsItem(string $body, int $depth): bool
    {
        if ($this->itemColumn === null || $depth !== $this->itemDepth) {
            return false;
        }

        // C2-B-015 permits siblings of every value but only value one for a nested ordered list.
        return strspn($body, " \t") <= $this->itemColumn
            || preg_match('/^[ \t]*(?:[-*.]|(?:0*1|[aAiI])[.)]) /', $body) === 1;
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
                $this->text->add($offset, $line);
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

    private function trackParagraph(string $body, int $depth, bool $item): void
    {
        if (preg_match('/^[ \t]*%%(?!%)/', $body) === 1) {
            $this->open = $this->open && preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) !== 1;

            return;
        }
        if ($this->definitionIsText($body, $depth)) {
            return;
        }
        $attributeLine = !$this->open && preg_match('/^[ \t]*(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*$/', $body) === 1;
        $this->pendingId = $attributeLine && ($this->pendingId || self::holdsId($body));
        $this->pendingAttributes = $attributeLine && $depth === 0;
        if (trim($body) === '' || preg_match('/^[ \t]*(?:`{3,}(?![^`\n]*`)|' . self::COLON_FENCE . '|%{3,}|\*{3,}[ \t]*$|\|.*\|[ \t]*\r?$)/', $body) === 1) {
            $this->open = false;
            if (trim($body) !== '' && strspn($body, " \t") <= $this->itemColumn) {
                $this->itemColumn = null;
            }
        } elseif (!$this->open) {
            $this->startParagraph($body, $depth, $item);
        }
    }

    private function definitionIsText(string $body, int $depth): bool
    {
        $this->definitionText = ($depth > 0 || $this->divs > 0 || strspn($body, " \t") > 0)
            && preg_match('/^[ \t]*(?:\[[^\]]+\]|\{\$[^}]+\}): /', $body) === 1;
        if ($this->definitionText || ($this->abbreviation && preg_match('/^[ \t]+\S/', $body))) {
            $this->open = true;
            $this->quotes = $depth;

            return true;
        }
        $this->abbreviation = preg_match('/^\*\[[^\]]+\]: /', $body) === 1;

        return false;
    }

    private function startParagraph(string $body, int $depth, bool $item): void
    {
        $text = $item ? (string)preg_replace('/^' . self::CONTAINER_PREFIX . '/', '', $body) : $body;
        $this->open = !self::closedBlock($text);
        $this->quotes = $depth;
        if ($item) {
            $this->itemColumns[] = new ItemColumn($depth, FencePrefix::indentation($body));
        }
        if ($item && (!str_starts_with($text, ':::') || $this->lineBlock !== null)) {
            $this->itemColumn = strspn($body, " \t");
            $this->itemDepth = $depth;
            $this->quotes += substr_count(substr($body, 0, strlen($body) - strlen($text)), '>');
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
            && ($blankAbove || $pendingAttributes)
            && preg_match('/^--- ?[A-Za-z0-9]+[ \t]*\r?$/', $line) === 1;
    }

    private static function holdsId(string $line): bool
    {
        $block = '\{[ \t]*' . self::NON_ID_PART . '(?:[ \t]+' . self::NON_ID_PART . ')*[ \t]*\}';

        return preg_match('/^[ \t]*(?:' . $block . ')+[ \t]*$/', $line) !== 1;
    }

    private static function closedBlock(string $text): bool
    {
        if (preg_match('/^[ \t]*(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*$/', $text) === 1) {
            return true;
        }
        foreach (self::CLOSED_BLOCKS as $shape) {
            if (preg_match($shape, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function codeSpanEnd(string $text, int $from, int $run): ?int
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
