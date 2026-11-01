<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ConnectionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\User;
use App\Enums\RoleRelation;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;

final class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(
        ?ConnectionInterface $connection = null,
        private readonly UserRoleRepository $userRoles = new UserRoleRepository(),
    ) {
        parent::__construct($connection);
    }

    protected function entityClass(): string
    {
        return User::class;
    }

    public function findById(int $id): ?User
    {
        $entity = $this->query()->find($id);

        return $entity instanceof User ? $entity : null;
    }

    public function findWithRoles(int $id): ?User
    {
        $entity = $this->query()->with([UserRelation::ROLES])->find($id);

        return $entity instanceof User ? $entity : null;
    }

    public function findWithRolesAndPermissions(int $id): ?User
    {
        $entity = $this->query()
            ->with([UserRelation::ROLES->value . '.' . RoleRelation::PERMISSIONS->value])
            ->find($id);

        return $entity instanceof User ? $entity : null;
    }

    public function findByEmail(string $email): ?User
    {
        $entity = $this->query()->where(UserColumn::EMAIL, $email)->first();
        if (!$entity instanceof User) {
            $entity = $this->query()->where(UserColumn::NAME, $email)->first();
        }

        return $entity instanceof User ? $entity : null;
    }

    public function existsByEmail(string $email): bool
    {
        return $this->query()->where(UserColumn::EMAIL, $email)->count() > 0;
    }

    public function findAllPending(): EntityCollection
    {
        return $this->query()
            ->where(UserColumn::STATUS, UserStatus::PENDING)
            ->with([UserRelation::ROLES])
            ->findAll();
    }

    public function findAllWithRoles(): EntityCollection
    {
        return $this->query()->with([UserRelation::ROLES])->findAll();
    }

    public function save(User $user): User
    {
        return $user->save();
    }

    public function assignRole(int $userId, int $roleId): void
    {
        $this->userRoles->assign($userId, $roleId);
    }

    public function syncRoles(int $userId, array $roleIds): void
    {
        $this->userRoles->syncForUser($userId, $roleIds);
    }

    public function deleteUser(User $user): void
    {
        $userId = $user->id();
        if ($userId !== null) {
            $this->userRoles->deleteByUserId($userId);
            $user->delete();
        }
    }
}
