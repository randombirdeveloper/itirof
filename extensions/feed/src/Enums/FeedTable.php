<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedTable: string
{
    case SETTINGS = 'fd_settings';

    public function label(): string
    {
        return $this->value;
    }
}
