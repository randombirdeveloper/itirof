<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuMoveDirection: string
{
    case UP = 'up';
    case DOWN = 'down';
    case IN = 'in';
    case OUT = 'out';
    public function label(): string
    {
        return $this->value;
    }
}
