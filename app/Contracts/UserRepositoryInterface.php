<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findWithRoles(int $id): ?User;

    public function findWithRolesAndPermissions(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function existsByEmail(string $email): bool;

    public function findAllPending(): EntityCollection;

    public function findAllWithRoles(): EntityCollection;

    public function save(User $user): User;

    public function assignRole(int $userId, int $roleId): void;

    public function syncRoles(int $userId, array $roleIds): void;

    public function deleteUser(User $user): void;

    public function count(): int;
}
