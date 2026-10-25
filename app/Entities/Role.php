<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\TableName;

#[Table(TableName::ROLES)]
#[Fillable(RoleColumn::SLUG, RoleColumn::NAME_KEY)]
#[Hidden]
final class Role extends BaseEntity
{
    public function permissions(): Relation
    {
        return $this->belongsToMany(
            Permission::class,
            RolePermission::class,
            PivotColumn::ROLE_ID,
            PivotColumn::PERMISSION_ID,
        );
    }

    public function users(): Relation
    {
        return $this->belongsToMany(
            User::class,
            UserRole::class,
            PivotColumn::ROLE_ID,
            PivotColumn::USER_ID,
        );
    }
}
