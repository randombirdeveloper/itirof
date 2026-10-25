<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthColumn: string
{
    case ID = 'id';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
