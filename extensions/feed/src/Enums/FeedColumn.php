<?php

declare(strict_types=1);

namespace Extensions\Feed\Enums;

enum FeedColumn: string
{
    case ID = 'id';
    case SETTING_KEY = 'setting_key';
    case VALUE = 'value';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
