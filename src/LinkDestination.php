<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * The parentheses behind the text of a link or image: a destination without whitespace, whose parentheses balance
 * (C2-I-067), and an optional title one space behind it (C2-I-068).
 */
final class LinkDestination
{
    /**
     * Escapes, which open nothing.
     */
    public const string ESCAPED = '\\\\[!-\/:-@\[-`{-~](*SKIP)(*F)';

    private const string TITLE = '/\G (?:"(?:[^"\\\\\n]++|\\\\.)*+"|\'(?:[^\'\\\\\n]++|\\\\.)*+\') *\)/';

    private const string ESCAPABLE = '!"#$%&\'()*+,-./:;<=>?@[\\]^_`{|}~';

    /**
     * The offset behind each destination, by the offset of its opening parenthesis.
     *
     * @var array<int, int>|null
     */
    private ?array $ends = null;

    public function __construct(private readonly string $text)
    {
    }

    /**
     * The matches of `$pattern`, those with an `open` group extended to the end of the destination behind it.
     *
     * @return list<array{string, int}>
     */
    public static function matches(string $pattern, string $content): array
    {
        $destinations = new self($content);
        $view = LineShape::inline($content)->withoutHiddenBrackets();
        $matches = [];
        $at = 0;
        while (preg_match($pattern, $view, $match, PREG_OFFSET_CAPTURE, $at) === 1) {
            [$value, $start] = $match['match'];
            $value = substr($content, $start, strlen($value));
            $at = $start + strlen($value);
            if (isset($match['open'])) {
                $end = $destinations->end($match['open'][1]);
                if ($end === null) {
                    continue;
                }
                $value = substr($content, $start, $end - $start);
                $at = $end;
            }
            $matches[] = [$value, $start];
        }

        return $matches;
    }

    /**
     * The offset behind the closing parenthesis for the opening one at `$open`, or null where they are plain text.
     */
    public function end(int $open): ?int
    {
        $this->ends ??= $this->read($open);

        return $this->ends[$open] ?? null;
    }

    /**
     * @return array<int, int>
     */
    private function read(int $at): array
    {
        $ends = [];
        $stack = [];
        $length = strlen($this->text);
        while (($at += strcspn($this->text, "()\\ \t\r\n", $at)) < $length) {
            $char = $this->text[$at];
            if ($char === '\\') {
                $at += strspn($this->text, self::ESCAPABLE, $at + 1, 1);
            } elseif ($char === '(') {
                $stack[] = $at;
            } elseif ($char === ')') {
                if ($stack !== []) {
                    $ends[array_pop($stack)] = $at + 1;
                }
            } elseif ($stack !== []) {
                if ($char === ' ' && preg_match(self::TITLE, $this->text, $title, 0, $at) === 1) {
                    $ends[array_pop($stack)] = $at + strlen($title[0]);
                }
                $stack = [];
            }
            $at++;
        }

        return $ends;
    }
}
