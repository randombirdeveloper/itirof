<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ReactionType: string
{
    case UPVOTE = 'upvote';
    case HELPFUL = 'helpful';
    case BOOKMARK = 'bookmark';

    public function label(): string
    {
        return $this->value;
    }
}
