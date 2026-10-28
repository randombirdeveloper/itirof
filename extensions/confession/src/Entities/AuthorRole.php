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

#[Table(ConfessionTable::AUTHOR_ROLES)]
#[Fillable(
    ConfessionColumn::SLUG,
    ConfessionColumn::ICON_CLASS,
    ConfessionColumn::POSITION,
)]
#[Hidden]
final class AuthorRole extends BaseEntity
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

    public function iconClass(): string
    {
        $raw = $this->get(ConfessionColumn::ICON_CLASS);

        return is_string($raw) ? $raw : ConfessionIcon::DEFAULT_ROLE->value;
    }

    public function position(): int
    {
        $raw = $this->get(ConfessionColumn::POSITION);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function translations(): Relation
    {
        return $this->hasMany(AuthorRoleTranslation::class, ConfessionColumn::ROLE_ID, ConfessionColumn::ID);
    }
}
