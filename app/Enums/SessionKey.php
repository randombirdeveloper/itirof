<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionKey: string
{
    case USER_ID = 'user_id';
    case CSRF_TOKEN = 'csrf_token';
    case LOCALE = 'locale';
    case CREATED_AT = 'created_at';
    case LAST_ACTIVE_AT = 'last_active_at';
    case FLASH_MESSAGE = 'flash_message';
    case FLASH_TYPE = 'flash_type';
    case AUTH_PENDING_USER = 'auth_pending_user';

    public function label(): string
    {
        return $this->value;
    }
}
