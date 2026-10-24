<?php

declare(strict_types=1);

namespace App\Enums;

enum Environment: string
{
    case LOCAL = 'local';
    case TESTING = 'testing';
    case PRODUCTION = 'production';

    public function label(): string
    {
        return match ($this) {
            self::LOCAL => LangKey::ENV_LOCAL->value,
            self::TESTING => LangKey::ENV_TESTING->value,
            self::PRODUCTION => LangKey::ENV_PRODUCTION->value,
        };
    }
}
