<?php

declare(strict_types=1);

namespace App\Enums;

enum RouteParam: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case LOCALE = 'locale';

    public function label(): string
    {
        return $this->value;
    }
}
