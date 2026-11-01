<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\Admin\DeleteUserRequest;
use App\DTO\Request\Admin\SaveUserRequest;
use App\DTO\Response\AdminActionResponse;
use App\Entities\EntityCollection;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\AdminPageName;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\RoleRelation;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;

final readonly class AdminUserManagementService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private PermissionCatalogService $catalog = new PermissionCatalogService(),
        private AuditLoggerInterface $auditLogger = new AuditLogger(),
        private TranslatorInterface $translator = new Translator(),
        private ?AuthServiceInterface $auth = null,
        private ?AuthorizerInterface $authorizer = null,
    ) {}

    public function userFormViewData(?int $userId = null): array
    {
        $user = null;
        $assignedRoleSlugs = [];

        if ($userId !== null) {
            $user = $this->users->findWithRoles($userId);
            if (!$user instanceof User || $user->id() === null) {
                throw new NotFoundException(LangKey::USER_NOT_FOUND);
            }
            $userRoles = $user->relation(UserRelation::ROLES);
            if ($userRoles instanceof EntityCollection) {
                foreach ($userRoles as $userRole) {
                    if ($userRole instanceof Role) {
                        $slug = $userRole->get(RoleColumn::SLUG);
                        if (is_string($slug) && $slug !== '') {
                            $assignedRoleSlugs[] = $slug;
                        }
                    }
                }
            }
        }

        $roleChoices = [];
        foreach ($this->roles->findAllWithPermissionsAndUsers() as $role) {
            if (!$role instanceof Role || $role->id() === null) {
                continue;
            }
            $rawSlug = $role->get(RoleColumn::SLUG);
            $slug = is_string($rawSlug) ? $rawSlug : '';
            $rawNameKey = $role->get(RoleColumn::NAME_KEY);
            $nameKey = is_string($rawNameKey) ? $rawNameKey : '';
            $perms = $role->relation(RoleRelation::PERMISSIONS);
            $permCount = $perms instanceof EntityCollection ? $perms->count() : 0;

            $roleChoices[] = [
                'id' => $role->id(),
                'slug' => $slug,
                'title' => $this->catalog->roleTitle($slug, $nameKey),
                'description' => $this->catalog->roleDescription($slug),
                'permissions_count' => $permCount,
                'checked' => in_array($slug, $assignedRoleSlugs, true),
            ];
        }

        $statusOptions = [];
        foreach (UserStatus::cases() as $statusCase) {
            $statusOptions[$statusCase->value] = $this->translator->get($statusCase->label());
        }

        $localeOptions = [
            Locale::TR->value => 'Türkçe (TR)',
            Locale::EN->value => 'English (EN)',
        ];

        return [
            'page_name' => AdminPageName::USERS->value,
            'page_title' => $user instanceof User
                ? $this->translator->get('theme.admin.user_edit_title')
                : $this->translator->get('theme.admin.user_create_title'),
            'page_icon' => AdminPageName::USERS->icon()->value,
            'is_edit' => $user instanceof User,
            'user' => [
                'id' => $user instanceof User ? $user->id() : null,
                'name' => $user instanceof User ? $user->name() : '',
                'email' => $user instanceof User ? $user->email() : '',
                'status' => $user instanceof User ? $user->status()->value : UserStatus::ACTIVE->value,
                'locale' => $user instanceof User ? $user->locale()->value : Locale::TR->value,
                'roles' => $assignedRoleSlugs,
            ],
            'roles' => $roleChoices,
            'status_options' => $statusOptions,
            'locale_options' => $localeOptions,
        ];
    }

    public function saveUser(SaveUserRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id() ?? 0;
        if ($this->authorizer !== null) {
            $this->authorizer->assertCan($actorId, PermissionKey::USER_UPDATE);
        }

        $roleIds = $this->resolveRoleIds($dto->roles);

        if ($dto->user_id !== null) {
            $user = $this->users->findById($dto->user_id);
            if (!$user instanceof User || $user->id() === null) {
                throw new NotFoundException(LangKey::USER_NOT_FOUND);
            }
            $byEmail = $this->users->findByEmail($dto->email);
            if ($byEmail instanceof User && $byEmail->id() !== $user->id()) {
                throw new ValidationException(['email' => [$this->translator->get(LangKey::VALIDATION_EMAIL)]]);
            }
            if ($actorId > 0 && $actorId === $user->id()) {
                if ($dto->status !== UserStatus::ACTIVE) {
                    throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
                }
                $adminRole = $this->roles->findBySlug('admin');
                if ($adminRole instanceof Role && $adminRole->id() !== null && !in_array((int) $adminRole->id(), $roleIds, true)) {
                    throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
                }
            }
            $user->set(UserColumn::NAME, $dto->name);
            $user->set(UserColumn::EMAIL, $dto->email);
            $user->set(UserColumn::STATUS, $dto->status);
            $user->set(UserColumn::LOCALE, $dto->locale);
            if ($dto->password !== null && $dto->password !== '') {
                $hash = $this->auth !== null
                    ? $this->auth->hashPassword($dto->password)
                    : password_hash($dto->password, PASSWORD_ARGON2ID);
                $user->set(UserColumn::PASSWORD_HASH, $hash);
            }
            $user = $this->users->save($user);
            $actionName = 'user.update';
        } else {
            if ($this->users->findByEmail($dto->email) instanceof User) {
                throw new ValidationException(['email' => [$this->translator->get(LangKey::VALIDATION_EMAIL)]]);
            }
            $rawPassword = $dto->password ?? '';
            $hash = $this->auth !== null
                ? $this->auth->hashPassword($rawPassword)
                : password_hash($rawPassword, PASSWORD_ARGON2ID);
            $user = $this->users->save(new User([
                UserColumn::NAME->value => $dto->name,
                UserColumn::EMAIL->value => $dto->email,
                UserColumn::PASSWORD_HASH->value => $hash,
                UserColumn::STATUS->value => $dto->status,
                UserColumn::LOCALE->value => $dto->locale,
            ]));
            $actionName = 'user.create';
        }

        $userId = (int) $user->id();
        $this->users->syncRoles($userId, $roleIds);
        $this->authorizer?->invalidateUser($userId);

        $this->auditLogger->record(
            SecurityEvent::USER_STATUS_CHANGED,
            $actorId > 0 ? $actorId : null,
            ['target_user_id' => $userId, 'status' => $dto->status->value, 'roles_count' => count($roleIds)],
            $ip,
        );

        return new AdminActionResponse($actionName, (string) $userId, $dto->status->value);
    }

    public function deleteUser(DeleteUserRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $actorId = $this->auth?->currentUser()?->id();
        if ($actorId !== null && $actorId === $dto->user_id) {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
        }
        if ($this->authorizer !== null && $actorId !== null) {
            $this->authorizer->assertCan($actorId, PermissionKey::USER_DELETE);
        }

        $user = $this->users->findById($dto->user_id);
        if (!$user instanceof User || $user->id() === null) {
            throw new NotFoundException(LangKey::USER_NOT_FOUND);
        }

        $email = $user->email();
        $this->users->deleteUser($user);
        $this->authorizer?->invalidateUser($dto->user_id);

        $this->auditLogger->record(
            SecurityEvent::USER_STATUS_CHANGED,
            $actorId,
            ['deleted_user_id' => $dto->user_id, 'email' => $email],
            $ip,
        );

        return new AdminActionResponse('user.delete', (string) $dto->user_id);
    }

    private function resolveRoleIds(array $roles): array
    {
        $ids = [];
        foreach ($roles as $identifier) {
            if (!is_string($identifier) || $identifier === '') {
                continue;
            }
            $role = ctype_digit($identifier)
                ? $this->roles->findById((int) $identifier)
                : $this->roles->findBySlug($identifier);
            if ($role instanceof Role && $role->id() !== null) {
                $ids[] = (int) $role->id();
            }
        }

        return array_values(array_unique($ids));
    }
}
