<?php

declare(strict_types=1);

namespace App\Enums;

enum ViewKey: string
{
    case USER = 'user';
    case STATUS = 'status';
    case LOCALE = 'locale';
    case TITLE = 'title';
    case CSRF_TOKEN = 'csrf_token';
    public function label(): string
    {
        return $this->value;
    }
}
