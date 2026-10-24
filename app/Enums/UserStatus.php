<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case BANNED = 'banned';
    case UPDATED = 'updated';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => LangKey::USER_STATUS_PENDING->value,
            self::ACTIVE => LangKey::USER_STATUS_ACTIVE->value,
            self::BANNED => LangKey::USER_STATUS_BANNED->value,
            self::UPDATED => LangKey::USER_STATUS_UPDATED->value,
        };
    }
}
