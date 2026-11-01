<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceIcon: string
{
    case BOLT = 'fa-solid fa-bolt';
    case BROOM = 'fa-solid fa-broom';
    case COGS = 'fa-solid fa-gears';
    case CHART = 'fa-solid fa-chart-line';
    case TACHOMETER = 'fa-solid fa-gauge-high';

    public function label(): string
    {
        return $this->value;
    }
}
