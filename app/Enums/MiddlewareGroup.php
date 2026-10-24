<?php

declare(strict_types=1);

namespace App\Enums;

enum MiddlewareGroup: string
{
    case GLOBAL = 'global';
    case WEB = 'web';
    case API = 'api';

    public function label(): string
    {
        return $this->value;
    }
}
