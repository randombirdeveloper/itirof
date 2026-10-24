<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\TableName;

#[Table(TableName::ROLES)]
#[Fillable(RoleColumn::SLUG, RoleColumn::NAME_KEY)]
final class Role extends BaseEntity
{
    public function permissions(): Relation
    {
        return $this->belongsToMany(
            Permission::class,
            TableName::ROLE_PERMISSIONS,
            PivotColumn::ROLE_ID,
            PivotColumn::PERMISSION_ID,
        );
    }

    public function users(): Relation
    {
        return $this->belongsToMany(
            User::class,
            TableName::USER_ROLES,
            PivotColumn::ROLE_ID,
            PivotColumn::USER_ID,
        );
    }
}
