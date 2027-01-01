<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Link definitions, whose title and attribute block may stand on indented lines of their own (C2-B-083).
 */
final class LinkDefinition
{
    private const string TITLE = '(?:"(?:[^"\\\\\n]++|\\\\.)*+"|\'(?:[^\'\\\\\n]++|\\\\.)*+\')';

    public const string LINE = '/^\[(?<label>(?!\^|\s*+\])(?:\\\\.|[^\\\\\[\]\n])++)\]: ++(?<value>\S++(?: (?<title>' . self::TITLE . '))?+)(?: (?<attributes>' . LineShape::ATTRIBUTE_BLOCK . '))?+[ \t]*+\r?$/';

    private const string TAIL = '/^[ \t]++(?:(?<value>' . self::TITLE . ')(?: (?<attributes>' . LineShape::ATTRIBUTE_BLOCK . '))?+|(?<alone>' . LineShape::ATTRIBUTE_BLOCK . '))[ \t]*+\r?$/';

    /**
     * Destinations with their title, and titles on lines of their own.
     *
     * @var list<array{string, int}>
     */
    public private(set) array $values = [];

    /**
     * The offsets of the attribute blocks, as keys.
     *
     * @var array<int, true>
     */
    public private(set) array $attributes = [];

    /**
     * The offsets of the lines that open a definition, as keys.
     *
     * @var array<int, true>
     */
    public private(set) array $lines = [];

    /**
     * The labels, folded (C2-I-079), as keys.
     *
     * @var array<array-key, true>
     */
    public private(set) array $labels = [];

    private bool $takesTitle = false;

    private bool $takesAttributes = false;

    public static function fold(string $label): string
    {
        return trim((string)preg_replace('/\s++/', ' ', $label));
    }

    public function open(string $line, int $offset): void
    {
        if (preg_match(self::LINE, $line, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) !== 1) {
            return;
        }
        $this->lines[$offset] = true;
        $this->labels[self::fold((string)$match['label'][0])] = true;
        $this->record($match['value'], $match['attributes'], $offset);
        $this->takesAttributes = $match['attributes'][0] === null;
        $this->takesTitle = $this->takesAttributes && $match['title'][0] === null;
    }

    /**
     * Whether the line holds what the definition above left out. Any other line ends the definition.
     */
    public function continues(string $line, int $offset): bool
    {
        [$takesTitle, $takesAttributes] = [$this->takesTitle, $this->takesAttributes];
        $this->takesTitle = $this->takesAttributes = false;
        if (!$takesAttributes || preg_match(self::TAIL, $line, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) !== 1) {
            return false;
        }
        if ($match['value'][0] !== null && !$takesTitle) {
            return false;
        }
        $attributes = $match['attributes'][0] === null ? $match['alone'] : $match['attributes'];
        $this->record($match['value'], $attributes, $offset);
        $this->takesAttributes = $attributes[0] === null;

        return true;
    }

    /**
     * @param array{string|null, int} $value
     * @param array{string|null, int} $attributes
     * @param int $offset
     */
    private function record(array $value, array $attributes, int $offset): void
    {
        if ($value[0] !== null) {
            $this->values[] = [$value[0], $offset + $value[1]];
        }
        if ($attributes[0] !== null) {
            $this->attributes[$offset + $attributes[1]] = true;
        }
    }
}
