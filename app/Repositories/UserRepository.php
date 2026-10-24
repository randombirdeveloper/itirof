<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\UserRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\User;
use App\Enums\PivotColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;

final class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected function entityClass(): string
    {
        return User::class;
    }

    public function findById(int $id): ?User
    {
        $entity = User::find($id);

        return $entity instanceof User ? $entity : null;
    }

    public function findWithRoles(int $id): ?User
    {
        $entity = User::query()->with([UserRelation::ROLES])->find($id);

        return $entity instanceof User ? $entity : null;
    }

    public function findByEmail(string $email): ?User
    {
        $entity = User::query()->where(UserColumn::EMAIL, $email)->first();

        return $entity instanceof User ? $entity : null;
    }

    public function existsByEmail(string $email): bool
    {
        return User::query()->where(UserColumn::EMAIL, $email)->count() > 0;
    }

    public function findAllPending(): EntityCollection
    {
        return User::query()
            ->where(UserColumn::STATUS, UserStatus::PENDING)
            ->with([UserRelation::ROLES])
            ->findAll();
    }

    public function findAllWithRoles(): EntityCollection
    {
        return User::query()->with([UserRelation::ROLES])->findAll();
    }

    public function save(User $user): User
    {
        return $user->save();
    }

    public function assignRole(int $userId, int $roleId): void
    {
        $exists = $this->connection->table(TableName::USER_ROLES)
            ->where(PivotColumn::USER_ID, $userId)
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->count() > 0;

        if (!$exists) {
            $this->connection->table(TableName::USER_ROLES)->insert([
                PivotColumn::USER_ID->value => $userId,
                PivotColumn::ROLE_ID->value => $roleId,
            ]);
        }
    }
}
