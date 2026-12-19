<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

/**
 * Rows inside a code fence, its closing line included, for the patterns that
 * read the document line by line.
 */
final class FencedLines
{
    /**
     * @param array<int, string> $lines
     *
     * @return array<int, true>
     */
    public static function of(array $lines): array
    {
        $fenced = [];
        $fence = null;
        foreach ($lines as $row => $line) {
            $bare = rtrim(ltrim($line, " \t>"), "\r");
            if ($fence !== null) {
                $fenced[$row] = true;
                if (LineShape::bareRun($bare, '`', strlen($fence))) {
                    $fence = null;
                }

                continue;
            }
            if (preg_match('/^(`{3,})/', $bare, $m)) {
                $fence = $m[1];
            }
        }

        return $fenced;
    }
}
