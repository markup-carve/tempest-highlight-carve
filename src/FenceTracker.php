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

    private ?FencePrefix $prefix = null;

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
            $rest = $this->prefix?->body($line);
            if (LineShape::bareRun($rest ?? $line, '%', strlen($this->comment))) {
                $this->comment = null;
            } elseif ($rest === null || !$this->owns($rest) || ($lineWidth && LineShape::bareRun($rest, ':', $lineWidth))) {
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

    private function owns(string $rest): bool
    {
        $column = $this->trackContainers ? FencePrefix::indentation($rest) : strspn($rest, " \t");

        return trim($rest) === '' || $column >= $this->indent;
    }

    private function consumeCode(string $line, int $offset): bool
    {
        $rest = $this->prefix?->body($line);
        $column = $rest === null ? 0 : strspn($rest, " \t");
        if ($rest === null || !$this->owns($rest)) {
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

    public function open(string $line, ?FencePrefix $linePrefix, ?ItemColumn $owner): void
    {
        $prefixPattern = $linePrefix === null ? LineShape::CONTAINER_PREFIX . '(?:: )?' : '';
        $comment = $this->trackContainers ? '/^(' . $prefixPattern . '[ \t]*)(%{3,})/' : '/^([ \t]*)(%{3,})[ \t]*\r?$/';
        $body = $linePrefix === null ? $line : $linePrefix->body($line);
        if ($body !== null && preg_match($comment, $body, $match)) {
            $this->comment = $match[2];
            $this->prefix = $linePrefix ?? new FencePrefix($match[1], $owner);
            $this->indent = $this->prefix->indent;

            return;
        }
        if ($linePrefix !== null || !preg_match('/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(`{3,})([^`\n]*)$/', $line, $match)) {
            return;
        }
        [, $prefix, $this->fence, $info] = $match;
        $this->prefix = new FencePrefix($prefix, $owner);
        $tail = (string)LineShape::insideQuotes($prefix, $this->prefix->depth);
        $this->indent = $this->trackContainers ? $this->prefix->indent : strlen($tail);
        $this->injected = trim($prefix) === '' && preg_match(self::INJECTED, $info) === 1;
    }
}
