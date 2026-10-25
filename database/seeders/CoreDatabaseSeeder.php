<?php

declare(strict_types=1);

use App\Contracts\SeederInterface;
use App\Entities\Permission;
use App\Entities\Role;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;

return new class implements SeederInterface {
    public function __construct(
        private readonly RoleRepository $roles = new RoleRepository(),
        private readonly PermissionRepository $permissions = new PermissionRepository(),
    ) {}

    public function run(): void
    {
        $existingAdmin = $this->roles->findBySlug('admin');
        if ($existingAdmin !== null) {
            return;
        }

        $adminRole = $this->roles->save((new Role())->fill([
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
    }
};

