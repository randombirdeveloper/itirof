<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Entities\Role;
use App\Enums\CacheKey;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleRelation;
use App\Enums\SecurityEvent;
use App\Enums\UserRelation;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;

final readonly class Authorizer implements AuthorizerInterface
{
    public function __construct(
        private CacheStoreInterface $cache,
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private AuditLoggerInterface $audit = new AuditLogger(),
    ) {}

    public function can(int $userId, PermissionKey|string $permission): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $targetKey = $permission instanceof PermissionKey ? $permission->value : $permission;
        if ($targetKey === '') {
            return false;
        }

        $permissions = $this->userPermissionKeys($userId);

        return in_array($targetKey, $permissions, true);
    }

    public function assertCan(int $userId, PermissionKey|string $permission): void
    {
        $targetKey = $permission instanceof PermissionKey ? $permission->value : $permission;
        if (!$this->can($userId, $targetKey)) {
            $this->audit->record(SecurityEvent::PERMISSION_DENIED, $userId > 0 ? $userId : null, [
                'permission' => $targetKey,
            ]);

            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN, ['permission' => $targetKey]);
        }
    }

    public function owns(int $actorId, int $ownerId): bool
    {
        return $actorId > 0 && $ownerId > 0 && $actorId === $ownerId;
    }

    public function assertOwnsOrCan(int $actorId, int $ownerId, PermissionKey|string $permission): void
    {
        if ($this->owns($actorId, $ownerId)) {
            return;
        }

        $this->assertCan($actorId, $permission);
    }

    public function assignRole(int $actorId, int $targetUserId, string $roleSlug): void
    {
        $this->assertCan($actorId, PermissionKey::ROLE_ASSIGN);
        if ($actorId === $targetUserId) {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN, ['role' => $roleSlug]);
        }
        if ($this->users->findById($targetUserId) === null) {
            throw new NotFoundException(LangKey::USER_NOT_FOUND);
        }

        $role = $this->roles->findBySlug($roleSlug);
        $roleId = $role?->id();
        if ($role === null || $roleId === null) {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN, ['role' => $roleSlug]);
        }

        $rolePermissions = $this->rolePermissionKeys($role);
        $actorPermissions = $this->userPermissionKeys($actorId);

        foreach ($rolePermissions as $requiredPerm) {
            if (!in_array($requiredPerm, $actorPermissions, true)) {
                $this->audit->record(SecurityEvent::PERMISSION_DENIED, $actorId, [
                    'reason' => 'privilege_escalation_blocked',
                    'role' => $roleSlug,
                    'missing_permission' => $requiredPerm,
                ]);

                throw new AuthorizationException(LangKey::ERROR_FORBIDDEN, ['role' => $roleSlug]);
            }
        }

        $this->users->assignRole($targetUserId, $roleId);
        $this->invalidateUser($targetUserId);

        $this->audit->record(SecurityEvent::ROLE_ASSIGNED, $actorId, [
            'target_user_id' => $targetUserId,
            'role' => $roleSlug,
        ]);
    }

    public function invalidateUser(int $userId): void
    {
        $this->cache->deleteScoped(CacheKey::USER_PERMISSIONS, (string) $userId);
    }

    private function userPermissionKeys(int $userId): array
    {
        $cached = $this->cache->getScoped(CacheKey::USER_PERMISSIONS, (string) $userId);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_string'));
        }

        $user = $this->users->findWithRolesAndPermissions($userId);
        if ($user === null || $user->status() !== UserStatus::ACTIVE) {
            return [];
        }

        $roles = $user->relation(UserRelation::ROLES);
        if (!$roles instanceof EntityCollection) {
            return [];
        }

        $keys = [];
        foreach ($roles as $role) {
            if ($role instanceof Role) {
                foreach ($this->rolePermissionKeys($role) as $permKey) {
                    if (is_string($permKey)) {
                        $keys[$permKey] = true;
                    }
                }
            }
        }

        $list = array_keys($keys);
        $this->cache->setScoped(CacheKey::USER_PERMISSIONS, (string) $userId, $list, 600);

        return $list;
    }

    private function rolePermissionKeys(Role $role): array
    {
        $permissions = $role->relation(RoleRelation::PERMISSIONS);
        if (!$permissions instanceof EntityCollection) {
            return [];
        }

        $keys = [];
        foreach ($permissions as $permission) {
            if ($permission instanceof Permission) {
                $key = $permission->get(PermissionColumn::KEY_NAME);
                if (is_string($key) && $key !== '') {
                    $keys[] = $key;
                }
            }
        }

        return array_values(array_unique($keys));
    }
}
