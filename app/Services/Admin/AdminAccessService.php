<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuditLogRepositoryInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\Admin\AssignRolePermissionsRequest;
use App\DTO\Request\Admin\UpdateUserStatusRequest;
use App\DTO\Response\AdminActionResponse;
use App\Entities\AuditLog;
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\AdminPageName;
use App\Enums\AuditLogColumn;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\RoleRelation;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use App\Repositories\AuditLogRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;

final readonly class AdminAccessService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private AuditLogRepositoryInterface $auditLogs = new AuditLogRepository(),
        private AuditLoggerInterface $auditLogger = new AuditLogger(),
        private TranslatorInterface $translator = new Translator(),
        private ?AuthServiceInterface $auth = null,
        private ?AuthorizerInterface $authorizer = null,
        private PermissionCatalogService $catalog = new PermissionCatalogService(),
    ) {}

    public function usersViewData(): array
    {
        $rows = [];
        foreach ($this->users->findAllWithRoles() as $user) {
            if ($user instanceof User && $user->id() !== null) {
                $roleSlugs = [];
                $roleTitles = [];
                $userRoles = $user->relation(UserRelation::ROLES);
                if ($userRoles instanceof EntityCollection) {
                    foreach ($userRoles as $role) {
                        if ($role instanceof Role) {
                            $slug = $role->get(RoleColumn::SLUG);
                            $nameKey = $role->get(RoleColumn::NAME_KEY);
                            if (is_string($slug) && $slug !== '') {
                                $roleSlugs[] = $slug;
                                $roleTitles[] = $this->catalog->roleTitle($slug, is_string($nameKey) ? $nameKey : '');
                            }
                        }
                    }
                }
                $rows[] = [
                    'id' => $user->id(),
                    'name' => $user->name(),
                    'email' => $user->email(),
                    'status' => $user->status()->value,
                    'locale' => $user->locale()->value,
                    'roles' => $roleSlugs,
                    'role_titles' => $roleTitles,
                ];
            }
        }

        $statusOptions = [];
        $filterStatusOptions = ['all' => $this->translator->get('theme.admin.user_filter_all_status')];
        foreach (UserStatus::cases() as $statusCase) {
            $label = $this->translator->get($statusCase->label());
            $statusOptions[$statusCase->value] = $label;
            $filterStatusOptions[$statusCase->value] = $label;
        }

        return [
            'page_name' => AdminPageName::USERS->value,
            'page_title' => $this->translator->get(AdminPageName::USERS->label()),
            'page_icon' => AdminPageName::USERS->icon()->value,
            'users' => $rows,
            'status_options' => $statusOptions,
            'filter_status_options' => $filterStatusOptions,
        ];
    }

    public function updateUserStatus(UpdateUserStatusRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id();
        if ($actorId !== null && $actorId === $dto->user_id) {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
        }

        $user = $this->users->findById($dto->user_id);
        if (!$user instanceof User || $user->id() === null) {
            throw new NotFoundException(LangKey::USER_NOT_FOUND);
        }

        $user->set(UserColumn::STATUS, $dto->status);
        $this->users->save($user);
        $this->authorizer?->invalidateUser($dto->user_id);

        $this->auditLogger->record(
            SecurityEvent::USER_STATUS_CHANGED,
            $actorId,
            ['target_user_id' => $dto->user_id, 'status' => $dto->status->value],
            $ip,
        );

        return new AdminActionResponse('user.status', (string) $dto->user_id, $dto->status->value);
    }

    public function rolesViewData(): array
    {
        $roleRows = [];
        foreach ($this->roles->findAllWithPermissionsAndUsers() as $role) {
            if (!$role instanceof Role || $role->id() === null) {
                continue;
            }
            $permKeys = [];
            $perms = $role->relation(RoleRelation::PERMISSIONS);
            if ($perms instanceof EntityCollection) {
                foreach ($perms as $perm) {
                    if ($perm instanceof Permission) {
                        $k = $perm->get(PermissionColumn::KEY_NAME);
                        if (is_string($k) && $k !== '') {
                            $permKeys[] = $k;
                        }
                    }
                }
            }
            $usersRel = $role->relation(RoleRelation::USERS);
            $usersCount = $usersRel instanceof EntityCollection ? $usersRel->count() : 0;
            $rawSlug = $role->get(RoleColumn::SLUG);
            $slug = is_string($rawSlug) ? $rawSlug : '';
            $rawNameKey = $role->get(RoleColumn::NAME_KEY);
            $nameKey = is_string($rawNameKey) ? $rawNameKey : '';

            $roleRows[] = [
                'id' => $role->id(),
                'slug' => $slug,
                'name_key' => $nameKey,
                'name' => $this->catalog->roleTitle($slug, $nameKey),
                'description' => $this->catalog->roleDescription($slug),
                'users_count' => $usersCount,
                'permissions_count' => count($permKeys),
                'is_system' => $slug === 'admin',
                'permissions' => $permKeys,
            ];
        }

        return [
            'page_name' => AdminPageName::ROLES->value,
            'page_title' => $this->translator->get(AdminPageName::ROLES->label()),
            'page_icon' => AdminPageName::ROLES->icon()->value,
            'roles' => $roleRows,
            'permission_options' => $this->permissionOptionsMap(),
        ];
    }

    public function grantRolePermission(AssignRolePermissionsRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id() ?? 0;
        if ($this->authorizer !== null) {
            $this->authorizer->assertCan($actorId, PermissionKey::ROLE_MANAGE);
            $this->authorizer->assertCan($actorId, $dto->permission_key);
        }

        if ($this->roles->findById($dto->role_id) === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $perm = $this->permissions->findByKey($dto->permission_key);
        if (!$perm instanceof Permission || $perm->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $this->roles->grantPermission($dto->role_id, $perm->id());
        if ($this->authorizer !== null) {
            foreach ($this->users->findAllWithRoles() as $user) {
                if ($user instanceof User && $user->id() !== null) {
                    $this->authorizer->invalidateUser($user->id());
                }
            }
        }

        $this->auditLogger->record(
            SecurityEvent::ROLE_ASSIGNED,
            $actorId > 0 ? $actorId : null,
            ['role_id' => $dto->role_id, 'permission' => $dto->permission_key],
            $ip,
        );

        return new AdminActionResponse('role.permission.grant', (string) $dto->role_id);
    }

    public function auditLogsViewData(string $search = '', string $eventFilter = 'all'): array
    {
        $rows = [];
        $needle = mb_strtolower(trim($search));
        $normalizedEvent = trim($eventFilter) !== '' ? trim($eventFilter) : 'all';
        $eventOptions = [
            'all' => $this->translator->get('theme.admin.audit_filter_all_events'),
        ];
        foreach (SecurityEvent::cases() as $secEvent) {
            $eventOptions[$secEvent->value] = $this->translator->get($secEvent->value);
        }
        foreach ($this->auditLogs->findRecent(100) as $log) {
            if ($log instanceof AuditLog && $log->id() !== null) {
                $rawEvent = $log->get(AuditLogColumn::EVENT);
                $rawIp = $log->get(AuditLogColumn::IP_ADDRESS);
                $rawCreated = $log->get(AuditLogColumn::CREATED_AT);
                $rawContext = $log->get(AuditLogColumn::CONTEXT_JSON);
                $actorId = $log->get(AuditLogColumn::USER_ID);
                $eventStr = is_string($rawEvent) ? $rawEvent : '';
                $ipStr = is_string($rawIp) ? $rawIp : '';
                $contextStr = is_string($rawContext) ? $rawContext : '';
                if ($eventStr !== '' && !isset($eventOptions[$eventStr])) {
                    $eventOptions[$eventStr] = $this->translator->get($eventStr);
                }
                if ($normalizedEvent !== 'all' && $eventStr !== $normalizedEvent) {
                    continue;
                }
                if ($needle !== '') {
                    $actorStr = is_scalar($actorId) ? (string) $actorId : '';
                    $haystack = mb_strtolower($log->id() . ' ' . $eventStr . ' ' . $this->translator->get($eventStr) . ' ' . $actorStr . ' ' . $ipStr . ' ' . $contextStr);
                    if (!str_contains($haystack, $needle)) {
                        continue;
                    }
                }
                $rows[] = [
                    'id' => $log->id(),
                    'event' => $eventStr,
                    'actor_id' => $actorId,
                    'ip_address' => $ipStr,
                    'created_at' => is_string($rawCreated) ? $rawCreated : '',
                    'context_json' => $contextStr,
                ];
            }
        }

        return [
            'page_name' => AdminPageName::AUDIT_LOGS->value,
            'page_title' => $this->translator->get(AdminPageName::AUDIT_LOGS->label()),
            'page_icon' => AdminPageName::AUDIT_LOGS->icon()->value,
            'audit_logs' => $rows,
            'filter_event_options' => $eventOptions,
            'filter_q' => $search,
            'filter_event' => $normalizedEvent,
        ];
    }

    private function permissionOptionsMap(): array
    {
        $options = [];
        foreach (PermissionKey::cases() as $case) {
            $options[$case->value] = $case->value;
        }
        foreach ($this->permissions->findAllOrdered() as $perm) {
            if ($perm instanceof Permission) {
                $k = $perm->get(PermissionColumn::KEY_NAME);
                if (is_string($k) && $k !== '') {
                    $options[$k] = $k;
                }
            }
        }

        return $options;
    }
}
