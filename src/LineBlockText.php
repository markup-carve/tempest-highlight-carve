<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The body lines of line blocks (C2-B-196), which are text, for the patterns that would paint an opener shape there.
 *
 * Only blocks whose place the flat line scan cannot misjudge are listed: the opener stands at column zero behind
 * plain `> ` marks with a blank line or the document start above, no code fence released by indent alone and no
 * comment the fence tracker does not read is open, and each body line repeats the opener's marks exactly. Lines of
 * any other block keep the fence color they had before.
 */
final class LineBlockText
{
    /**
     * @var array<int, true>
     */
    public private(set) array $offsets = [];

    /**
     * The quote marks of the open block and the length of its colon run, or null.
     *
     * @var array{string, int}|null
     */
    private ?array $block = null;

    /**
     * The quote depth and percent run of an open `%%%` comment block the fence tracker does not read, or null.
     *
     * @var array{int, int}|null
     */
    private ?array $comment = null;

    /**
     * Whether a line outside opaque bodies needs reading: one that opened a line block, any line while a block or a
     * comment is open, and a line with a percent run.
     */
    public function wants(string $line, bool $opens): bool
    {
        return $opens || $this->block !== null || $this->comment !== null || str_contains($line, '%%%');
    }

    /**
     * Reads a line the scan placed in a code, comment or metadata body.
     */
    public function opaque(): void
    {
        $this->block = null;
    }

    /**
     * Reads a line outside opaque bodies that `wants()` asks for. `$stays` tells whether the scan keeps it in an
     * open line block, `$opens` whether it opened one, `$unsure` whether a code fence it released by indent alone may
     * still hold it, and `$above` is the line above, or null at the document start.
     */
    public function read(string $line, int $offset, bool $stays, bool $opens, bool $unsure, ?string $above): void
    {
        $this->trackComment($line);
        if ($this->block !== null) {
            $this->readBody($line, $offset, $stays);
        } elseif (
            $opens && self::blank($above) && !$unsure && $this->comment === null
            && preg_match('/^((?:> )*)(:{3,}) +\|/', $line, $opener) === 1
        ) {
            $this->block = [$opener[1], strlen($opener[2])];
        }
    }

    /**
     * Whether `$line` is blank or holds only quote marks; a glued `>>` is text.
     */
    private static function blank(?string $line): bool
    {
        return $line === null || preg_match('/^(?:>(?: |\r?$))*[ \t]*\r?$/', $line) === 1;
    }

    private function readBody(string $line, int $offset, bool $stays): void
    {
        [$marks, $run] = $this->block ?? ['', 0];
        $rest = str_starts_with($line, $marks) ? substr($line, strlen($marks)) : null;
        if ($rest === null && rtrim($line) === rtrim($marks)) {
            $rest = '';
        }
        // A comment in a line block stays a comment (C2-B-123); which lines it holds is beyond this scan.
        if (!$stays || $rest === null || $this->comment !== null || preg_match('/^[ \t]*%{3,}/', $rest) === 1) {
            $this->block = null;

            return;
        }
        if (preg_match('/^(:{3,})[ \t]*\r?$/', $rest, $closer) === 1 && strlen($closer[1]) >= $run) {
            $this->block = null;
        } elseif (trim($rest) !== '') {
            $this->offsets[$offset] = true;
        }
    }

    private function trackComment(string $line): void
    {
        if ($this->comment === null && !str_contains($line, '%%%')) {
            return;
        }
        if ($this->comment !== null && $this->comment[0] > 0 && LineShape::insideQuotes($line, $this->comment[0]) === null) {
            // A quote that ended, also at a blank line without its marks (C2-B-032), ended its comment.
            $this->comment = null;
        }
        if (!str_contains($line, '%%%') || preg_match('/^(?<marks>(?:[ \t]*>[ \t]?)*)[ \t]*(?<run>%{3,})(?<text>[^\n]*)$/', $line, $match) !== 1) {
            return;
        }
        $depth = substr_count($match['marks'], '>');
        $bare = trim($match['text']) === '';
        if ($this->comment === null) {
            // A bare unquoted run is the fence tracker's comment, which the scan keeps opaque.
            $this->comment = $bare && $depth === 0 ? null : [$depth, strlen($match['run'])];
        } elseif ($bare && $depth > 0 && $depth <= $this->comment[0] && strlen($match['run']) >= $this->comment[1]) {
            // A closer may drop enclosing quote marks but add none (C2-B-109). A bare unquoted run is left to the
            // fence tracker, which opens a comment there, so the guard stays on.
            $this->comment = null;
        }
    }
}
