<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\PermissionKey;

interface AuthorizerInterface
{
    public function can(int $userId, PermissionKey|string $permission): bool;

    public function assertCan(int $userId, PermissionKey|string $permission): void;

    public function owns(int $actorId, int $ownerId): bool;

    public function assertOwnsOrCan(int $actorId, int $ownerId, PermissionKey|string $permission): void;

    public function assignRole(int $actorId, int $targetUserId, string $roleSlug): void;

    public function invalidateUser(int $userId): void;
}
