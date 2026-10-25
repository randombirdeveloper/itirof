<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationTable: string
{
    case SETTINGS = 'am_settings';
    case VERDICTS = 'am_verdicts';
    case USAGE = 'am_usage';

    public function label(): string
    {
        return $this->value;
    }
}
