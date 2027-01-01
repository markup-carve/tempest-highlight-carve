<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use Tempest\Highlight\Tokens\TokenTypeEnum;

/**
 * Code spans and comments, matched inside the inline content that holds them: a paragraph or label with its
 * continuation lines, a line of verse or one table cell.
 */
final class InlineText
{
    /**
     * The bytes that atoms start or end with.
     */
    public const string MARKS = '`\\%<]';

    private const string ATOM = '/\\\\[!-\/:-@\[-`{-~]|`++|(?<!\S)%%|\{%.*?%\}|<(?:[A-Za-z][A-Za-z0-9+.-]*+:[^\s<>`]*+|' . LineShape::EMAIL . ')>|[\[\]]/';

    /**
     * The label behind the text of a reference, which is read literally (C2-I-076), or the empty pair of a collapsed
     * one (C2-I-072). A comment in it leaves it open, and a label of spaces is none (C2-I-077 to C2-I-079).
     */
    private const string REFERENCE_LABEL = '/\G\[(?:(?![@^]|\s*+\])(?:\\\\.|(?!(?<!\S)%%)[^\\\\\]])++)?\]/s';

    /**
     * The braces that make the brackets before them a span.
     */
    private const string SPAN_ATTRIBUTES = '/\G(?:' . LineShape::ATTRIBUTE_BLOCK . '|\{ *\})/';

    /**
     * The start of an attribute block with an unquoted value, open for a quantifier.
     */
    private const string UNQUOTED_VALUE = '/\G\{ *[A-Za-z_][A-Za-z0-9_-]*=[^\s"\'\\\\|}]';

    private const string ATTRIBUTE_RUN = '/\G(?:' . LineShape::ATTRIBUTE_BLOCK . '|\{ *\})++/';

    /**
     * An attribute sequence with an empty block in it, up to the last one.
     */
    private const string EMPTY_BLOCKS = '/\G(?:(?:' . LineShape::ATTRIBUTE_BLOCK . ')*+\{ *\})++/';

    /**
     * What makes the brackets behind it an inline footnote or directive.
     */
    private const string BRACKET_SIGIL = '/(?:\^|(?<![A-Za-z0-9_\/\\\\:]):[A-Za-z_][A-Za-z0-9_-]*(?<![_-]))\z/';

    /**
     * How many levels of links and images in link text get a view. Deeper ones count as text of the last level, which
     * keeps the views linear in the source.
     */
    private const int LEVELS = 3;

    /**
     * Code spans, one entry per line of the source.
     *
     * @var list<array{string, int}>
     */
    public private(set) array $codes = [];

    /**
     * @var list<array{string, int}>
     */
    public private(set) array $comments = [];

    /**
     * Start and end of code, with its math or verbatim sigil, and of comments.
     *
     * @var list<array{int, int}>
     */
    public private(set) array $breaks = [];

    /**
     * What replaces the bytes from an offset on, in document order: hidden atoms and cell separators.
     *
     * @var list<array{int, string}>
     */
    private array $masks = [];

    /**
     * Start and end of the text of each link, image, span, footnote and directive, inner ones first.
     *
     * @var list<array{int, int}>
     */
    private array $links = [];

    /**
     * The offsets behind what a glued attribute block attaches to (C2-I-036), as keys. Emphasis, braced spans and
     * symbols are missing until `hostEnds()` adds them.
     *
     * @var array<int, true>
     */
    private array $hostEnds = [];

    /**
     * Links and references: the whole source, or the brackets and the tail where the text holds brackets or goes over
     * more than one line. Brackets of such a span or image are among them.
     *
     * @var list<array{string, int}>
     */
    public private(set) array $linkTokens = [];

    /**
     * The other spans with their first attribute block.
     *
     * @var list<array{string, int}>
     */
    public private(set) array $spanTokens = [];

    private bool $hostsComplete = false;

    /**
     * @var array<string, list<array{string, int}>>
     */
    private array $matches = [];

    /**
     * @var list<string>|null
     */
    private ?array $views = null;

