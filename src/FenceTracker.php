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
     * Whether the scan ever guessed where a code fence starts or ends: an item or indent held it, a dedent released it, or a closer at another column did not.
     */
    public private(set) bool $released = false;

    private ?string $fence = null;

    private int $depth = 0;

    private int $indent = 0;

    private bool $injected = false;

    private ?string $comment = null;

    public function consume(string $line, int $offset): bool
    {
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
            $this->fence = null;
            // A quote that ended surely ended the fence; a dedent is a guess.
            $this->released = $this->released || $rest !== null;

            return false;
        }
        if ($column === $this->indent && preg_match('/^`{' . strlen((string)$this->fence) . ',}[ \t]*\r?$/', substr($rest, $column))) {
            $this->fence = null;
        } elseif (trim($rest) !== '') {
            // A closer at another column may still end the fence (C2-B-109); the scan keeps it as code.
            $text = ltrim($rest, " \t");
            $run = strspn($text, '`');
            $this->released = $this->released || ($run >= strlen((string)$this->fence) && trim(substr($text, $run)) === '');
            if ($this->injected) {
                return true;
            }
            $this->matches[] = [rtrim($rest, "\r"), $offset + strlen($line) - strlen($rest)];
        }

        return true;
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
        // Whether an item or an indent holds the fence is a guess; plain quote marks are not.
        $this->released = $this->released || preg_match('/^(?:> )*$/', $prefix) !== 1;
        $this->depth = (int)preg_match_all('/(?<![^ \t])>/', $prefix);
        $this->indent = strlen((string)LineShape::insideQuotes($prefix, $this->depth));
        $this->injected = trim($prefix) === '' && preg_match(self::INJECTED, $info) === 1;
    }
}
