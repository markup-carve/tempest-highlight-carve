<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

final class FenceTracker
{
    /**
     * Info strings whose body `DelimitedFenceInjection` highlights instead.
     */
    private const string INJECTED = '/^(?:csv|tsv)[ \t]*\r?$/';

    private const string COMMENT_FENCE = '/^[ \t]*(%{3,})[ \t]*\r?$/';

    /**
     * @var list<array{string, int}>
     */
    public private(set) array $matches = [];

    /**
     * @var array<int, true>
     */
    public private(set) array $inert = [];

    /**
     * Per quote depth, the backtick count of a code fence released by an indent alone, a guess the scan cannot
     * confirm, until a backtick line that could close it passes.
     *
     * @var array<int, int>
     */
    private array $released = [];

    private ?string $fence = null;

    private int $depth = 0;

    private int $indent = 0;

    private bool $injected = false;

    private ?string $comment = null;

    public function released(): bool
    {
        return $this->released !== [];
    }

    /**
     * Drops the released fences that `$line` surely ends: by leaving their quote, also at a blank line without its
     * marks (C2-B-032), or by a backtick run as long at their quote depth.
     */
    private function settle(string $line): void
    {
        preg_match('/^(?:[ \t]*>[ \t]?)*/', $line, $quotes);
        $available = substr_count($quotes[0] ?? '', '>');
        foreach (array_keys($this->released) as $depth) {
            if ($depth > $available) {
                unset($this->released[$depth]);
            }
        }
        if (preg_match('/^([ \t>]*)(`{3,})[ \t]*\r?$/', $line, $closer) === 1) {
            $depth = substr_count($closer[1], '>');
            if (strlen($closer[2]) >= ($this->released[$depth] ?? PHP_INT_MAX)) {
                unset($this->released[$depth]);
            }
        }
    }

    public function consume(string $line, int $offset): bool
    {
        if ($this->released !== []) {
            $this->settle($line);
        }
        if ($this->comment !== null) {
            if (preg_match(self::COMMENT_FENCE, $line, $match) && strlen($match[1]) >= strlen($this->comment)) {
                $this->comment = null;
            }
        } elseif ($this->fence === null || !$this->consumeCode($line, $offset)) {
            return false;
        }
        $this->inert[$offset] = true;

        return true;
    }

    private function consumeCode(string $line, int $offset): bool
    {
        $rest = LineShape::insideQuotes($line, $this->depth);
        $column = $rest === null ? 0 : strspn($rest, " \t");
        if ($rest === null || (trim($rest) !== '' && $column < $this->indent)) {
            // The quote or item ended. Reconsider this line outside the fence.
            // Only a dedent is a guess; a quote that ended surely ends its fence.
            if ($rest !== null && !$this->closes($rest)) {
                $this->released[$this->depth] = max($this->released[$this->depth] ?? 0, strlen((string)$this->fence));
            }
            $this->fence = null;

            return false;
        }
        if ($column === $this->indent && preg_match('/^`{' . strlen((string)$this->fence) . ',}[ \t]*\r?$/', substr($rest, $column))) {
            $this->fence = null;
        } elseif (!$this->injected && trim($rest) !== '') {
            $this->matches[] = [rtrim($rest, "\r"), $offset + strlen($line) - strlen($rest)];
        }

        return true;
    }

    /**
     * Whether `$rest` is a backtick run at least as long as the open fence's, alone on its line.
     */
    private function closes(string $rest): bool
    {
        return preg_match('/^[ \t]*(`{3,})[ \t]*\r?$/', $rest, $run) === 1 && strlen($run[1]) >= strlen((string)$this->fence);
    }

    public function open(string $line, bool $lineBlock): void
    {
        if (preg_match(self::COMMENT_FENCE, $line, $match)) {
            $this->comment = $match[1];

            return;
        }
        if ($lineBlock || !preg_match('/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(`{3,})([^`\n]*)$/', $line, $match)) {
            return;
        }
        [, $prefix, $this->fence, $info] = $match;
        $this->depth = (int)preg_match_all('/(?<![^ \t])>/', $prefix);
        $this->indent = strlen((string)LineShape::insideQuotes($prefix, $this->depth));
        $this->injected = trim($prefix) === '' && preg_match(self::INJECTED, $info) === 1;
    }
}
