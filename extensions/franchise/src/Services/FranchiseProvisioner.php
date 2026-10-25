<?php

declare(strict_types=1);

namespace Extensions\Franchise\Services;

use App\Config\FileConfig;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\MigrationRunner;
use App\Database\SeederRunner;
use App\Entities\ExtensionRecord;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionRegistrar;
use App\Repositories\ExtensionRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RolePermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Repositories\UserRoleRepository;
use App\Support\SiteContext;

final readonly class FranchiseProvisioner
{
    public function __construct(
        private MigrationRunner $migrationRunner = new MigrationRunner(),
        private SiteContextInterface $siteContext = new SiteContext(),
        private FileConfig $fileConfig = new FileConfig(),
        private ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private UserRoleRepository $userRoles = new UserRoleRepository(),
        private RolePermissionRepository $rolePermissions = new RolePermissionRepository(),
        private SeederRunner $seederRunner = new SeederRunner(),
    ) {}

    public function provision(
        int $siteId,
        string $subdomain,
        string $tablePrefix,
        string $ownerEmail,
        string $ownerPassword = '',
        string $rootDomain = 'itirof.com',
    ): int {
        $host = $subdomain . '.' . $rootDomain;

        $result = $this->siteContext->withSite(
            $siteId,
            $subdomain,
            $tablePrefix,
            function () use ($ownerEmail, $ownerPassword): int {
                $this->migrationRunner->migrate();
                $extPerms = $this->migrateAttachedSiteExtensions($this->migrationRunner);
                $this->seederRunner->run();

                return $this->provisionOwnerAndPermissions($ownerEmail, $ownerPassword, $extPerms);
            },
            $host,
        );

        return is_int($result) ? $result : 0;
    }

    private function migrateAttachedSiteExtensions(MigrationRunner $runner): array
    {
        $extPerms = [];
        foreach ($this->extensions->findAllAttached() as $record) {
            if (!$record instanceof ExtensionRecord) {
                continue;
            }
            $slug = $this->registrar->resolveSlug($record->name());
            $manifest = $this->registrar->loadManifest($slug);
            $scope = is_string($manifest['scope'] ?? null) ? $manifest['scope'] : 'site';
            if ($scope === 'platform') {
                continue;
            }
            $migrationsRel = is_string($manifest['migrations'] ?? null) ? $manifest['migrations'] : '';
            if ($migrationsRel !== '') {
                $dir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $migrationsRel);
                if (is_dir($dir)) {
                    $runner->migrate($dir);
                }
            }
            $perms = is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [];
            foreach ($perms as $permKey) {
                if (is_string($permKey) && $permKey !== '') {
                    $extPerms[] = $permKey;
                    if ($this->permissions->findByKey($permKey) === null) {
                        $this->permissions->save(new Permission([
                            PermissionColumn::KEY_NAME->value => $permKey,
                            PermissionColumn::EXTENSION->value => $record->name(),
                        ]));
                    }
                }
            }
        }

        return $extPerms;
    }

    private function provisionOwnerAndPermissions(string $ownerEmail, string $ownerPassword, array $extPerms): int
    {
        $adminRole = $this->roles->findBySlug('admin');
        if (!$adminRole instanceof Role) {
            $adminRole = $this->roles->save(new Role([
                RoleColumn::SLUG->value => 'admin',
                RoleColumn::NAME_KEY->value => 'auth.role.admin',
            ]));
        }
        $roleId = (int) ($adminRole->id() ?? 0);

        $allKeys = array_merge(
            array_map(static fn(PermissionKey $case): string => $case->value, PermissionKey::cases()),
            $extPerms,
        );
        foreach ($allKeys as $permKey) {
            if (!is_string($permKey) || $permKey === '') {
                continue;
            }
            $permission = $this->permissions->findByKey($permKey);
            if (!$permission instanceof Permission) {
                $permission = $this->permissions->save(new Permission([
                    PermissionColumn::KEY_NAME->value => $permKey,
                    PermissionColumn::EXTENSION->value => null,
                ]));
            }
            if ($permission->id() !== null && $roleId > 0) {
                $this->rolePermissions->grant($roleId, $permission->id());
            }
        }

        $email = strtolower(trim($ownerEmail));
        $user = $this->users->findByEmail($email);
        $rawPassword = trim($ownerPassword) !== '' ? trim($ownerPassword) : bin2hex(random_bytes(16));

        if (!$user instanceof User) {
            $user = $this->users->save(new User([
                UserColumn::NAME->value => explode('@', $email)[0] ?: 'owner',
                UserColumn::EMAIL->value => $email,
                UserColumn::PASSWORD_HASH->value => (string) password_hash($rawPassword, PASSWORD_ARGON2ID),
                UserColumn::STATUS->value => UserStatus::ACTIVE->value,
                UserColumn::LOCALE->value => 'tr',
            ]));
        } elseif (trim($ownerPassword) !== '') {
            $user->set(UserColumn::PASSWORD_HASH, (string) password_hash($rawPassword, PASSWORD_ARGON2ID));
            $user = $this->users->save($user);
        }

        $userId = (int) ($user->id() ?? 0);
        if ($userId > 0 && $roleId > 0) {
            $this->userRoles->assign($userId, $roleId);
        }

        return $userId;
    }
}
