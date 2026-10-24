<?php

declare(strict_types=1);

namespace App\Enums;

enum ExtensionColumn: string
{
    case ID = 'id';
    case NAME = 'name';
    case EXTENSION_VERSION = 'extension_version';
    case STATUS = 'status';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
