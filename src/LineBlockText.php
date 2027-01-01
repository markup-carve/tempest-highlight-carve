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

    /**
     * The offset behind the container prefix of each line.
     *
     * @var array<int, int>
     */
    public private(set) array $bodies = [];

    private ?string $blocks = null;

    private ?string $inline = null;

    public function __construct(private readonly string $source)
    {
    }

    public function add(int $offset, string $line, int $prefix): void
    {
        $this->bodies[$offset] = $offset + $prefix;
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

    private function masked(bool $inline): string
    {
        $out = '';
        $from = 0;
        $hosts = null;
        foreach ($this->ends as $start => $end) {
            if (!$inline) {
                $out .= substr($this->source, $from, $start - $from) . str_repeat(' ', $end - $start);
                $from = $end;

                continue;
            }
            $line = substr($this->source, $start, $end - $start);
            preg_match_all('/(?:' . LineShape::ATTRIBUTE_BLOCK . ')++/', $line, $runs, PREG_OFFSET_CAPTURE);
            foreach ($runs[0] as [$run, $at]) {
                $offset = $start + $at;
                if ($at > 0 && !ctype_space($line[$at - 1])) {
                    $hosts ??= LineShape::inline($this->source)->hostEnds();
                    if (isset($hosts[$offset])) {
                        continue;
                    }
                }
                $out .= substr($this->source, $from, $offset - $from) . str_repeat(' ', strlen($run));
                $from = $offset + strlen($run);
            }
        }

        return $out . substr($this->source, $from);
    }
}
