<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Aimoderation\Enums\AimoderationColumn;
use Extensions\Aimoderation\Enums\AimoderationTable;

#[Table(AimoderationTable::USAGE)]
#[Fillable(
    AimoderationColumn::USAGE_DATE,
    AimoderationColumn::PROVIDER,
    AimoderationColumn::REQUEST_COUNT,
    AimoderationColumn::REJECTED_COUNT,
    AimoderationColumn::FLAGGED_COUNT,
    AimoderationColumn::ERROR_COUNT,
    AimoderationColumn::VERSION,
)]
#[Hidden]
final class AimoderationUsage extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function requestCount(): int
    {
        $val = $this->get(AimoderationColumn::REQUEST_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function rejectedCount(): int
    {
        $val = $this->get(AimoderationColumn::REJECTED_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function flaggedCount(): int
    {
        $val = $this->get(AimoderationColumn::FLAGGED_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function errorCount(): int
    {
        $val = $this->get(AimoderationColumn::ERROR_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }
}
