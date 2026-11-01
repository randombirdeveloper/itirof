<?php

declare(strict_types=1);

use App\Contracts\SeederInterface;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;

return new class implements SeederInterface {
    private const array ARGON_OPTIONS = [
        'memory_cost' => 19456,
        'time_cost' => 2,
        'threads' => 1,
    ];

    public function __construct(
        private readonly RoleRepository $roles = new RoleRepository(),
        private readonly PermissionRepository $permissions = new PermissionRepository(),
        private readonly UserRepository $users = new UserRepository(),
    ) {}

    public function run(): void
    {
        $adminRole = $this->roles->findBySlug('admin') ?? $this->roles->save((new Role())->fill([
            RoleColumn::SLUG->value => 'admin',
            RoleColumn::NAME_KEY->value => LangKey::COMMON_STATUS_OK->value,
        ]));

        foreach (PermissionKey::cases() as $permKey) {
            $existing = $this->permissions->findByKey($permKey->value);
            $perm = $existing ?? $this->permissions->save((new Permission())->fill([
                PermissionColumn::KEY_NAME->value => $permKey->value,
                PermissionColumn::EXTENSION->value => null,
            ]));

            if ($adminRole->id() !== null && $perm->id() !== null) {
                $this->roles->grantPermission($adminRole->id(), $perm->id());
            }
        }

        $registrar = new \App\Extensions\ExtensionRegistrar();
        $coreKeys = array_map(static fn(PermissionKey $k): string => $k->value, PermissionKey::cases());
        foreach ($registrar->discoverManifests() as $slug => $manifest) {
            if (!is_string($slug) || !is_array($manifest) || !$registrar->isAttached($slug)) {
                continue;
            }
            $extName = is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug;
            foreach (is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [] as $extPermKey) {
                if (!is_string($extPermKey) || $extPermKey === '' || in_array($extPermKey, $coreKeys, true)) {
                    continue;
                }
                $perm = $this->permissions->findByKey($extPermKey) ?? $this->permissions->save((new Permission())->fill([
                    PermissionColumn::KEY_NAME->value => $extPermKey,
                    PermissionColumn::EXTENSION->value => $extName,
                ]));
                if ($adminRole->id() !== null && $perm->id() !== null) {
                    $this->roles->grantPermission($adminRole->id(), $perm->id());
                }
            }
        }

        if ($adminRole->id() !== null) {
            foreach ($this->permissions->findAllOrdered() as $perm) {
                if ($perm instanceof Permission && $perm->id() !== null) {
                    $this->roles->grantPermission($adminRole->id(), $perm->id());
                }
            }
        }

        $adminUser = $this->users->findByEmail('admin') ?? $this->users->save((new User())->fill([
            UserColumn::NAME->value => 'admin',
            UserColumn::EMAIL->value => 'admin',
            UserColumn::PASSWORD_HASH->value => password_hash('admin', PASSWORD_ARGON2ID, self::ARGON_OPTIONS),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));

        if ($adminUser->id() !== null && $adminRole->id() !== null) {
            $this->users->assignRole($adminUser->id(), $adminRole->id());
        }
    }
};

