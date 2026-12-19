<?php

declare(strict_types=1);

namespace MarkupCarve\TempestHighlight;

use Tempest\Highlight\Pattern;
use Tempest\Highlight\Tokens\TokenTypeEnum;

final readonly class CarveCommentBodyPattern implements Pattern
{
    /**
     * @return array{match?: array<int, array{string, int}>}
     */
    public function match(string $content): array
    {
        $matches = LineShape::commentBodies($content);

        return $matches === [] ? [] : ['match' => $matches];
    }

    public function getTokenType(): TokenTypeEnum
    {
        return TokenTypeEnum::COMMENT;
    }
}
