<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\TableName;

#[Table(TableName::USER_ROLES)]
#[Fillable(PivotColumn::USER_ID, PivotColumn::ROLE_ID)]
#[Hidden]
final class UserRole extends BaseEntity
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
}
