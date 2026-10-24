<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ReactionTargetType: string
{
    case CONFESSION = 'confession';
    case COMMENT = 'comment';

    public function label(): string
    {
        return $this->value;
    }
}
