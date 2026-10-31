<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionSort: string
{
    case LATEST = 'latest';
    case POPULAR = 'popular';
    case DISCUSSED = 'discussed';

    public function label(): string
    {
        return $this->value;
    }
}
