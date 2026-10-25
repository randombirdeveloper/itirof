<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::KVKK_MATRIX_TRANSLATIONS)]
#[Fillable(
    ConfessionColumn::ROW_ID,
    ConfessionColumn::LOCALE,
    ConfessionColumn::DATA_CATEGORY,
    ConfessionColumn::PURPOSE,
    ConfessionColumn::LEGAL_BASIS,
    ConfessionColumn::RETENTION_PERIOD,
)]
#[Hidden]
final class KvkkMatrixTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function rowId(): int
    {
        $raw = $this->get(ConfessionColumn::ROW_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function locale(): string
    {
        $raw = $this->get(ConfessionColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function dataCategory(): string
    {
        $raw = $this->get(ConfessionColumn::DATA_CATEGORY);

        return is_string($raw) ? $raw : '';
    }

    public function purpose(): string
    {
        $raw = $this->get(ConfessionColumn::PURPOSE);

        return is_string($raw) ? $raw : '';
    }

    public function legalBasis(): string
    {
        $raw = $this->get(ConfessionColumn::LEGAL_BASIS);

        return is_string($raw) ? $raw : '';
    }

    public function retentionPeriod(): string
    {
        $raw = $this->get(ConfessionColumn::RETENTION_PERIOD);

        return is_string($raw) ? $raw : '';
    }
}