    private ?string $bracketView = null;

    /**
     * @var list<array{string, int}>
     */
    private array $bracedComments = [];

    /**
     * @var list<int>
     */
    private array $separators = [];

    /**
     * `u` where the source needs it. PCRE refuses invalid UTF-8 as a whole, so patterns match its bytes.
     */
    public readonly string $modifier;

    /**
     * @param string $source
     * @param array<int, array{end: int, verse: bool, rows: list<int>, literal: bool}> $regions
     * @param array<int, int> $quotes The bytes of the quote marks before continuation lines, by line offset.
     * @param array<array-key, true> $labels The labels of the link definitions, as keys.
     * @param array<int, mixed> $leaves The offsets of the opening brackets of leaf extensions, as keys.
     */
    public function __construct(
        private readonly string $source,
        array $regions,
        private readonly array $quotes,
        private readonly array $labels,
        private readonly array $leaves,
    ) {
        $this->modifier = preg_match('/[\x80-\xFF]/', $source) === 1 && preg_match('//u', $source) === 1 ? 'u' : '';
        foreach ($regions as $start => ['end' => $end, 'verse' => $verse, 'rows' => $separators, 'literal' => $literal]) {
            if ($literal) {
                $this->mask($start, $end - $start);

                continue;
            }
            foreach ($separators as $separator) {
                $this->read($start, $separator, $verse);
                $this->masks[] = [$separator, "\n"];
                $this->separators[] = $separator;
                $start = $separator + 1;
            }
            $this->read($start, $end, $verse);
        }
    }

    /**
     * The source with every code span, comment, escape, autolink and link destination blanked and with table cells on
     * lines of their own, so that no emphasis starts, ends or runs across them (C2-I-005, C2-B-223). Link text is
     * blanked too and stands alone in views of its own, because emphasis cannot cross its brackets.
     *
     * @return list<string>
     */
    public function views(): array
    {
        if ($this->views === null) {
            $view = '';
            $from = 0;
            foreach ($this->masks as [$at, $mask]) {
                $view .= substr($this->source, $from, $at - $from) . $mask;
                $from = $at + strlen($mask);
            }
            $view .= substr($this->source, $from);
            $this->views = $this->links === [] ? [$view] : $this->splitLinks($view);
        }

        return $this->views;
    }

    /**
     * The matches of `$pattern` in the views. Attribute blocks ask for those of emphasis too, so they are kept.
     *
     * @return list<array{string, int}>
     */
    public function matches(string $pattern): array
    {
        if (!isset($this->matches[$pattern])) {
            $matches = [];
            foreach ($this->views() as $view) {
                preg_match_all($pattern . $this->modifier, $view, $found, PREG_OFFSET_CAPTURE);
                foreach ($found['match'] as [$value, $offset]) {
                    // Tempest renders the matched value itself, and the view hides parts of it.
                    $matches[] = [substr($this->source, $offset, strlen($value)), $offset];
                }
            }
            $this->matches[$pattern] = $matches;
        }

        return $this->matches[$pattern];
    }

    /**
     * @return array<int, true>
     */
    public function hostEnds(): array
    {
        if (!$this->hostsComplete) {
            $this->hostsComplete = true;
            $emphasis = [];
            foreach ((new CarveLanguage())->getPatterns() as $pattern) {
                $type = $pattern->getTokenType();
                if ($type === TokenTypeEnum::GENERIC || ($type === TokenTypeEnum::ATTRIBUTE && $pattern instanceof CarvePattern)) {
                    foreach ($pattern->match($this->source)['match'] ?? [] as [$value, $offset]) {
                        $this->hostEnds[$offset + strlen($value)] = true;
                    }
                    if ($pattern instanceof CarvePattern) {
                        $emphasis[] = $pattern->getPattern();
                    }
                }
            }
            $this->addJoinedHosts($emphasis);
            preg_match_all('/(?<![A-Za-z0-9]):[A-Za-z0-9+_-]++:(?=\{)/', $this->source, $symbols, PREG_OFFSET_CAPTURE);
            foreach ($symbols[0] as [$value, $offset]) {
                $this->hostEnds[$offset + strlen($value)] = true;
            }
        }

        return $this->hostEnds;
    }

