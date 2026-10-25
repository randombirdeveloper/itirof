<?php

declare(strict_types=1);

namespace App\Enums;

enum PasswordResetColumn: string
{
    case ID = 'id';
    case USER_ID = 'user_id';
    case TOKEN_HASH = 'token_hash';
    case EXPIRES_AT = 'expires_at';
    case USED_AT = 'used_at';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    public function label(): string
    {
        return $this->value;
    }
}
