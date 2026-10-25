<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\UserRole;
use App\Enums\PivotColumn;

final class UserRoleRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return UserRole::class;
    }

    public function existsAssignment(int $userId, int $roleId): bool
    {
        return $this->query()
            ->where(PivotColumn::USER_ID, $userId)
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->count() > 0;
    }

    public function assign(int $userId, int $roleId): UserRole
    {
        $existing = $this->query()
            ->where(PivotColumn::USER_ID, $userId)
            ->where(PivotColumn::ROLE_ID, $roleId)
            ->first();

        if ($existing instanceof UserRole) {
            return $existing;
        }

        return (new UserRole([
            PivotColumn::USER_ID->value => $userId,
            PivotColumn::ROLE_ID->value => $roleId,
        ]))->save();
    }
}
