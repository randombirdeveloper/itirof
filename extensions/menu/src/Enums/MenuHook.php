<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuHook: string
{
    case RENDER = 'menu.render';
    public function label(): string
    {
        return $this->value;
    }
}
