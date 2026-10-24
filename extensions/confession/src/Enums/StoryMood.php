<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum StoryMood: string
{
    case WARM = 'warm';
    case LAVENDER = 'lavender';
    case SAGE = 'sage';
    case SKY = 'sky';
    case PLUM = 'plum';
    case GOLD = 'gold';

    public function label(): string
    {
        return $this->value;
    }
}
