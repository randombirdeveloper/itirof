<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceColumn: string
{
    case ID = 'id';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case METRIC_NAME = 'metric_name';
    case METRIC_VALUE = 'metric_value';
    case RATING = 'rating';
    case PATH = 'path';
    case DEVICE = 'device';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
