<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionPermission: string
{
    case VIEW = 'confession.view';
    case MODERATE = 'confession.moderate';
    case SETTINGS = 'confession.settings';

    public function label(): string
    {
        return $this->value;
    }
}
