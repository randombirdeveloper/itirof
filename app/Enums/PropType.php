<?php

declare(strict_types=1);

namespace App\Enums;

enum PropType: string
{
    case STRING = 'string';
    case TEXT = 'text';
    case INT = 'int';
    case BOOL = 'bool';
    case ENUM = 'enum';
    case URL = 'url';
    case CHOICE = 'choice';

    public function label(): string
    {
        return $this->value;
    }
}
