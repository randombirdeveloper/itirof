<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::TAGS)]
#[Fillable(
    ConfessionColumn::SLUG,
    ConfessionColumn::NAME,
    ConfessionColumn::USAGE_COUNT,
)]
#[Hidden]
final class Tag extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $raw = $this->get(ConfessionColumn::SLUG);

        return is_string($raw) ? $raw : '';
    }

    public function name(): string
    {
        $raw = $this->get(ConfessionColumn::NAME);

        return is_string($raw) ? $raw : '';
    }

    public function usageCount(): int
    {
        $raw = $this->get(ConfessionColumn::USAGE_COUNT);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }
}
