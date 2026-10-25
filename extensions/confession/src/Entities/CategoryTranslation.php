<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::CATEGORY_TRANSLATIONS)]
#[Fillable(
    ConfessionColumn::CATEGORY_ID,
    ConfessionColumn::LOCALE,
    ConfessionColumn::NAME,
    ConfessionColumn::DESCRIPTION,
)]
#[Hidden]
final class CategoryTranslation extends BaseEntity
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

    public function categoryId(): int
    {
        $raw = $this->get(ConfessionColumn::CATEGORY_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function locale(): string
    {
        $raw = $this->get(ConfessionColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function name(): string
    {
        $raw = $this->get(ConfessionColumn::NAME);

        return is_string($raw) ? $raw : '';
    }

    public function description(): string
    {
        $raw = $this->get(ConfessionColumn::DESCRIPTION);

        return is_string($raw) ? $raw : '';
    }
}
