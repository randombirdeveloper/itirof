<?php

declare(strict_types=1);

namespace Extensions\Performance\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Performance\Enums\PerformanceColumn;
use Extensions\Performance\Enums\PerformanceTable;

#[Table(PerformanceTable::SETTINGS)]
#[Fillable(
    PerformanceColumn::SETTING_KEY,
    PerformanceColumn::SETTING_VALUE,
)]
#[Hidden]
final class PerformanceSetting extends BaseEntity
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

    public function key(): string
    {
        $val = $this->get(PerformanceColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function value(): ?string
    {
        $val = $this->get(PerformanceColumn::SETTING_VALUE);

        return is_string($val) ? $val : null;
    }
}
