<?php

declare(strict_types=1);

namespace App\Enums;

enum ViewName: string
{
    case LAYOUT = 'layout.twig';
    case HOME = 'home.twig';
    case USER_SHOW = 'user/show.twig';
    public function label(): string
    {
        return $this->value;
    }
}
