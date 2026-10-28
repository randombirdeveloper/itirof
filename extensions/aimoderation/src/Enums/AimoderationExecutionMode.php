<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationExecutionMode: string
{
    case SYNC = 'sync';
    case ASYNC = 'async';

    public function label(): string
    {
        return match ($this) {
            self::SYNC => AimoderationLang::MODE_SYNC->value,
            self::ASYNC => AimoderationLang::MODE_ASYNC->value,
        };
    }
}

