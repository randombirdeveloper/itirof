<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::CATEGORIES)]
#[Fillable(
    ConfessionColumn::SLUG,
    ConfessionColumn::ICON_CLASS,
    ConfessionColumn::ACCENT_VARIANT,
    ConfessionColumn::POSITION,
    ConfessionColumn::IS_ACTIVE,
)]
#[Hidden(ConfessionColumn::DELETED_AT)]
final class Category extends BaseEntity
{
    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $raw = $this->get(ConfessionColumn::SLUG);

        return is_string($raw) ? $raw : '';
    }

    public function iconClass(): string
    {
        $raw = $this->get(ConfessionColumn::ICON_CLASS);

        return is_string($raw) ? $raw : ConfessionIcon::DEFAULT_CATEGORY->value;
    }

    public function accentVariant(): string
    {
        $raw = $this->get(ConfessionColumn::ACCENT_VARIANT);

        return is_string($raw) ? $raw : 'coral';
    }

    public function position(): int
    {
        $raw = $this->get(ConfessionColumn::POSITION);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function isActive(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_ACTIVE);
    }

    public function translations(): Relation
    {
        return $this->hasMany(CategoryTranslation::class, ConfessionColumn::CATEGORY_ID, ConfessionColumn::ID);
    }
}
