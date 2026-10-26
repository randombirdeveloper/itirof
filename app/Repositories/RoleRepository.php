<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ConnectionInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\Role;
use App\Enums\RoleColumn;
use App\Enums\RoleRelation;

final class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    public function __construct(
        ?ConnectionInterface $connection = null,
        private readonly RolePermissionRepository $rolePermissions = new RolePermissionRepository(),
    ) {
        parent::__construct($connection);
    }

    protected function entityClass(): string
    {
        return Role::class;
    }

    public function findById(int $id): ?Role
    {
        $entity = $this->find($id);

        return $entity instanceof Role ? $entity : null;
    }

    public function findBySlug(string $slug): ?Role
    {
        $entity = $this->query()->where(RoleColumn::SLUG, $slug)->first();

        return $entity instanceof Role ? $entity : null;
    }

    public function findAllWithPermissions(): EntityCollection
    {
        return $this->query()->with([RoleRelation::PERMISSIONS])->findAll();
    }

    public function save(Role $role): Role
    {
        return $role->save();
    }

    public function grantPermission(int $roleId, int $permissionId): void
    {
        $this->rolePermissions->grant($roleId, $permissionId);
    }

    public function revokePermission(int $roleId, int $permissionId): void
    {
        $this->rolePermissions->revoke($roleId, $permissionId);
    }
}
