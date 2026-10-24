<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\PermissionRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Enums\PermissionColumn;
use App\Enums\PivotColumn;
use App\Enums\TableName;

final class PermissionRepository extends BaseRepository implements PermissionRepositoryInterface
{
    protected function entityClass(): string
    {
        return Permission::class;
    }

    public function findByKey(string $key): ?Permission
    {
        $entity = Permission::query()->where(PermissionColumn::KEY_NAME, $key)->first();

        return $entity instanceof Permission ? $entity : null;
    }

    public function findByExtension(string $extension): EntityCollection
    {
        return Permission::query()->where(PermissionColumn::EXTENSION, $extension)->findAll();
    }

    public function save(Permission $permission): Permission
    {
        return $permission->save();
    }

    public function deleteByExtension(string $extension): void
    {
        $permissions = $this->findByExtension($extension);
        foreach ($permissions as $permission) {
            if (!$permission instanceof Permission) {
                continue;
            }
            $permId = $permission->id();
            if ($permId !== null) {
                $this->connection->table(TableName::ROLE_PERMISSIONS)
                    ->where(PivotColumn::PERMISSION_ID, $permId)
                    ->delete();
                $permission->forceDelete();
            }
        }
    }
}
