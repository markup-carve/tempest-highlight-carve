<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

final class FenceTracker
{
    /**
     * Info strings whose body `DelimitedFenceInjection` highlights instead.
     */
    private const string INJECTED = '/^ ?(csv|tsv)(?:[ \t"\[{][^\n]*)?\r?$/';

    private const string COMMENT = '/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(%{3,})/';

    private const string DESCRIPTION_COMMENT = '/^(' . LineShape::CONTAINER_PREFIX . ': [ \t]*)(%{3,})/';

    private const string CODE = '/^(' . LineShape::CONTAINER_PREFIX . '[ \t]*)(`{3,})([^`\n]*)$/';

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

    /**
     * The bytes up to the content behind the quote marks of each line in a fence, by its offset.
     *
     * @var array<int, int>
     */
    public private(set) array $quotePrefixes = [];

    private ?string $fence = null;

    private ?FencePrefix $prefix = null;

    private int $indent = 0;

    /**
     * Injected bodies by start offset: the language, the end offset once a closer or the container ended them, and the
     * bytes of the quote marks before each row, where the fence stands in a quote, and the margin of the rows.
     *
     * @var array<int, array{string, int|null, list<int>, int}>
     */
    public private(set) array $bodies = [];

    private ?string $injected = null;

    private ?int $body = null;

    private ?string $comment = null;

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
        $rest = $this->prefix?->body($line);
        if ($rest !== null) {
            $this->quotePrefixes[$offset] = strlen($line) - strlen($rest);
        }

        return true;
    }

    public function isOpen(): bool
    {
        return $this->fence !== null || $this->comment !== null;
    }

    public function inComment(): bool
    {
        return $this->comment !== null;
    }

    private function owns(string $rest): bool
    {
        return trim($rest) === '' || FencePrefix::indentation($rest) >= $this->indent;
    }

    private function consumeCode(string $line, int $offset): bool
    {
        $rest = $this->prefix?->body($line);
        if ($rest === null || !$this->owns($rest)) {
            // The quote or item ended. Reconsider this line outside the fence.
            $this->fence = null;
            $this->endBody($offset);

            return false;
        }
        if ($this->injected !== null && $this->body === null) {
            $this->body = $offset;
            $this->bodies[$offset] = [$this->injected, null, [], $this->prefix->margin];
        }
        if (LineShape::bareRun($rest, '`', strlen((string)$this->fence))) {
            $this->fence = null;
            $this->endBody($offset);
        } elseif ($this->injected !== null) {
            if ($this->prefix->depth > 0) {
                $this->bodies[$this->body][2][] = strlen($line) - strlen($rest);
            }
        } elseif (trim($rest) !== '') {
            $this->matches[] = [rtrim($rest, "\r"), $offset + strlen($line) - strlen($rest)];
        }

        return true;
    }

    private function endBody(int $offset): void
    {
        if ($this->body !== null && isset($this->bodies[$this->body])) {
            $this->bodies[$this->body][1] = max($this->body, $offset - 1);
        }
    }

    public function open(string $line, ?FencePrefix $linePrefix, ?ItemColumn $owner, bool $description = false): void
    {
        $comment = $description ? self::DESCRIPTION_COMMENT : self::COMMENT;
        $body = $linePrefix === null ? $line : $linePrefix->body($line);
        if ($body !== null && str_contains($body, '%%%') && preg_match($linePrefix === null ? $comment : '/^([ \t]*)(%{3,})/', $body, $match)) {
            $this->comment = $match[2];
            $this->prefix = $linePrefix ?? new FencePrefix($match[1], $owner);
            $this->indent = $this->prefix->indent;

            return;
        }
        if ($linePrefix !== null || !str_contains($line, '```') || !preg_match(self::CODE, $line, $match)) {
            return;
        }
        [, $prefix, $this->fence, $info] = $match;
        $this->prefix = new FencePrefix($prefix, $owner);
        $this->indent = $this->prefix->indent;
        $this->injected = preg_match(self::INJECTED, $info, $language) === 1 ? $language[1] : null;
        $this->body = null;
    }
}
