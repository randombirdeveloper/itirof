<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionColumn: string
{
    case ID = 'id';
    case KEY_NAME = 'key_name';
    case EXTENSION = 'extension';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
