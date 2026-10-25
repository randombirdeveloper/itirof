<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::CONFESSION_TAGS)]
#[Fillable(
    ConfessionColumn::CONFESSION_ID,
    ConfessionColumn::TAG_ID,
)]
#[Hidden]
final class ConfessionTag extends BaseEntity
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

    public function confessionId(): int
    {
        $raw = $this->get(ConfessionColumn::CONFESSION_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function tagId(): int
    {
        $raw = $this->get(ConfessionColumn::TAG_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }
}
