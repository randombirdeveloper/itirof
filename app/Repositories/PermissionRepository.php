<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ConnectionInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Enums\PermissionColumn;

final class PermissionRepository extends BaseRepository implements PermissionRepositoryInterface
{
    public function __construct(
        ?ConnectionInterface $connection = null,
        private readonly RolePermissionRepository $rolePermissions = new RolePermissionRepository(),
    ) {
        parent::__construct($connection);
    }

    protected function entityClass(): string
    {
        return Permission::class;
    }

    public function findByKey(string $key): ?Permission
    {
        $entity = $this->query()->where(PermissionColumn::KEY_NAME, $key)->first();

        return $entity instanceof Permission ? $entity : null;
    }

    public function findByExtension(string $extension): EntityCollection
    {
        return $this->query()->where(PermissionColumn::EXTENSION, $extension)->findAll();
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()->orderBy(PermissionColumn::KEY_NAME)->findAll();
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
                $this->rolePermissions->deleteByPermissionId($permId);
                $permission->forceDelete();
            }
        }
    }
}