    /**
     * The ends of emphasis over more than one line of a paragraph, where attributes follow that have no host yet.
     *
     * @param list<string> $patterns
     */
    private function addJoinedHosts(array $patterns): void
    {
        preg_match_all('/(?:(?<!\{)[*\/]|[*\/_~=+-]\})\K\{/', $this->source, $blocks, PREG_OFFSET_CAPTURE);
        $open = array_diff_key(array_column($blocks[0], 0, 1), $this->hostEnds);
        if ($open === []) {
            return;
        }
        $lines = LineShape::joinedLines($this->source);
        // No mark in attributes opens emphasis, and neither does the marker of an item that they stand at.
        $hosts = $this->hostEnds;
        $hidden = [];
        foreach (LineShape::itemMarkers($this->source) as [$marker, $at]) {
            $hosts[$at + strlen($marker)] = true;
            $hidden[$at] = strlen($marker);
        }
        ksort($hosts);
        $until = $unfinished = 0;
        foreach ($hosts as $at => $_) {
            // A value inside one that no brace ends has no end either.
            if ($at < $until || ($this->source[$at] ?? '') !== '{' || ($at < $unfinished && preg_match(self::UNQUOTED_VALUE . '/', $this->source, $value, 0, $at) === 1)) {
                continue;
            }
            if (preg_match(self::ATTRIBUTE_RUN, $this->source, $run, 0, $at) === 1) {
                $hidden[$at] = strlen($run[0]);
                $until = $at + $hidden[$at];
            } elseif (preg_match(self::UNQUOTED_VALUE . '++/', $this->source, $value, 0, $at) === 1) {
                $unfinished = $at + strlen($value[0]);
            }
        }
        foreach ($this->views() as $view) {
            $length = strlen($view);
            foreach ($hidden as $at => $count) {
                for ($end = min($length, $at + $count); $at < $end; $at++) {
                    $view[$at] = $view[$at] === "\n" ? "\n" : "\x01";
                }
            }
            foreach ($lines as $line => $_) {
                for ($at = $line - 1, $end = min($length, $line + ($this->quotes[$line] ?? 0)); $at < $end; $at++) {
                    $view[$at] = ' ';
                }
            }
            foreach ($patterns as $pattern) {
                preg_match_all($pattern . $this->modifier, $view, $found, PREG_OFFSET_CAPTURE);
                foreach ($found['match'] as [$value, $offset]) {
                    // The mark of a braced opener pairs with no bare one.
                    if (isset($open[$offset + strlen($value)]) && ($offset === 0 || $view[$offset - 1] !== '{')) {
                        $this->hostEnds[$offset + strlen($value)] = true;
                    }
                }
            }
        }
    }

    /**
     * The source with table cells on lines of their own and the brackets in code spans and braced comments blanked, so
     * that none of them opens or closes a link.
     */
    public function withoutHiddenBrackets(): string
    {
        if ($this->bracketView === null) {
            $view = $this->source;
            foreach ($this->separators as $separator) {
                $view[$separator] = "\n";
            }
            foreach ([...$this->codes, ...$this->bracedComments] as [$text, $offset]) {
                foreach (['[', ']'] as $bracket) {
                    for ($at = strpos($text, $bracket); $at !== false; $at = strpos($text, $bracket, $at + 1)) {
                        $view[$offset + $at] = "\x01";
                    }
                }
            }
            $this->bracketView = $view;
        }

        return $this->bracketView;
    }

    /**
     * The text outside of links, then the link texts of each nesting level.
     *
     * @return list<string>
     */
    private function splitLinks(string $view): array
    {
        $levels = $ends = [];
        foreach ($this->sortedLinks() as [$start, $end]) {
            while ($ends !== [] && $ends[array_key_last($ends)] <= $start) {
                array_pop($ends);
            }
            if (count($ends) < self::LEVELS) {
                $levels[count($ends)][] = [$start, $end];
            }
            $ends[] = $end;
        }
        $views = [self::blankRanges($view, $levels[0])];
        foreach ($levels as $level => $ranges) {
            $views[] = self::onlyRanges(self::blankRanges($view, $levels[$level + 1] ?? []), $ranges);
        }

        return $views;
    }

