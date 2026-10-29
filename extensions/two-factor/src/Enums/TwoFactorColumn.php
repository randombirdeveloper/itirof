<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Enums;

enum TwoFactorColumn: string
{
    case ID = 'id';
    case USER_ID = 'user_id';
    case SECRET_CIPHER = 'secret_cipher';
    case IS_CONFIRMED = 'is_confirmed';
    case LAST_USED_WINDOW = 'last_used_window';
    case CONFIRMED_AT = 'confirmed_at';
    case CODE_HASH = 'code_hash';
    case IS_USED = 'is_used';
    case USED_AT = 'used_at';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
