<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Enums\AdminNavGroup;
use App\Enums\LangKey;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use BackedEnum;

final readonly class AdminNavItem
{
    public string $resolvedPageName;
    public string $resolvedRouteName;
    public string $resolvedLabelKey;
    public ?string $resolvedPermission;

    public function __construct(
        public string $key,
        BackedEnum|string $pageName,
        RouteName|BackedEnum|string $routeName,
        LangKey|BackedEnum|string $labelKey,
        public string $iconClass,
        public AdminNavGroup $group = AdminNavGroup::OVERVIEW,
        public int $order = 100,
        PermissionKey|BackedEnum|string|null $permission = null,
        public ?string $extensionNamespace = null,
        public ?string $translationNamespace = null,
        public array $children = [],
        public ?string $badgeText = null,
    ) {
        $this->resolvedPageName = $pageName instanceof BackedEnum ? (string) $pageName->value : $pageName;
        $this->resolvedRouteName = $routeName instanceof BackedEnum ? (string) $routeName->value : $routeName;
        $this->resolvedLabelKey = $labelKey instanceof BackedEnum ? (string) $labelKey->value : $labelKey;
        $this->resolvedPermission = $permission instanceof BackedEnum ? (string) $permission->value : $permission;
    }
}
