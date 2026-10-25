<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\TableName;

#[Table(TableName::ROLE_PERMISSIONS)]
#[Fillable(PivotColumn::ROLE_ID, PivotColumn::PERMISSION_ID)]
#[Hidden]
final class RolePermission extends BaseEntity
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
