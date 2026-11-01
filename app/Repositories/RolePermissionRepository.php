<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\RolePermission;
use App\Enums\PivotColumn;

final class RolePermissionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return RolePermission::class;
    }

    public function grant(int $roleId, int $permissionId): RolePermission
    {
        $existing = $this->query()
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->where(PivotColumn::PERMISSION_ID, $permissionId)
            ->first();

        if ($existing instanceof RolePermission) {
            return $existing;
        }

        return (new RolePermission([
            PivotColumn::ROLE_ID->value => $roleId,
            PivotColumn::PERMISSION_ID->value => $permissionId,
        ]))->save();
    }

    public function revoke(int $roleId, int $permissionId): int
    {
        return $this->query()
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->where(PivotColumn::PERMISSION_ID, $permissionId)
            ->forceDelete();
    }

    public function deleteByPermissionId(int $permissionId): int
    {
        return $this->query()
            ->where(PivotColumn::PERMISSION_ID, $permissionId)
            ->forceDelete();
    }

    public function deleteByRoleId(int $roleId): int
    {
        return $this->query()
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->forceDelete();
    }

    public function syncForRole(int $roleId, array $permissionIds): void
    {
        $this->deleteByRoleId($roleId);
        $seen = [];
        foreach ($permissionIds as $permId) {
            if (is_int($permId) && $permId > 0 && !isset($seen[$permId])) {
                $seen[$permId] = true;
                $this->grant($roleId, $permId);
            }
        }
    }
}
