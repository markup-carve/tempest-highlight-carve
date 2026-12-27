<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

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

    private const string ATOM = '/\\\\[!-\/:-@\[-`{-~]|`++|(?<!\S)%%|\{%.*?%\}|<[A-Za-z][A-Za-z0-9+.-]*+:[^\s<>`]*+>|[\[\]]/';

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

    private ?string $view = null;

    /**
     * `u` where the source needs it. PCRE refuses invalid UTF-8 as a whole, so patterns match its bytes.
     */
    public readonly string $modifier;

    /**
     * @param string $source
     * @param array<int, array{end: int, verse: bool, rows: list<int>}> $regions
     * @param array<int, int> $quotes The bytes of the quote marks before continuation lines, by line offset.
     */
    public function __construct(private readonly string $source, array $regions, private readonly array $quotes)
    {
        $this->modifier = preg_match('/[\x80-\xFF]/', $source) === 1 && preg_match('//u', $source) === 1 ? 'u' : '';
        foreach ($regions as $start => ['end' => $end, 'verse' => $verse, 'rows' => $separators]) {
            foreach ($separators as $separator) {
                $this->read($start, $separator, $verse);
                $this->masks[] = [$separator, "\n"];
                $start = $separator + 1;
            }
            $this->read($start, $end, $verse);
        }
    }

    /**
     * The source with every code span, comment, escape, autolink and link destination blanked and with table cells on
     * lines of their own, so that no emphasis starts, ends or runs across them (C2-I-005, C2-B-223).
     */
    public function view(): string
    {
        if ($this->view === null) {
            $view = '';
            $from = 0;
            foreach ($this->masks as [$at, $mask]) {
                $view .= substr($this->source, $from, $at - $from) . $mask;
                $from = $at + strlen($mask);
            }
            $this->view = $view . substr($this->source, $from);
        }

        return $this->view;
    }

    private function read(int $start, int $end, bool $verse): void
    {
        $text = substr($this->source, $start, $end - $start);
        if (strpbrk($text, self::MARKS) === false) {
            return;
        }
        $destinations = new LinkDestination($text);
        $brackets = 0;
        $lastRuns = null;
        $at = 0;
        while (preg_match(self::ATOM, $text, $match, PREG_OFFSET_CAPTURE, $at) === 1) {
            [$atom, $offset] = $match[0];
            $before = $at;
            $at = $offset + strlen($atom);
            if ($atom === '[') {
                $brackets++;
            } elseif ($atom === ']') {
                $brackets--;
                $close = $brackets >= 0 && ($text[$at] ?? '') === '(' ? $destinations->end($at) : null;
                $brackets = max(0, $brackets);
                if ($close !== null) {
                    $this->mask($start + $at, $close - $at);
                    $at = $close;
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
            } elseif ($atom === '%%') {
                if ($verse) {
                    continue;
                }
                $at = $offset + strcspn($text, "\n", $offset);
                $this->comments[] = [substr($text, $offset, $at - $offset), $start + $offset];
                $this->breaks[] = [$start + $offset, $start + $at];
                $this->mask($start + $offset, $at - $offset);
            } else {
                $this->mask($start + $offset, strlen($atom));
            }
        }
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
                $this->codes[] = [$code, $start + $cut];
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
