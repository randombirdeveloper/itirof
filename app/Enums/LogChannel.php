<?php

declare(strict_types=1);

namespace App\Enums;

enum LogChannel: string
{
    case APP = 'app';
    case SECURITY = 'security';
    case AUDIT = 'audit';
    case HTTP = 'http';
    case DATABASE = 'database';
    case EXTENSION = 'extension';
    case ERROR = 'error';
    case QUEUE = 'queue';

    public function label(): string
    {
        return match ($this) {
            self::APP => LangKey::LOG_CHANNEL_APP->value,
            self::SECURITY => LangKey::LOG_CHANNEL_SECURITY->value,
            self::AUDIT => LangKey::LOG_CHANNEL_AUDIT->value,
            self::HTTP => LangKey::LOG_CHANNEL_HTTP->value,
            self::DATABASE => LangKey::LOG_CHANNEL_DATABASE->value,
            self::EXTENSION => LangKey::LOG_CHANNEL_EXTENSION->value,
            self::ERROR => LangKey::LOG_CHANNEL_ERROR->value,
            self::QUEUE => LangKey::LOG_CHANNEL_QUEUE->value,
        };
    }
}
