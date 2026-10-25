<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Aimoderation\Enums\AimoderationColumn;
use Extensions\Aimoderation\Enums\AimoderationTable;

#[Table(AimoderationTable::VERDICTS)]
#[Fillable(
    AimoderationColumn::CONTENT_HASH,
    AimoderationColumn::PROVIDER,
    AimoderationColumn::MODEL,
    AimoderationColumn::DECISION,
    AimoderationColumn::TOP_CATEGORY,
    AimoderationColumn::MAX_SCORE,
    AimoderationColumn::SCORES_JSON,
    AimoderationColumn::LATENCY_MS,
    AimoderationColumn::VERSION,
)]
#[Hidden]
final class AimoderationVerdict extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function provider(): string
    {
        $val = $this->get(AimoderationColumn::PROVIDER);

        return is_string($val) ? $val : '';
    }

    public function model(): string
    {
        $val = $this->get(AimoderationColumn::MODEL);

        return is_string($val) ? $val : '';
    }

    public function decision(): string
    {
        $val = $this->get(AimoderationColumn::DECISION);

        return is_string($val) ? $val : 'allowed';
    }

    public function topCategory(): string
    {
        $val = $this->get(AimoderationColumn::TOP_CATEGORY);

        return is_string($val) ? $val : '';
    }

    public function maxScore(): int
    {
        $val = $this->get(AimoderationColumn::MAX_SCORE);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function scoresJson(): string
    {
        $val = $this->get(AimoderationColumn::SCORES_JSON);

        return is_string($val) ? $val : '{}';
    }

    public function latencyMs(): int
    {
        $val = $this->get(AimoderationColumn::LATENCY_MS);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function createdAt(): string
    {
        $val = $this->get(AimoderationColumn::CREATED_AT);

        return is_string($val) ? $val : '';
    }
}
