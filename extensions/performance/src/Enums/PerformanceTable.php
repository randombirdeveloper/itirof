<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceTable: string
{
    case SETTINGS = 'pf_settings';
    case METRICS = 'pf_vitals_metrics';

    public function label(): string
    {
        return $this->value;
    }
}
