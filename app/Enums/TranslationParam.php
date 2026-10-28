<?php

declare(strict_types=1);

namespace App\Enums;

enum TranslationParam: string
{
    case FIELD = 'field';
    case MIN = 'min';
    case MAX = 'max';
    case NAME = 'name';
    case LOCALE = 'locale';
    case COMMAND = 'command';
    case MINUTES = 'minutes';
    case COUNT = 'count';
    public function label(): string
    {
        return $this->value;
    }
}
