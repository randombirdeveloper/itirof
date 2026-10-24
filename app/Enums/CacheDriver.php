<?php

declare(strict_types=1);

namespace App\Enums;

enum CacheDriver: string
{
    case REDIS = 'redis';
    case FILE = 'file';

    public function label(): string
    {
        return match ($this) {
            self::REDIS => LangKey::CACHE_DRIVER_REDIS->value,
            self::FILE => LangKey::CACHE_DRIVER_FILE->value,
        };
    }
}
