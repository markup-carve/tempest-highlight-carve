<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * C2-B-123, C2-B-135: a line of verse has inline content but no block syntax or line comment.
 * Keep offsets in the original document, including the bytes of container prefixes.
 */
final class LineBlockText
{
    /**
     * @var array<int, int>
     */
    public private(set) array $ends = [];

    private ?string $blocks = null;

    private ?string $inline = null;

    public function __construct(private readonly string $source)
    {
    }

    public function add(int $offset, string $line): void
    {
        $this->ends[$offset] = $offset + strlen($line);
    }

    /**
     * Blank the body for block patterns. For inline attribute and tag patterns hide only unattached
     * attributes. A span, link or other inline host can still carry its glued attributes (C2-I-039).
     */
    public function view(bool $inline): string
    {
        if (!$this->ends) {
            return $this->source;
        }
        if ($inline) {
            return $this->inline ??= $this->masked(true);
        }

        return $this->blocks ??= $this->masked(false);
    }

    /**
     * @param array<int, string> $match
     */
    private function blankAttribute(array $match): string
    {
        return str_repeat(' ', strlen($match[0]));
    }

    private function masked(bool $inline): string
    {
        $out = '';
        $from = 0;
        foreach ($this->ends as $start => $end) {
            $out .= substr($this->source, $from, $start - $from);
            if ($inline) {
                $line = substr($this->source, $start, $end - $start);
                $out .= preg_replace_callback(
                    '/(?<![\])`*\/~_^,=}])(?:' . LineShape::ATTRIBUTE_BLOCK . ')++/',
                    $this->blankAttribute(...),
                    $line,
                ) ?? $line;
            } else {
                $out .= str_repeat(' ', $end - $start);
            }
            $from = $end;
        }

        return $out . substr($this->source, $from);
    }
}
