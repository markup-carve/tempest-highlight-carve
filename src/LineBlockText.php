<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use MarkupCarve\TempestHighlight\Patterns\CarveAutolinkPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveImagePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveInlineCodePattern;
use MarkupCarve\TempestHighlight\Patterns\CarveLinkPattern;
use MarkupCarve\TempestHighlight\Patterns\CarveMathPattern;
use Tempest\Highlight\Tokens\TokenTypeEnum;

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

    /**
     * C2-I-036: only a formed host takes an attribute. Reuse complete inline matches, so a bare
     * fence cannot pass as a closed code span. Bracketed hosts end before the attribute itself.
     *
     * @return array<int, true>
     */
    private function hosts(): array
    {
        $ends = [];
        foreach ((new CarveLanguage())->getPatterns() as $pattern) {
            if (
                !($pattern instanceof CarvePattern && $pattern->getTokenType() === TokenTypeEnum::GENERIC)
                && !$pattern instanceof CarveInlineCodePattern
                && !$pattern instanceof CarveMathPattern
                && !$pattern instanceof CarveImagePattern
                && !$pattern instanceof CarveLinkPattern
                && !$pattern instanceof CarveAutolinkPattern
            ) {
                continue;
            }
            foreach ($pattern->match($this->source)['match'] ?? [] as [$value, $at]) {
                $ends[$at + strlen($value)] = true;
            }
        }
        preg_match_all('/(?:\[[^\]\n]*\]|:[a-zA-Z0-9+_-]+:|\{[^}\n]*[~_^,=*\/]\})(?=\{)/', $this->source, $other, PREG_OFFSET_CAPTURE);
        foreach ($other[0] as [$value, $at]) {
            $ends[$at + strlen($value)] = true;
        }

        return $ends;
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
                    $hosts ??= $this->hosts();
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
