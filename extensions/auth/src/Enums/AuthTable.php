<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthTable: string
{
    case SETTINGS = 'au_settings';

    public function label(): string
    {
        return $this->value;
    }
}
