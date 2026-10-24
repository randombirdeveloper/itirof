<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum PopularPeriod: string
{
    case TODAY = 'today';
    case WEEK = 'week';
    case MONTH = 'month';
    case ALL = 'all';

    public function label(): string
    {
        return match ($this) {
            self::TODAY => ConfessionLang::PERIOD_TODAY->value,
            self::WEEK => ConfessionLang::PERIOD_WEEK->value,
            self::MONTH => ConfessionLang::PERIOD_MONTH->value,
            self::ALL => ConfessionLang::PERIOD_ALL->value,
        };
    }
}
