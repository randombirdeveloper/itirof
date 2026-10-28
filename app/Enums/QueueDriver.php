<?php

declare(strict_types=1);

namespace App\Enums;

enum QueueDriver: string
{
    case DATABASE = 'database';
    case REDIS = 'redis';
    case SYNC = 'sync';

    public function label(): string
    {
        return match ($this) {
            self::DATABASE => LangKey::QUEUE_DRIVER_DATABASE->value,
            self::REDIS => LangKey::QUEUE_DRIVER_REDIS->value,
            self::SYNC => LangKey::QUEUE_DRIVER_SYNC->value,
        };
    }
}