    /**
     * @return list<array{int, int}>
     */
    private function sortedLinks(): array
    {
        $links = $this->links;
        sort($links);

        return $links;
    }

    /**
     * @param string $view
     * @param list<array{int, int}> $ranges
     */
    private static function blankRanges(string $view, array $ranges): string
    {
        $blanked = '';
        $from = 0;
        foreach ($ranges as [$start, $end]) {
            $blanked .= substr($view, $from, $start - $from) . preg_replace('/[^\n]/', "\x01", substr($view, $start, $end - $start));
            $from = $end;
        }

        return $blanked . substr($view, $from);
    }

    /**
     * @param string $view
     * @param list<array{int, int}> $ranges
     */
    private static function onlyRanges(string $view, array $ranges): string
    {
        $only = '';
        $from = 0;
        foreach ($ranges as [$start, $end]) {
            $only .= str_repeat("\n", $start - $from) . substr($view, $start, $end - $start);
            $from = $end;
        }

        return $only;
    }

    private function read(int $start, int $end, bool $verse): void
    {
        $text = substr($this->source, $start, $end - $start);
        if (strpbrk($text, self::MARKS) === false) {
            return;
        }
        $destinations = new LinkDestination($text);
        $brackets = $sigils = $images = [];
        $alternatives = str_contains($text, '%%') && str_contains($text, '![') ? $this->alternatives($text, $start) : [];
        $covered = 0;
        $lastRuns = $innermost = null;
        $at = 0;
        while (preg_match(self::ATOM, $text, $match, PREG_OFFSET_CAPTURE, $at) === 1) {
            [$atom, $offset] = $match[0];
            $before = $at;
            $at = $offset + strlen($atom);
            if ($atom === '[') {
                $brackets[] = $innermost = $at;
                $images[] = $offset > $before && $text[$offset - 1] === '!';
                $covered = max($covered, $alternatives[$at] ?? 0);
                $sigils[] = $this->sigil($text, $start, $offset, $before);
            } elseif ($atom === ']') {
                $open = array_pop($brackets);
                $sigil = array_pop($sigils);
                $image = array_pop($images) === true;
                if ($open === null) {
                    continue;
                }
                // No tail follows a footnote or directive.
                $close = $sigil === null && ($image || $text[$open] !== '^') ? self::tailEnd($text, $open, $at, $destinations) : null;
                if ($close === null && $text[$open] === '^') {
                    // C2-I-087: a footnote reference takes no tail.
                    $this->hostEnds[$start + $at] = true;

                    continue;
                }
                $attributes = $close === null && ($text[$at] ?? '') === '{' && preg_match(self::SPAN_ATTRIBUTES, $text, $match, 0, $at) === 1 ? $match[0] : null;
                if ($close !== null) {
                    $this->mask($start + $at, $close - $at);
                    $at = $close;
                } elseif ($sigil === null && $attributes === null && ($open !== $innermost || !$this->isShortcut(substr($text, $open, $offset - $open), $start + $open))) {
                    continue;
                }
                $this->links[] = [$start + $open, $start + $offset];
                $this->hostEnds[$start + $at] = true;
                if ($close === null && $sigil !== '^' && ($text[$at] ?? '') === '{' && preg_match(self::EMPTY_BLOCKS, $text, $blocks, 0, $at) === 1) {
                    // Only spans and directives take empty blocks. Each one starts a new run of blocks.
                    preg_match_all('/\{ *\}/', $blocks[0], $empty, PREG_OFFSET_CAPTURE);
                    foreach ($empty[0] as [$block, $from]) {
                        $this->hostEnds[$start + $at + $from + strlen($block)] = true;
                    }
                }
                if ($open !== $innermost || str_contains(substr($text, $open, $offset - $open), "\n")) {
                    if ($sigil === null) {
                        $opener = $image ? '![' : '[';
                        $this->linkTokens[] = [$opener, $start + $open - strlen($opener)];
                        $this->addLinkToken(substr($text, $offset, $at - $offset), $start + $offset);
                    }
                } elseif ($attributes !== null && $sigil === null) {
                    $this->spanTokens[] = [substr($text, $open - 1, $at - $open + 1) . $attributes, $start + $open - 1];
                } elseif ($sigil === null && (!$image || $at === $offset + 1)) {
                    $from = $image ? $open - 2 : $open - 1;
                    $this->addLinkToken(substr($text, $from, $at - $from), $start + $from);
                }
            } elseif ($atom[0] === '`') {
                $run = strlen($atom);
                $close = $lastRuns === null || ($lastRuns[$run] ?? 0) > $offset ? LineShape::codeSpanEnd($text, $at, $run) : null;
                if ($close === null) {
                    $lastRuns ??= self::lastRuns($text);

                    continue;
                }
                $sigil = 0;
                if ($offset > $before && ($text[$offset - 1] === '$' || $text[$offset - 1] === '!')) {
                    $sigil = $offset > $before + 1 && substr($text, $offset - 2, 2) === '$$' ? 2 : 1;
                }
                $this->code($start + $offset, $start + $close, $sigil);
                $at = $close;
                $this->hostEnds[$start + $at] = true;
            } elseif ($atom === '%%') {
                if ($verse || $offset < $covered) {
                    continue;
                }
                $at = $offset + strcspn($text, "\n", $offset);
                $this->comments[] = [substr($text, $offset, $at - $offset), $start + $offset];
                $this->breaks[] = [$start + $offset, $start + $at];
                $this->mask($start + $offset, $at - $offset);
            } else {
                if ($atom[0] === '{') {
                    $this->bracedComments[] = [$atom, $start + $offset];
                } elseif ($atom[0] === '<') {
                    $this->hostEnds[$start + $at] = true;
                }
                $this->mask($start + $offset, strlen($atom));
            }
        }
    }

