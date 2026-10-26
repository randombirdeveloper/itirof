<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\Permission;

interface PermissionRepositoryInterface
{
    public function findByKey(string $key): ?Permission;

    public function findByExtension(string $extension): EntityCollection;

    public function findAllOrdered(): EntityCollection;

    public function save(Permission $permission): Permission;

    public function deleteByExtension(string $extension): void;
}
