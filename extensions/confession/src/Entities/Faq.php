<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::FAQS)]
#[Fillable(
    ConfessionColumn::GROUP_KEY,
    ConfessionColumn::POSITION,
    ConfessionColumn::IS_ACTIVE,
)]
#[Hidden(ConfessionColumn::DELETED_AT)]
final class Faq extends BaseEntity
{
    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function groupKey(): string
    {
        $raw = $this->get(ConfessionColumn::GROUP_KEY);

        return is_string($raw) ? $raw : 'home';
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
        return $this->hasMany(FaqTranslation::class, ConfessionColumn::FAQ_ID, ConfessionColumn::ID);
    }
}