    /**
     * A token of a link, in parts where the quote marks of a line stand in its label.
     */
    private function addLinkToken(string $token, int $start): void
    {
        $at = $from = 0;
        foreach ($this->quotes === [] ? [] : explode("\n", $token) as $row => $line) {
            if ($row > 0 && isset($this->quotes[$start + $at])) {
                $this->linkTokens[] = [substr($token, $from, $at - 1 - $from), $start + $from];
                $from = $at + $this->quotes[$start + $at];
            }
            $at += strlen($line) + 1;
        }
        $this->linkTokens[] = [substr($token, $from), $start + $from];
    }

    /**
     * The mark of a footnote or directive before the bracket at `$offset`, with no atom before it since `$before`.
     */
    private function sigil(string $text, int $start, int $offset, int $before): ?string
    {
        return isset($this->leaves[$start + $offset]) ? '::' : ($offset > $before && preg_match(self::BRACKET_SIGIL, substr($text, max($before, $offset - 64), min($offset - $before, 64)), $name) === 1 ? $name[0] : null);
    }

    /**
     * The end of the destination or label at `$at`, behind the brackets whose text starts at `$open`.
     */
    private static function tailEnd(string $text, int $open, int $at, LinkDestination $destinations): ?int
    {
        $close = ($text[$at] ?? '') === '(' ? $destinations->end($at) : null;
        if (($text[$at] ?? '') === '[' && preg_match(self::REFERENCE_LABEL, $text, $label, 0, $at) === 1 && ($label[0] !== '[]' || strspn($text, " \t\r\n", $open) < $at - 1 - $open)) {
            $close = $at + strlen($label[0]);
        }

        return $close;
    }

