<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuOrientation: string
{
    case HORIZONTAL = 'horizontal';
    case VERTICAL = 'vertical';
    public function label(): string
    {
        return $this->value;
    }
}
