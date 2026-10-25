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

#[Table(ConfessionTable::KVKK_MATRIX_ROWS)]
#[Fillable(
    ConfessionColumn::POSITION,
    ConfessionColumn::IS_ACTIVE,
)]
#[Hidden]
final class KvkkMatrixRow extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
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
        return $this->hasMany(KvkkMatrixTranslation::class, ConfessionColumn::ROW_ID, ConfessionColumn::ID);
    }
}
