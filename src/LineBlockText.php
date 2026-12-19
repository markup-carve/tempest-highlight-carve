<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The body lines of line blocks (C2-B-196), which are text, for the patterns that would paint an opener shape there.
 *
 * Only blocks whose place the flat line scan cannot misjudge are listed: the opener stands at column zero behind
 * plain `> ` marks with a blank line or the document start above, and each body line repeats the opener's marks
 * exactly. Once the scan has guessed where a code fence ends, or met a comment run it does not track (one behind
 * container marks, indented, or with text after it), nothing more is listed. Lines of any other block keep the
 * fence color they had before.
 */
final class LineBlockText
{
    /**
     * @var array<int, true>
     */
    public private(set) array $offsets = [];

    /**
     * Whether a block is open or the listing has stopped, so that every line needs reading.
     */
    public private(set) bool $active = false;

    /**
     * The quote marks of the open block and the length of its colon run, or null.
     *
     * @var array{string, int}|null
     */
    private ?array $block = null;

    private bool $stopped = false;

    /**
     * Reads a line the scan placed in a code, comment or metadata body. A comment does not end a line block
     * (C2-B-123), and no code fence opens inside one, so only a metadata body ends the open block.
     */
    public function opaque(string $line, bool $metadata): void
    {
        if ($metadata) {
            $this->block = null;
        } elseif ($this->block !== null && self::colonRun($line, $this->block[0]) !== null) {
            // The block may end inside a comment run the scan still reads as open.
            $this->stop();
        }
        $this->active = $this->stopped || $this->block !== null;
    }

    /**
     * Reads a line outside opaque bodies; the caller may skip a line without a percent run while nothing is `active`
     * and the line opened no block. `$stays` tells whether the scan keeps the line in an open line block, `$opens`
     * whether it opened one, `$unsure` whether the scan ever guessed where a code fence ends, and `$above` is the
     * line above, or null at the document start.
     */
    public function read(string $line, int $offset, bool $stays, bool $opens, bool $unsure, ?string $above): void
    {
        if ($this->stopped) {
            return;
        }
        // Only a bare run at column zero is a comment the fence tracker reads; the fence tracker misses a fence behind a BOM.
        // A `---` line the scan did not take as metadata may still open some (C2-B-232).
        if ($unsure || str_starts_with($line, '---') || ($above === null && str_starts_with($line, "\xEF\xBB\xBF")) || (str_contains($line, '%%%') && preg_match('/^%{3,}[ \t]*\r?$/', $line) !== 1)) {
            $this->stop();

            return;
        }
        if ($this->block !== null) {
            $this->readBody($line, $offset, $stays);
        }
        if ($this->stopped) {
            return;
        }
        // The fence tracker opens no fence in a line block, so one the scan holds that is not listed here may hide code.
        if ($this->block === null && $stays && str_contains($line, '```')) {
            $this->stop();

            return;
        }
        if ($this->block === null && $opens && self::blank($above) && preg_match('/^((?:> )*)(:{3,}) +\|/', $line, $opener) === 1) {
            $this->block = [$opener[1], strlen($opener[2])];
        }
        $this->active = $this->block !== null;
    }

    private function stop(): void
    {
        $this->stopped = $this->active = true;
        $this->block = null;
    }

    private function readBody(string $line, int $offset, bool $stays): void
    {
        [$marks, $run] = $this->block ?? ['', 0];
        $colons = self::colonRun($line, $marks);
        if ($colons !== null) {
            // The scan closes on any bare run; a shorter or indented one leaves its view of the block in doubt.
            if ($colons[0] === '' && strlen($colons[1]) >= $run) {
                $this->block = null;
            } else {
                $this->stop();
            }

            return;
        }
        $rest = str_starts_with($line, $marks) ? substr($line, strlen($marks)) : null;
        if ($rest === null && rtrim($line) === rtrim($marks)) {
            $rest = '';
        }
        if (!$stays || $rest === null) {
            $this->block = null;
        } elseif (trim($rest) !== '') {
            $this->offsets[$offset] = true;
        }
    }

    /**
     * The indent and the colons of a bare colon run behind `$marks`, or null.
     *
     * @return array{string, string}|null
     */
    private static function colonRun(string $line, string $marks): ?array
    {
        if (!str_starts_with($line, $marks) || preg_match('/^([ \t]*)(:{3,})[ \t]*\r?$/', substr($line, strlen($marks)), $match) !== 1) {
            return null;
        }

        return [$match[1], $match[2]];
    }

    /**
     * Whether `$line` is blank or holds only quote marks; a glued `>>` is text.
     */
    private static function blank(?string $line): bool
    {
        return $line === null || preg_match('/^(?:>(?: |\r?$))*[ \t]*\r?$/', $line) === 1;
    }
}
