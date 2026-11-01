<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\Admin\DeleteRoleRequest;
use App\DTO\Request\Admin\SaveRoleRequest;
use App\DTO\Response\AdminActionResponse;
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\AdminPageName;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\RoleRelation;
use App\Enums\SecurityEvent;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;

final readonly class AdminRoleManagementService
{
    public function __construct(
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private UserRepositoryInterface $users = new UserRepository(),
        private PermissionCatalogService $catalog = new PermissionCatalogService(),
        private AuditLoggerInterface $auditLogger = new AuditLogger(),
        private TranslatorInterface $translator = new Translator(),
        private ?AuthServiceInterface $auth = null,
        private ?AuthorizerInterface $authorizer = null,
    ) {}

    public function roleFormViewData(?int $roleId = null): array
    {
        $role = null;
        $grantedKeys = [];
        $assignedUsers = [];

        if ($roleId !== null) {
            $role = $this->roles->findWithPermissions($roleId);
            if (!$role instanceof Role || $role->id() === null) {
                throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
            }
            $perms = $role->relation(RoleRelation::PERMISSIONS);
            if ($perms instanceof EntityCollection) {
                foreach ($perms as $perm) {
                    if ($perm instanceof Permission) {
                        $k = $perm->get(PermissionColumn::KEY_NAME);
                        if (is_string($k) && $k !== '') {
                            $grantedKeys[] = $k;
                        }
                    }
                }
            }
            $usersRel = $role->relation(RoleRelation::USERS);
            if ($usersRel instanceof EntityCollection) {
                foreach ($usersRel as $userEntity) {
                    if ($userEntity instanceof User && $userEntity->id() !== null) {
                        $assignedUsers[] = [
                            'id' => $userEntity->id(),
                            'name' => $userEntity->name(),
                            'email' => $userEntity->email(),
                            'status' => $userEntity->status()->value,
                        ];
                    }
                }
            }
        }

        $rawSlug = $role instanceof Role ? $role->get(RoleColumn::SLUG) : '';
        $slug = is_string($rawSlug) ? $rawSlug : '';
        $rawNameKey = $role instanceof Role ? $role->get(RoleColumn::NAME_KEY) : '';
        $nameKey = is_string($rawNameKey) ? $rawNameKey : '';

        return [
            'page_name' => AdminPageName::ROLES->value,
            'page_title' => $role instanceof Role
                ? $this->translator->get('theme.admin.role_edit_title')
                : $this->translator->get('theme.admin.role_create_title'),
            'page_icon' => AdminPageName::ROLES->icon()->value,
            'is_edit' => $role instanceof Role,
            'role' => [
                'id' => $role instanceof Role ? $role->id() : null,
                'slug' => $slug,
                'name_key' => $nameKey,
                'title' => $slug !== '' ? $this->catalog->roleTitle($slug, $nameKey) : '',
                'description' => $slug !== '' ? $this->catalog->roleDescription($slug) : '',
                'is_system' => $slug === 'admin',
                'permissions' => $grantedKeys,
                'users_count' => count($assignedUsers),
                'users' => $assignedUsers,
            ],
            'catalog' => $this->catalog->buildCatalog($grantedKeys),
            'filter_options' => [
                'all' => $this->translator->get('theme.admin.role_filter_all'),
                'granted' => $this->translator->get('theme.admin.role_filter_granted'),
                'ungranted' => $this->translator->get('theme.admin.role_filter_ungranted'),
            ],
        ];
    }

    public function saveRole(SaveRoleRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id() ?? 0;
        if ($this->authorizer !== null) {
            $this->authorizer->assertCan($actorId, PermissionKey::ROLE_MANAGE);
        }

        if ($dto->role_id !== null) {
            $role = $this->roles->findById($dto->role_id);
            if (!$role instanceof Role || $role->id() === null) {
                throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
            }
            $currentSlug = $role->get(RoleColumn::SLUG);
            $effectiveSlug = $currentSlug === 'admin' ? 'admin' : $dto->slug;
            $bySlug = $this->roles->findBySlug($effectiveSlug);
            if ($bySlug instanceof Role && $bySlug->id() !== $role->id()) {
                throw new ValidationException(['slug' => [$this->translator->get(LangKey::ERROR_VALIDATION)]]);
            }
            $role->set(RoleColumn::SLUG, $effectiveSlug);
            $role->set(RoleColumn::NAME_KEY, $dto->name_key);
            $role = $this->roles->save($role);
            $actionName = 'role.update';
        } else {
            if ($this->roles->findBySlug($dto->slug) instanceof Role) {
                throw new ValidationException(['slug' => [$this->translator->get(LangKey::ERROR_VALIDATION)]]);
            }
            $role = $this->roles->save(new Role([
                RoleColumn::SLUG->value => $dto->slug,
                RoleColumn::NAME_KEY->value => $dto->name_key,
            ]));
            $actionName = 'role.create';
        }

        $roleId = (int) $role->id();
        $requestedKeys = $dto->permissions;
        if ($role->get(RoleColumn::SLUG) === 'admin') {
            $requestedKeys[] = PermissionKey::ADMIN_ACCESS->value;
            $requestedKeys[] = PermissionKey::ROLE_MANAGE->value;
        }

        $permIds = $this->resolvePermissionIds($requestedKeys);
        $this->roles->syncPermissions($roleId, $permIds);
        $this->invalidateAllUsers();

        $this->auditLogger->record(
            SecurityEvent::ROLE_ASSIGNED,
            $actorId > 0 ? $actorId : null,
            ['role_id' => $roleId, 'slug' => $role->get(RoleColumn::SLUG), 'permissions_count' => count($permIds)],
            $ip,
        );

        return new AdminActionResponse($actionName, (string) $roleId);
    }

    public function deleteRole(DeleteRoleRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id() ?? 0;
        if ($this->authorizer !== null) {
            $this->authorizer->assertCan($actorId, PermissionKey::ROLE_MANAGE);
        }

        $role = $this->roles->findById($dto->role_id);
        if (!$role instanceof Role || $role->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        if ($role->get(RoleColumn::SLUG) === 'admin') {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
        }

        $slug = $role->get(RoleColumn::SLUG);
        $this->roles->deleteRole($role);
        $this->invalidateAllUsers();

        $this->auditLogger->record(
            SecurityEvent::ROLE_ASSIGNED,
            $actorId > 0 ? $actorId : null,
            ['deleted_role_id' => $dto->role_id, 'slug' => is_string($slug) ? $slug : ''],
            $ip,
        );

        return new AdminActionResponse('role.delete', (string) $dto->role_id);
    }

    private function resolvePermissionIds(array $keys): array
    {
        $ids = [];
        foreach ($keys as $key) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            $perm = $this->permissions->findByKey($key);
            if (!$perm instanceof Permission && PermissionKey::tryFrom($key) !== null) {
                $perm = $this->permissions->save(new Permission([
                    PermissionColumn::KEY_NAME->value => $key,
                    PermissionColumn::EXTENSION->value => null,
                ]));
            }
            if ($perm instanceof Permission && $perm->id() !== null) {
                $ids[] = (int) $perm->id();
            }
        }

        return array_values(array_unique($ids));
    }

    private function invalidateAllUsers(): void
    {
        if ($this->authorizer === null) {
            return;
        }
        foreach ($this->users->findAllWithRoles() as $user) {
            if ($user instanceof User && $user->id() !== null) {
                $this->authorizer->invalidateUser($user->id());
            }
        }
    }
}
