<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditLogColumn: string
{
    case ID = 'id';
    case USER_ID = 'user_id';
    case EVENT = 'event';
    case CONTEXT_JSON = 'context_json';
    case IP_ADDRESS = 'ip_address';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    public function label(): string
    {
        return $this->value;
    }
}
