<?php

declare(strict_types=1);

namespace Extensions\Example\Enums;

enum ExampleColumn: string
{
    case ID = 'id';
    case CODE = 'code';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    public function label(): string
    {
        return $this->value;
    }
}
