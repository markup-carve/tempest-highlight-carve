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
    private const ITEM_OPENER = '(?![A-Z]\. (?! ))(?:[-*](?:[ \t]+\[[ xX]\])?|\d{1,9}[.)]|\.|[A-Za-z][.)]|(?:(?=[ivxlcdm]{2})m{0,3}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3})|(?=[IVXLCDM]{2})M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3}))[.)]|\[\^[^\]\n]+\]:) [ \t]*+';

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
        preg_match_all('/^' . self::CONTAINER_PREFIX . '(?<opener>[ \t]*' . $opener . '[^\n]*)$/m', $content, $candidates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $states = self::states($content);
        $bodyText = self::scan($content)->lineBlockText;
        $openers = [];
        foreach ($candidates as $candidate) {
            [$text, $offset] = $candidate['opener'];
            $state = $states[$candidate[0][1]] ?? null;
            // A new quote or item marker below paragraph text is a lazy line of that paragraph (C2-B-024).
            if ($state === null || $state['continues']) {
                continue;
            }
            // A line-block body line is text (C2-B-196); only its closer is a delimiter.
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
    public const COLON_FENCE = ':{3,}(?=[-0-9A-Za-z_ \t]|$)';

    /**
     * The container markers a block line may stand behind.
     *
     * @var string
     */
    public const LINE_PREFIX = '[ \t]*(?:>[ \t]?|(?:[-*+]|\d+[.)]|:|\[\^[^\]\n]+\]:)[ \t]+)*';

    /**
     * Block shapes that never open a paragraph, so the line below them is no lazy line.
     *
     * @var list<string>
     */
    private const CLOSED_BLOCKS = [
        '/^[ \t]*(?:#{1,6}|={1,6})[ \t]/',
        '/^[ \t]*\*{3,}[ \t]*$/',
        '/^[ \t]*\{\{[ \t][^}\n]*[ \t]\}\}[ \t]*$/',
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

    /**
     * Offsets of the line-block body lines, which are text (C2-B-196). Only lines that repeat the opener's own
     * container marks are listed; a line the flat scan cannot place keeps its fence color.
     *
     * @var array<int, true>
     */
    private array $lineBlockText = [];

    /**
     * The marks that the body lines of the open line block repeat, as `textShape()` returns them, or null once its
     * closer has passed.
     *
     * @var array{quotes: array<int, int>, indent: int, run: int}|null
     */
    private ?array $textShape = null;

    private bool $shapeClosed = false;

    /**
     * The quote depth and percent run of an open `%%%` comment block that the fence tracker does not read (one
     * behind container marks or with text after the run), or null.
     *
     * @var array{int, int}|null
     */
    private ?array $comment = null;

    /**
     * Whether a paragraph was open above this line, below which an opener shape can be a lazy line.
     */
    private bool $openAbove = false;

    private bool $bodyAbove = false;

    /**
     * Whether the line above was definition-, footnote- or snippet-shaped text behind container marks or in a div,
     * which is a paragraph there (C2-B-081) though the scan reads it as a closed block.
     */
    private bool $definitionAbove = false;

    private bool $paragraphAbove = false;

    /**
     * Whether the line above was line-block or definition-shaped text, below which any opener shape can be lazy.
     */
    private bool $textAbove = false;

    private bool $abbreviation = false;

    private FenceTracker $fences;

    private bool $open = false;

    private ?int $itemColumn = null;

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

    private bool $payload = false;

    /**
     * @var array{depth: int, indent: int, counted: int}|null
     */
    private ?array $lineBlock = null;

    /**
     * A line-block opener, `::: |` behind optional container markers (C2-B-196): the quote depth it stands at and the
     * column its body lines keep, or null.
     *
     * @return array{depth: int, indent: int}|null
     */
    public static function lineBlockOpener(string $line): ?array
    {
        if (preg_match('/^(?<prefix>' . self::CONTAINER_PREFIX . ')(?<indent>[ \t]*):{3,} +\|/', $line, $match) !== 1) {
            return null;
        }
        $quotes = (string)preg_replace('/^(?:[ \t]*>[ \t]?)*/', '', $match['prefix']);

        return ['depth' => substr_count($match['prefix'], '>') - substr_count($quotes, '>'), 'indent' => strlen($quotes . $match['indent'])];
    }

    /**
     * How `$line` relates to an open line block: `close` for its closer, `exit` where the quote or item that holds
     * it has ended, so the line is outside it, and `stay` for a body line, which is text. A dedented line ends an item
     * below a blank line or where it opens a block; other text directly below a body line is a lazy line (C2-B-024,
     * C2-B-026).
     */
    public static function lineBlockLine(string $line, int $depth, int $indent, bool $blankAbove): string
    {
        $rest = self::insideQuotes($line, $depth);
        if ($rest === null) {
            return 'exit';
        }
        if (trim($rest) === '') {
            return 'stay';
        }
        if (strspn($rest, " \t") < $indent && ($blankAbove || self::closedBlock($rest))) {
            return 'exit';
        }

        return preg_match('/^[ \t]*:{3,}[ \t]*\r?$/', $rest) === 1 ? 'close' : 'stay';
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
        $offset = 0;
        foreach (explode("\n", $content) as $row => $line) {
            $this->readLine($line, $row, $offset);
            $offset += strlen($line) + 1;
        }
    }

    private function readLine(string $line, int $row, int $offset): void
    {
        $this->openAbove = $this->open;
        $this->paragraphAbove = $this->open || $this->definitionAbove;
        $this->textAbove = $this->bodyAbove || $this->definitionAbove;
        $this->definitionAbove = ($this->definitionAbove || str_contains($line, ']:') || str_contains($line, '}:')) && $this->definitionText($line);
        $this->bodyAbove = false;
        if ($this->payload || $this->fences->consume($line, $offset)) {
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => $this->divs > 0, 'belowId' => false, 'meta' => false, 'opaque' => true, 'continues' => false];
            $this->blankAbove = !$this->payload && trim($line) === '';
            $this->payload = $this->payload && preg_match('/^---[ \t]*\r?$/', $line) !== 1;

            return;
        }
        if (self::opensMetadata($line, $row, $this->blankAbove, $this->pendingAttributes, $this->divs)) {
            $this->lines[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => false, 'belowId' => false, 'meta' => true, 'opaque' => false, 'continues' => false];
            $this->headingPrefix = null;
            $this->payload = true;
            $this->open = $this->pendingId = $this->pendingAttributes = false;

            return;
        }
        if (str_contains($line, '%%%')) {
            $this->trackComment($line);
        }
        $this->readBlock($line, $offset);
    }

    private function readBlock(string $line, int $offset): void
    {
        preg_match('/^(?:[ \t]*>(?: |(?=\r?$)))*/', $line, $prefix);
        $markers = $prefix[0] ?? '';
        $depth = substr_count($markers, '>');
        $body = substr($line, strlen($markers));
        $item = preg_match('/^[ \t]*' . self::ITEM_OPENER . '/', $body) === 1;
        $inside = $this->trackLineBlock($line, $offset);
        if ($this->open && $item && $this->interruptsItem($body, $depth)) {
            $this->open = false;
        }
        $newQuote = $depth > $this->quotes || $this->outsideQuotedItem($line, $depth);
        $continues = $this->open && ($newQuote || $item);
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
        $this->fences->open($line, $inside);
        if (!$inside) {
            $this->trackDiv($line, $body);
            $this->trackParagraph($body, $depth, $item);
            if (!$this->open && preg_match('/^(' . self::CONTAINER_PREFIX . '[ \t]*)((?:#{1,6}|={1,6}) +(?![ \t]*$)[^\n]+)$/', $line, $heading)) {
                $this->headingPrefix = (string)preg_replace('/[^> \t]/', ' ', $heading[1]);
                $this->headingLines[$offset + strlen($heading[1])] = $heading[2];
            }
        }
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
        $role = self::lineBlockLine($line, $block['depth'], $block['indent'], $this->blankBody);
        $this->blankBody = trim(self::insideQuotes($line, $block['depth']) ?? '') === '';
        $this->markText($line, $offset, $role === 'stay');
        $this->bodyAbove = $role === 'stay' && !$this->blankBody;
        if ($role !== 'stay') {
            $this->divs = max(0, $this->divs - $block['counted']);
            $this->lineBlock = null;
        }

        return $role !== 'exit';
    }

    /**
     * Lists `$line` as line-block text where it repeats every mark of the opener, each at least as far right, and
     * keeps the body column; a bare colon run there is the closer and ends the listing.
     */
    private function markText(string $line, int $offset, bool $stays): void
    {
        $shape = $this->textShape;
        // A comment block in a line block stays a comment (C2-B-123); a colon run in it closes nothing.
        if ($stays && ($this->comment !== null || preg_match('/^' . self::CONTAINER_PREFIX . '[ \t]*%{3,}/', $line) === 1)) {
            // Which lines the comment holds is beyond this scan, so later lines keep their fence color.
            $this->textShape = null;
            $this->shapeClosed = false;

            return;
        }
        if ($shape === null) {
            // The scan may miss a closer the marks show; a new opener after it starts a new block.
            if ($stays && $this->shapeClosed && self::lineBlockOpener($line) !== null) {
                $this->textShape = self::textShape($line);
            }
            // Below other text the opener shape is a lazy paragraph line.
            $this->shapeClosed = $this->shapeClosed && preg_match('/^[ \t>]*\r?$/', $line) === 1;

            return;
        }
        $rest = self::insideShape($line, $shape['quotes']);
        if ($rest !== null && trim($rest) === '') {
            return;
        }
        $this->shapeClosed = $stays && $rest !== null && preg_match('/^[ \t]*(:{3,})[ \t]*\r?$/', $rest, $run) === 1 && strlen($run[1]) >= $shape['run'];
        // A line that drops a mark or the body column may end its container; later lines keep their fence color.
        if (!$stays || $this->shapeClosed || $rest === null || strspn($rest, " \t") < $shape['indent']) {
            $this->textShape = null;
        } else {
            $this->lineBlockText[$offset] = true;
        }
    }

    /**
     * `$line` behind the quote marks of a line-block opener, each at least at its column, or null where one is
     * missing. A tab moves to the next tab stop, which a byte count cannot follow, so it counts as missing.
     *
     * @param string $line
     * @param array<int, int> $quotes
     */
    private static function insideShape(string $line, array $quotes): ?string
    {
        if (preg_match('/^[ \t>]*\t/', $line) === 1) {
            return null;
        }
        foreach ($quotes as $column) {
            if (strspn($line, " \t") < $column || preg_match('/^[ \t]*>(?: |(?=\r?$))/', $line, $quote) !== 1) {
                return null;
            }
            $line = substr($line, strlen($quote[0]));
        }

        return $line;
    }

    /**
     * The container marks of a line-block opener line: per quote mark, the column it stands at behind the marks and
     * item markers before it, and the column of the body behind the last mark.
     *
     * @return array{quotes: array<int, int>, indent: int, run: int}|null
     */
    private static function textShape(string $line): ?array
    {
        preg_match('/^' . self::CONTAINER_PREFIX . '[ \t]*/', $line, $prefix);
        if (str_contains($prefix[0] ?? '', "\t")) {
            return null;
        }
        preg_match_all('/\G(?:(?<quote>[ \t]*>[ \t]?)|[ \t]*+' . self::ITEM_OPENER . ')/', $prefix[0] ?? '', $tokens, PREG_SET_ORDER);
        $quotes = [];
        $column = 0;
        $width = 0;
        $item = null;
        foreach ($tokens as $token) {
            if (($token['quote'] ?? '') !== '') {
                $quotes[] = $width + strspn($token[0], " \t");
                $column = $width = 0;
                $item = null;
            } elseif (self::uncertainItem($token[0], $item)) {
                return null;
            } else {
                // A task item's body column is that of its list marker, not behind the box; a marker after it keeps
                // its own column.
                $width = $column + (str_contains($token[0], '[') ? strspn($token[0], " \t") + 2 : strlen($token[0]));
                $column += strlen($token[0]);
                $item = trim($token[0]);
            }
        }
        $consumed = strlen(implode('', array_column($tokens, 0)));

        preg_match('/:{3,}/', substr($line, strlen($prefix[0] ?? '')), $run);

        return ['quotes' => $quotes, 'indent' => $width + strlen($prefix[0] ?? '') - $consumed, 'run' => strlen($run[0] ?? ':::')];
    }

    /**
     * Item markers the scan may misread: a footnote label, which defines a footnote only outside containers
     * (C2-B-081), a task box not behind one space (C2-B-046), an uppercase Roman numeral with a dot and one space
     * (C2-B-040) or one over nine letters (C2-B-036), and an auto-number marker next to another item marker, which is paragraph text (C2-B-043).
     */
    private static function uncertainItem(string $token, ?string $previous): bool
    {
        if (str_contains($token, '[') && preg_match('/^[ \t]*[-*] \[[ xX]\] /', $token) !== 1) {
            return true;
        }
        // An uppercase Roman numeral with a dot needs two spaces (C2-B-040); one has at most nine letters (C2-B-036).
        if (preg_match('/^[ \t]*(?:[IVXLCDM]+\. (?! )|[ivxlcdmIVXLCDM]{10,}[.)])/', $token) === 1) {
            return true;
        }

        return $previous !== null && ($previous === '.' || trim($token) === '.');
    }

    /**
     * Whether `$line` is definition-shaped paragraph text: behind container marks, indented or in a div, where no
     * definition opens (C2-B-081), or an abbreviation definition and its indented continuation (C2-B-084).
     */
    private function definitionText(string $line): bool
    {
        if ($this->definitionAbove && trim($line) !== '' && strspn($line, " \t") > 0) {
            return $this->abbreviation;
        }
        $this->abbreviation = preg_match('/^\*\[[^\]\n]+\]:[ \t]/', $line) === 1;
        if ($this->abbreviation) {
            return true;
        }
        $definition = '/^[ \t]*+(?:\*?\[[^\]\n]+\]:[ \t]|\{\$[A-Za-z0-9_][^}\n]*\}(?:\{[^}\n]*\})*: \S)/';
        $rest = $line;
        // Marks are taken one at a time, so a label that an item marker could also match is still seen.
        while (preg_match($definition, $rest) !== 1) {
            if (preg_match('/^[ \t]*+(?:>[ \t]?+|' . self::ITEM_OPENER . ')/', $rest, $mark) !== 1) {
                return false;
            }
            $rest = substr($rest, strlen($mark[0]));
        }

        return $rest !== ltrim($line) || $this->divs > 0;
    }

    /**
     * Whether `$line` adds a quote mark or an item marker to the open paragraph's containers, so that it can be a lazy
     * line of that paragraph (C2-B-024). `$anyItem` counts every item marker, for callers that must not guess which
     * markers a div holds.
     */
    private function entersContainer(string $line, bool $anyItem): bool
    {
        preg_match('/^(?:[ \t]*>(?: |(?=\r?$)))*/', $line, $marks);
        $quotes = $marks[0] ?? '';
        $depth = substr_count($quotes, '>');
        $body = substr($line, strlen($quotes));
        if (preg_match('/^[ \t]*' . self::ITEM_OPENER . '/', $body) === 1) {
            // A sibling or outer item interrupts the paragraph instead, though not inside a div (C2-B-235).
            return $anyItem || !$this->interruptsItem($body, $depth);
        }

        return $depth > $this->quotes;
    }

    private function trackComment(string $line): void
    {
        // A quote or list marker below paragraph text is a lazy line of it, which opens no comment (C2-B-024).
        if ($this->paragraphAbove && $this->entersContainer($line, false)) {
            return;
        }
        if (preg_match('/^(?<marks>' . self::CONTAINER_PREFIX . ')[ \t]*(?<run>%{3,})(?<text>[^\n]*)$/', $line, $match) !== 1) {
            return;
        }
        $depth = substr_count($match['marks'], '>');
        $bare = trim($match['text']) === '';
        // In a line block, a run behind marks the block does not have is text (C2-B-196).
        $block = $this->lineBlock;
        $extra = $block !== null && ($depth > $block['depth'] || preg_match('/' . self::ITEM_OPENER . '/', $match['marks']) === 1);
        if ($extra && self::lineBlockLine($line, $block['depth'], $block['indent'], $this->blankBody) === 'stay') {
            return;
        }
        if ($this->comment === null) {
            // A bare unquoted run is the fence tracker's (opaque) comment.
            $this->comment = $bare && trim($match['marks']) === '' ? null : [$depth, strlen($match['run'])];
        } elseif ($bare && preg_match('/^(?:[ \t]*>[ \t]?)*[ \t]*$/', $match['marks']) === 1 && str_contains($match['marks'], '>') && $depth <= $this->comment[0] && strlen($match['run']) >= $this->comment[1]) {
            // A closer may stand at any indent and drop enclosing quote marks, but add none (C2-B-109). A bare
            // unquoted run is left to the fence tracker, which opens a comment there; the guard then stays on.
            $this->comment = null;
        }
    }

    private function trackDiv(string $line, string $body): void
    {
        $counted = 0;
        if (preg_match('/^[ \t]*:{3,}[ \t]*$/', $body) === 1) {
            $this->divs = max(0, $this->divs - 1);
        } elseif (preg_match('/^[ \t]*' . self::COLON_FENCE . '[ \t]*\S/', $body) === 1) {
            $this->divs++;
            $counted = 1;
        }
        $opener = self::lineBlockOpener($line);
        if ($opener !== null) {
            // An opener on a line that left a code fence by its indent alone may still be code.
            // So may one in a quoted comment, or one below paragraph text, which can be a lazy line (C2-B-235).
            $below = $this->textAbove || ($this->openAbove && $this->entersContainer($line, true));
            $unsure = $this->fences->released() || $this->comment !== null || $below;
            $this->textShape = $unsure ? null : self::textShape($line);
            $this->shapeClosed = false;
            $this->lineBlock = $opener + ['counted' => $counted];
            $this->blankBody = false;
        }
    }

    private function trackParagraph(string $body, int $depth, bool $item): void
    {
        if (preg_match('/^[ \t]*%%(?!%)/', $body) === 1) {
            $this->open = $this->open && preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) !== 1;

            return;
        }
        $attributeLine = !$this->open && preg_match('/^[ \t]*(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*$/', $body) === 1;
        $this->pendingId = $attributeLine && ($this->pendingId || self::holdsId($body));
        $this->pendingAttributes = $attributeLine && $depth === 0;
        if (trim($body) === '' || preg_match('/^[ \t]*(?:`{3,}(?![^`\n]*`)|' . self::COLON_FENCE . '|%{3,}|\*{3,}[ \t]*$|\|.*\|[ \t]*\r?$)/', $body) === 1) {
            $this->open = false;
        } elseif (!$this->open) {
            $text = $item ? (string)preg_replace('/^' . self::CONTAINER_PREFIX . '/', '', $body) : $body;
            $this->open = !self::closedBlock($text);
            $this->quotes = $depth;
            if ($item) {
                $this->itemColumn = strspn($body, " \t");
                $this->itemDepth = $depth;
                $this->quotes += substr_count(substr($body, 0, strlen($body) - strlen($text)), '>');
            } elseif ($depth < $this->itemDepth || ($depth === $this->itemDepth && strspn($body, " \t") <= $this->itemColumn)) {
                $this->itemColumn = null;
            }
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
