<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\RoleRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\Role;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\RoleRelation;
use App\Enums\TableName;

final class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    protected function entityClass(): string
    {
        return Role::class;
    }

    public function findBySlug(string $slug): ?Role
    {
        $entity = Role::query()->where(RoleColumn::SLUG, $slug)->first();

        return $entity instanceof Role ? $entity : null;
    }

    public function findAllWithPermissions(): EntityCollection
    {
        return Role::query()->with([RoleRelation::PERMISSIONS])->findAll();
    }

    public function save(Role $role): Role
    {
        return $role->save();
    }

    public function grantPermission(int $roleId, int $permissionId): void
    {
        $exists = $this->connection->table(TableName::ROLE_PERMISSIONS)
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->where(PivotColumn::PERMISSION_ID, $permissionId)
            ->count() > 0;

        if (!$exists) {
            $this->connection->table(TableName::ROLE_PERMISSIONS)->insert([
                PivotColumn::ROLE_ID->value => $roleId,
                PivotColumn::PERMISSION_ID->value => $permissionId,
            ]);
        }
    }
}
