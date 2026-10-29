<?php

declare(strict_types=1);

namespace Extensions\Performance\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Performance\Enums\PerformanceColumn;
use Extensions\Performance\Enums\PerformanceTable;

#[Table(PerformanceTable::METRICS)]
#[Fillable(
    PerformanceColumn::METRIC_NAME,
    PerformanceColumn::METRIC_VALUE,
    PerformanceColumn::RATING,
    PerformanceColumn::PATH,
    PerformanceColumn::DEVICE,
)]
#[Hidden]
final class WebVitalsMetric extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return true;
    }

    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function metricName(): string
    {
        $val = $this->get(PerformanceColumn::METRIC_NAME);

        return is_string($val) ? $val : '';
    }

    public function metricValue(): string
    {
        $val = $this->get(PerformanceColumn::METRIC_VALUE);

        return is_string($val) ? $val : '';
    }

    public function rating(): string
    {
        $val = $this->get(PerformanceColumn::RATING);

        return is_string($val) ? $val : '';
    }

    public function path(): string
    {
        $val = $this->get(PerformanceColumn::PATH);

        return is_string($val) ? $val : '';
    }

    public function device(): string
    {
        $val = $this->get(PerformanceColumn::DEVICE);

        return is_string($val) ? $val : '';
    }
}
