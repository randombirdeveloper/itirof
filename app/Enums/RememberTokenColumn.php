<?php

declare(strict_types=1);

namespace App\Enums;

enum RememberTokenColumn: string
{
    case ID = 'id';
    case USER_ID = 'user_id';
    case SELECTOR = 'selector';
    case VALIDATOR_HASH = 'validator_hash';
    case EXPIRES_AT = 'expires_at';
    case LAST_USED_AT = 'last_used_at';
    case IP_ADDRESS = 'ip_address';
    case USER_AGENT_HASH = 'user_agent_hash';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
