<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceIcon: string
{
    case BOLT = 'bolt';
    case BROOM = 'broom';
    case COGS = 'cogs';
    case CHART = 'chart-line';
    case TACHOMETER = 'tachometer-alt';

    public function label(): string
    {
        return $this->value;
    }
}
