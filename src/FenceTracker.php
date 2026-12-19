<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

final class FenceTracker
{
    /**
     * Info strings whose body `DelimitedFenceInjection` highlights instead.
     */
    private const string INJECTED = '/^(?:csv|tsv)[ \t]*\r?$/';

    /**
     * @var list<array{string, int}>
     */
    public private(set) array $matches = [];

    /**
     * @var array<int, true>
     */
    public private(set) array $inert = [];

    /**
     * @var list<array{string, int}>
     */
    public private(set) array $comments = [];

    private ?string $fence = null;

    private int $depth = 0;

    private int $indent = 0;

    private bool $injected = false;

    private ?string $comment = null;

    /**
     * Preserve the flat code-coloring convention in documents without a line-block candidate.
     * Locating line blocks requires container ownership and same-container closers (C2-B-109).
     */
    public function __construct(private readonly bool $trackContainers)
    {
    }

    public function consume(string $line, int $offset, int $lineWidth = 0): bool
    {
        if ($this->comment !== null) {
            $rest = LineShape::insideQuotes($line, $this->depth);
            if (LineShape::bareRun($rest ?? $line, '%', strlen($this->comment))) {
                $this->comment = null;
            } elseif ($rest === null || ($lineWidth && LineShape::bareRun($rest, ':', $lineWidth))) {
                $this->comment = null;

                return false;
            } elseif ($rest !== '') {
                $this->comments[] = [$rest, $offset + strlen($line) - strlen($rest)];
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
            $this->fence = null;

            return false;
        }
        if (($this->trackContainers || $column === $this->indent) && LineShape::bareRun($rest, '`', strlen((string)$this->fence))) {
            $this->fence = null;
        } elseif (trim($rest) !== '') {
            if ($this->injected) {
                return true;
            }
            $this->matches[] = [rtrim($rest, "\r"), $offset + strlen($line) - strlen($rest)];
        }

        return true;
    }

    public function open(string $line, ?int $lineDepth): void
    {
        $prefixPattern = $lineDepth === null ? LineShape::CONTAINER_PREFIX . '(?:: )?' : '';
        $comment = $this->trackContainers ? '/^(' . $prefixPattern . '[ \t]*)(%{3,})/' : '/^([ \t]*)(%{3,})[ \t]*\r?$/';
        $body = $lineDepth === null ? $line : LineShape::insideQuotes($line, $lineDepth);
        if ($body !== null && preg_match($comment, $body, $match)) {
            $this->comment = $match[2];
            $this->depth = $lineDepth ?? substr_count($match[1], '>');

            return;
        }
        if ($lineDepth !== null || !preg_match('/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(`{3,})([^`\n]*)$/', $line, $match)) {
            return;
        }
        [, $prefix, $this->fence, $info] = $match;
        $this->depth = (int)preg_match_all('/(?<![^ \t])>/', $prefix);
        $tail = (string)LineShape::insideQuotes($prefix, $this->depth);
        $this->indent = $this->trackContainers ? (new FencePrefix($prefix))->indent : strlen($tail);
        $this->injected = trim($prefix) === '' && preg_match(self::INJECTED, $info) === 1;
    }
}
