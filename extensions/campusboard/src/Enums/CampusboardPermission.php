<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Enums;

enum CampusboardPermission: string
{
    case VIEW = 'campusboard.view';
    case MANAGE = 'campusboard.manage';

    public function label(): string
    {
        return $this->value;
    }
}