    /**
     * The end of each alternative text by its start, with every `%%` read as text: none of it is a comment (C2-I-074).
     *
     * @return array<int, int>
     */
    private function alternatives(string $text, int $start): array
    {
        $destinations = new LinkDestination($text);
        $ends = $brackets = [];
        $lastRuns = self::lastRuns($text);
        $at = $label = 0;
        while (preg_match(self::ATOM, $text, $match, PREG_OFFSET_CAPTURE, $at) === 1) {
            [$atom, $offset] = $match[0];
            $before = $at;
            $at = $offset + strlen($atom);
            if ($atom === '[') {
                $image = $offset > $before && $text[$offset - 1] === '!';
                $brackets[] = [$at, $image && $offset >= $label, $this->sigil($text, $start, $offset, $before) === null && ($image || ($text[$at] ?? '') !== '^')];
                if ($at > $label && (($text[$at] ?? '') === '^' || ($offset > 0 && $text[$offset - 1] === ']')) && preg_match('/\G(?:\\\\.|[^\\\\\]])++/s', $text, $run, 0, $at) === 1) {
                    // An image that starts in a label does not cover it.
                    $label = $at + strlen($run[0]);
                }
            } elseif ($atom === ']' && $brackets !== []) {
                [$open, $image, $tailed] = array_pop($brackets);
                $close = $tailed ? self::tailEnd($text, $open, $at, $destinations) : null;
                if ($image && $close !== null) {
                    $ends[$open] = $offset;
                }
                $at = $close ?? $at;
            } elseif ($atom[0] === '`' && ($lastRuns[strlen($atom)] ?? 0) > $offset) {
                $at = LineShape::codeSpanEnd($text, $at, strlen($atom)) ?? $at;
            }
        }

        return $ends;
    }

    /**
     * Whether the text between brackets is a shortcut reference to a link definition (C2-I-072, C2-I-101).
     * A label holds no bracket, so only the innermost pairs are asked, and no quote marks of its lines (C2-I-101).
     */
    private function isShortcut(string $text, int $start): bool
    {
        if ($this->labels === [] || str_starts_with($text, '@')) {
            return false;
        }
        $label = '';
        foreach (explode("\n", $text) as $line) {
            $label .= substr($line, $label === '' ? 0 : $this->quotes[$start] ?? 0) . "\n";
            $start += strlen($line) + 1;
        }

        return isset($this->labels[LinkDefinition::fold($label)]);
    }

    /**
     * The offset of the last backtick run of each length.
     *
     * @return array<int, int>
     */
    private static function lastRuns(string $text): array
    {
        $last = [];
        preg_match_all('/`++/', $text, $runs, PREG_OFFSET_CAPTURE);
        foreach ($runs[0] as [$run, $offset]) {
            $last[strlen($run)] = $offset;
        }

        return $last;
    }

    private function code(int $start, int $end, int $sigil): void
    {
        $lines = explode("\n", substr($this->source, $start, $end - $start));
        // The value token of raw content, which takes one backtick, holds its format too.
        $format = ($sigil === 0 || $this->source[$start - 1] === '!') && count($lines) === 1 && $this->source[$start + 1] !== '`' && preg_match('/\G\{=[A-Za-z][A-Za-z0-9_-]*+\}/', $this->source, $raw, 0, $end) === 1 ? strlen($raw[0]) : 0;
        foreach ($lines as $row => $line) {
            $cut = 0;
            if ($row > 0) {
                $cut = $this->quotes[$start] ?? 0;
                $cut += strspn($line, " \t", $cut);
            }
            $code = rtrim(substr($line, $cut), "\r");
            if ($code !== '') {
                $literal = $row === 0 && $sigil === 1 && $this->source[$start - 1] === '!';
                $this->codes[] = $literal ? ['!' . $code, $start - 1] : [$code, $start + $cut];
                $this->breaks[] = [$start + $cut - ($row === 0 ? $sigil : 0), $start + $cut + strlen($code) + $format];
                $this->mask($start + $cut, strlen($code));
            }
            $start += strlen($line) + 1;
        }
    }

    private function mask(int $start, int $length): void
    {
        $this->masks[] = [$start, str_repeat("\x01", $length)];
    }
}
