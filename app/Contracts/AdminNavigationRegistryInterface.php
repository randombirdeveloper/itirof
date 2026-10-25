<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Extensions\AdminNavItem;

interface AdminNavigationRegistryInterface
{
    public function register(AdminNavItem $item): void;

    public function all(): array;

    public function find(string $key): ?AdminNavItem;

    public function removeByExtension(string $extensionNamespace): void;
}
