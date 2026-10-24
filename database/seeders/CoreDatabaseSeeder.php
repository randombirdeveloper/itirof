<?php

declare(strict_types=1);

use App\Contracts\SeederInterface;
use App\Entities\Permission;
use App\Entities\Role;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\RoleColumn;
use App\Repositories\RoleRepository;

return new class implements SeederInterface {
    public function run(): void
    {
        $roleRepo = new RoleRepository();
        $existingAdmin = $roleRepo->findBySlug('admin');
        if ($existingAdmin !== null) {
            return;
        }

        $adminRole = (new Role())->fill([
            RoleColumn::SLUG->value => 'admin',
            RoleColumn::NAME_KEY->value => LangKey::COMMON_STATUS_OK->value,
        ])->save();

        $perm = (new Permission())->fill([
            PermissionColumn::KEY_NAME->value => 'user.view',
            PermissionColumn::EXTENSION->value => null,
        ])->save();

        if ($adminRole->id() !== null && $perm->id() !== null) {
            $roleRepo->grantPermission($adminRole->id(), $perm->id());
        }
    }
};
