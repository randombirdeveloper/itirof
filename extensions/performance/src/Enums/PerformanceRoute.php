<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceRoute: string
{
    case ADMIN_INDEX = 'admin.performance.index';
    case ADMIN_PURGE = 'admin.performance.purge';
    case ADMIN_SETTINGS = 'admin.performance.settings';
    case ACTIONS_BEACON = 'actions.web_vitals';

    public function icon(): string
    {
        return match ($this) {
            self::ADMIN_INDEX => PerformanceIcon::BOLT->value,
            self::ADMIN_PURGE => PerformanceIcon::BROOM->value,
            self::ADMIN_SETTINGS => PerformanceIcon::COGS->value,
            self::ACTIONS_BEACON => PerformanceIcon::CHART->value,
        };
    }

    public function label(): string
    {
        return $this->value;
    }
}
