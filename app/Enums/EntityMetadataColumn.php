<?php

declare(strict_types=1);

namespace App\Enums;

enum EntityMetadataColumn: string
{
    case ID = 'id';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    case VERSION = 'version';
    public function label(): string
    {
        return $this->value;
    }
}
