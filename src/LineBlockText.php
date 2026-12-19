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
    private array $offsets = [];

    /**
     * The text lines of the open block, listed once it ends without a bare backtick or dash run among them: such a line
     * means the opener may sit in code or metadata the scan missed, and listing would hide the real closer and what
     * follows it.
     *
     * @var array<int, true>|null
     */
    private ?array $pending = null;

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

    /**
     * The colon run of an open line block that is not listed, or null.
     */
    private ?int $shadow = null;

    private bool $stopped = false;

    /**
     * Reads a line the scan placed in a code, comment or metadata body. A comment does not end a line block
     * (C2-B-123), and no code fence opens inside one, so only a metadata body ends the open block.
     */
    public function opaque(string $line, bool $metadata): void
    {
        if ($metadata) {
            $this->block = $this->pending = null;
            // A payload the scan wrongly took for metadata may hide a comment or code opener.
            if (str_contains($line, '%%%') || str_contains($line, '```')) {
                $this->stop();
            }
        } elseif ($this->block !== null && self::colonRun($line, $this->block[0]) !== null) {
            // The block may end inside a comment run the scan still reads as open.
            $this->stop();
        }
        $this->active = $this->stopped || $this->block !== null || $this->shadow !== null;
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
        if ($unsure || $this->doubtful($line, $stays, $above)) {
            $this->stop();

            return;
        }
        if ($this->block !== null) {
            $this->readBody($line, $offset, $stays);
        }
        if (!$this->stopped && $this->block === null) {
            $this->readOutside($line, $stays, $opens, $above);
        }
    }

    /**
     * Whether `$line` may open a block the scan does not track.
     */
    private function doubtful(string $line, bool $stays, ?string $above): bool
    {
        // The fence tracker misses a fence behind a BOM.
        if ($above === null && str_starts_with($line, "\xEF\xBB\xBF")) {
            return true;
        }
        // Only a bare run at column zero is a comment the fence tracker reads; any marker may hold one, a code span not.
        if (str_contains($line, '%%%') && preg_match('/^[^`]*?%{3,}/', $line) === 1 && preg_match('/^%{3,}[ \t]*\r?$/', $line) !== 1) {
            return true;
        }

        // A `---` line the scan did not take as metadata may still open some (C2-B-232); a listed block holds it as text.
        return preg_match('/^---(?: ?[A-Za-z0-9]+)?[ \t]*\r?$/', $line) === 1 && ($this->block === null || $this->block[0] !== '' || !$stays);
    }

    /**
     * Reads a line outside listed blocks, where an unlisted line block only matters for the colon run that ends it.
     */
    private function readOutside(string $line, bool $stays, bool $opens, ?string $above): void
    {
        // The scan ends a line block on any bare run, even one shorter than the opener's.
        if ($this->shadow !== null && preg_match('/^[^:]*?(:{3,})[ \t]*\r?$/', $line, $run) === 1 && strlen($run[1]) < $this->shadow) {
            $this->stop();

            return;
        }
        // The fence tracker opens no fence in a line block, so one the scan holds that is not listed here may hide code.
        if ($stays && str_contains($line, '```')) {
            $this->stop();

            return;
        }
        if (!$stays) {
            $this->shadow = null;
        }
        if ($opens && preg_match('/^((?:> )*)(:{3,}) +\|/', $line, $opener) === 1 && self::blank($above)) {
            $this->block = [$opener[1], strlen($opener[2])];
            $this->pending = [];
        } elseif ($opens && preg_match('/(:{3,}) +\|/', $line, $opener) === 1) {
            $this->shadow = strlen($opener[1]);
        }
        $this->active = $this->block !== null || $this->shadow !== null;
    }

    private function stop(): void
    {
        $this->stopped = $this->active = true;
        $this->block = $this->shadow = $this->pending = null;
    }

    /**
     * The offsets of the listed text lines, the open block's included.
     *
     * @return array<int, true>
     */
    public function offsets(): array
    {
        return $this->pending === null || $this->pending === [] ? $this->offsets : $this->offsets + $this->pending;
    }

    private function end(): void
    {
        foreach ($this->pending ?? [] as $offset => $true) {
            $this->offsets[$offset] = $true;
        }
        $this->block = $this->pending = null;
    }

    private function readBody(string $line, int $offset, bool $stays): void
    {
        [$marks, $run] = $this->block ?? ['', 0];
        $colons = self::colonRun($line, $marks);
        if ($colons !== null) {
            // The scan closes on any bare run; a shorter or indented one leaves its view of the block in doubt.
            if ($colons[0] === '' && strlen($colons[1]) >= $run) {
                $this->end();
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
            $this->shadow = $stays ? $run : null;
            $this->end();
        } elseif (preg_match('/^[ \t]*(?:`{3,}|---)[ \t]*\r?$/', $rest) === 1) {
            $this->pending = null;
        } elseif (trim($rest) !== '' && $this->pending !== null) {
            $this->pending[$offset] = true;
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
