<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case NAME_KEY = 'name_key';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
