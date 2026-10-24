<?php

declare(strict_types=1);

namespace App\Enums;

enum UserColumn: string
{
    case ID = 'id';
    case NAME = 'name';
    case EMAIL = 'email';
    case PASSWORD_HASH = 'password_hash';
    case STATUS = 'status';
    case LOCALE = 'locale';
    case EMAIL_VERIFIED_AT = 'email_verified_at';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
