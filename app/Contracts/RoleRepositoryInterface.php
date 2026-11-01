<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\Role;

interface RoleRepositoryInterface
{
    public function findById(int $id): ?Role;

    public function findWithPermissions(int $id): ?Role;

    public function findBySlug(string $slug): ?Role;

    public function findAllWithPermissions(): EntityCollection;

    public function findAllWithPermissionsAndUsers(): EntityCollection;

    public function save(Role $role): Role;

    public function grantPermission(int $roleId, int $permissionId): void;

    public function revokePermission(int $roleId, int $permissionId): void;

    public function syncPermissions(int $roleId, array $permissionIds): void;

    public function deleteRole(Role $role): void;

    public function count(): int;
}
