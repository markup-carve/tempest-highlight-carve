<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use MarkupCarve\TempestHighlight\Patterns\CarveCodeBodyPattern;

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
     * The opener lines in `$content` that the pattern `$line` matches, each as its head, the line up to the attribute
     * blocks that apply, and those blocks, with their offsets. Lines of code, comment and metadata bodies keep no
     * attribute blocks.
     *
     * @return array<int, array{head: array{string, int}, attributes: array{string, int}|null}>
     */
    public static function openers(string $content, string $line): array
    {
        preg_match_all($line, $content, $candidates, PREG_OFFSET_CAPTURE);
        $states = self::states($content);
        // The code-body pattern tracks fences per container and column, which the flat states do not.
        if (self::$inert === null || self::$inert[0] !== $content) {
            self::$inert = [$content, (new CarveCodeBodyPattern())->inertLines($content)];
        }
        $inert = self::$inert[1];
        $openers = [];
        foreach ($candidates[0] as [$text, $offset]) {
            $run = isset($inert[$offset]) || ($states[$offset]['payload'] ?? true) ? null : self::openerAttributeStart($text);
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
     * The list, description and footnote markers that open an item line.
     *
     * @var string
     */
    private const ITEM_MARKER = '/^[ \t]*(?:[-*+]|\d+[.)]|:|\[\^[^\]\n]+\]:)[ \t]+/';

    /**
     * Block shapes that never open a paragraph, so the line below them is no lazy line.
     *
     * @var list<string>
     */
    private const CLOSED_BLOCKS = [
        '/^[ \t]*(?:#{1,6}|={1,6})[ \t]/',
        '/^[ \t]*\*{3,}[ \t]*$/',
        '/^[ \t]*\{\{[ \t][^}\n]*[ \t]\}\}[ \t]*$/',
        '/^[ \t]*(?:`{3,}|' . self::COLON_FENCE . '|%{3,})/',
        '/^[ \t]*\|/',
        '/^[ \t]*\*?\[(?!\^)[^\]\n]+\]:[ \t]/',
        '/^[ \t]*::[A-Za-z_][A-Za-z0-9_-]*\[[^\n]*\](?:\{[^}\n]*\})*[ \t]*$/',
        '/^\{\$[A-Za-z0-9_][^}\n]*\}(?:\{[^}\n]*\})*: \S/',
    ];

    /**
     * The last document read by `states()` and its result.
     *
     * @var array{string, array<int, array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, payload: bool}>}|null
     */
    private static ?array $cache = null;

    /**
     * The last document read by `openers()` and its inert line starts.
     *
     * @var array{string, array<int, true>}|null
     */
    private static ?array $inert = null;

    /**
     * For each line, keyed by the offset where it starts: whether it would be a lazy line of an open paragraph
     * (C2-B-024, C2-B-239), whether it stands in the body of a line block (`::: |`), whose lines are text, whether it
     * stands in a div, whether a run of attribute lines with an id stands directly above it, and whether it opens a
     * metadata block (C2-B-161, C2-B-232, C2-B-233), and whether it is part of an opaque body: a code fence, comment
     * block or metadata payload, its closer included, and whether that body is a metadata payload. One pass over the
     * document; the result of the last document is kept for the next pattern.
     *
     * @return array<int, array{lazy: bool, lineBlock: bool, inDiv: bool, belowId: bool, meta: bool, opaque: bool, payload: bool}>
     */
    public static function states(string $content): array
    {
        if (self::$cache !== null && self::$cache[0] === $content) {
            return self::$cache[1];
        }
        $states = [];
        $open = $openInItem = $lineBlock = $pendingId = $pendingAttributes = false;
        $quotes = $offset = $divs = $row = 0;
        $blankAbove = true;
        $fence = null;
        foreach (explode("\n", $content) as $line) {
            $depth = strspn(str_replace([' ', "\t"], '', $line), '>');
            $body = (string)preg_replace('/^[ \t]*(?:>[ \t]?)*/', '', $line);
            // A code fence, comment block or metadata body is opaque: no line in it changes the state.
            if ($fence !== null) {
                $states[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => $divs > 0, 'belowId' => false, 'meta' => false, 'opaque' => true, 'payload' => $fence === '---'];
                if ($fence === '---' ? preg_match('/^---[ \t]*\r?$/', $line) === 1 : preg_match('/^[ \t]*(`{3,}|%{3,})[ \t]*$/', $body, $close) === 1 && $close[1][0] === $fence[0] && strlen($close[1]) >= strlen($fence)) {
                    $fence = null;
                    $blankAbove = false;
                }
                $offset += strlen($line) + 1;
                $row++;

                continue;
            }
            if (self::opensMetadata($line, $row, $blankAbove, $pendingAttributes, $divs)) {
                $states[$offset] = ['lazy' => false, 'lineBlock' => false, 'inDiv' => false, 'belowId' => false, 'meta' => true, 'opaque' => false, 'payload' => false];
                $fence = '---';
                $open = $pendingId = $pendingAttributes = false;
                $offset += strlen($line) + 1;
                $row++;

                continue;
            }
            $isItem = preg_match(self::ITEM_MARKER, $body) === 1;
            // A new quote mark, or a sibling item below an item's paragraph, starts a block.
            if ($depth > $quotes || ($open && $openInItem && $isItem)) {
                $open = false;
            }
            $states[$offset] = ['lazy' => $open, 'lineBlock' => $lineBlock, 'inDiv' => $divs > 0, 'belowId' => $pendingId, 'meta' => false, 'opaque' => false, 'payload' => false];
            if (preg_match('/^[ \t]*:{3,}[ \t]+\|/', $body) === 1) {
                $lineBlock = true;
            } elseif ($lineBlock && preg_match('/^[ \t]*:{3,}[ \t]*$/', $body) === 1) {
                $lineBlock = false;
            }
            if (preg_match('/^[ \t]*:{3,}[ \t]*$/', $body) === 1) {
                $divs = max(0, $divs - 1);
            } elseif (preg_match('/^[ \t]*' . self::COLON_FENCE . '[ \t]*\S/', $body) === 1) {
                $divs++;
            }
            // A run of attribute lines carries its id down; a comment line inside the run keeps it.
            $attributeLine = !$open && preg_match('/^[ \t]*(?:' . self::ATTRIBUTE_BLOCK . ')+[ \t]*$/', $body) === 1;
            if (preg_match('/^[ \t]*%%(?!%)/', $body) !== 1) {
                $pendingId = $attributeLine && ($pendingId || self::holdsId($body));
                $pendingAttributes = $attributeLine && $depth === 0 && !$isItem;
            }
            $blankAbove = trim($line) === '';
            if (preg_match('/^[ \t]*(`{3,}|%{3,})/', $body, $opener) === 1) {
                $fence = $opener[1];
            }
            if (preg_match('/^[ \t]*%%(?!%)/', $body) === 1) {
                $open = $open && preg_match('/^[ \t]*%%[ \t]*#(?:end)?region\b/', $body) !== 1;
            } elseif (trim($body) === '' || preg_match('/^[ \t]*(?:`{3,}|' . self::COLON_FENCE . '|%{3,})/', $body) === 1) {
                $open = false;
            } elseif ($open && preg_match('/^[ \t]*(?:\*{3,}[ \t]*$|\|)/', $body) === 1) {
                // A thematic break and a table row interrupt a paragraph (data/interrupters.json, rows e and f).
                $open = false;
            } elseif (!$open) {
                $text = $isItem ? (string)preg_replace(self::ITEM_MARKER, '', $body) : $body;
                $open = !self::closedBlock($text);
                $openInItem = $isItem;
            }
            $quotes = $depth;
            $offset += strlen($line) + 1;
            $row++;
        }
        self::$cache = [$content, $states];

        return $states;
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
