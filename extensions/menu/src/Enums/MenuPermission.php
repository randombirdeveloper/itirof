<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuPermission: string
{
    case VIEW = 'menu.view';
    case MANAGE = 'menu.manage';
    public function label(): string
    {
        return $this->value;
    }
}
