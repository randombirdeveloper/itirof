<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Config\FileConfig;
use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\TranslatorInterface;
use App\Entities\Permission;
use App\Enums\AdminIcon;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\AdminNavItem;
use App\Extensions\ExtensionRegistrar;
use App\I18n\Translator;
use App\Repositories\PermissionRepository;

final readonly class PermissionCatalogService
{
    public function __construct(
        private PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private TranslatorInterface $translator = new Translator(),
        private AdminNavigationRegistryInterface $adminNavigation = new AdminNavigationRegistry(),
        private FileConfig $fileConfig = new FileConfig(),
    ) {
        if (!$this->translator->has('theme.admin.role_matrix')) {
            $langDir = $this->fileConfig->path(FileConfig::THEMES, 'admin-default/resources/lang');
            if (is_dir($langDir)) {
                $this->translator->registerNamespace('theme.admin-default', $langDir);
            }
        }
    }

    public function buildCatalog(array $grantedKeys = []): array
    {
        $grantedMap = array_fill_keys(array_values(array_filter($grantedKeys, 'is_string')), true);
        $manifests = $this->registrar->discoverManifests();
        $navByNamespace = [];
        foreach ($this->adminNavigation->all() as $item) {
            if ($item instanceof AdminNavItem && $item->extensionNamespace !== null && !isset($navByNamespace[$item->extensionNamespace])) {
                $navByNamespace[$item->extensionNamespace] = $item;
            }
        }

        $categoriesMeta = $this->categoryDefinitions();
        $grouped = [];
        foreach (array_keys($categoriesMeta) as $catKey) {
            $grouped[$catKey] = [];
        }

        $seenKeys = [];
        foreach (PermissionKey::cases() as $coreCase) {
            $key = $coreCase->value;
            $seenKeys[$key] = true;
            $catKey = $this->resolveCoreCategory($coreCase);
            $catMeta = $this->categoryMeta($catKey, $categoriesMeta);
            $grouped[$catKey][] = $this->buildPermissionEntry($key, $catKey, $catMeta, 'core', $this->translator->get('theme.admin.module_core'), $catMeta['icon'], isset($grantedMap[$key]));
        }

        $extMetaByPerm = [];
        foreach ($manifests as $slug => $manifest) {
            if (!is_string($slug) || !is_array($manifest)) {
                continue;
            }
            $catKey = $this->resolveManifestCategory($slug, $manifest);
            $catMeta = $this->categoryMeta($catKey, $categoriesMeta);
            $ns = is_string($manifest['namespace'] ?? null) ? $manifest['namespace'] : '';
            $navItem = $ns !== '' ? ($navByNamespace[$ns] ?? null) : null;
            $modTitle = $this->resolveModuleTitle($slug, $manifest, $navItem);
            $modIcon = $navItem instanceof AdminNavItem ? $navItem->iconClass : $catMeta['icon'];

            foreach (is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [] as $permKey) {
                if (is_string($permKey) && $permKey !== '' && !isset($seenKeys[$permKey])) {
                    $seenKeys[$permKey] = true;
                    $extMetaByPerm[$permKey] = true;
                    $grouped[$catKey][] = $this->buildPermissionEntry($permKey, $catKey, $catMeta, $slug, $modTitle, $modIcon, isset($grantedMap[$permKey]));
                }
            }
        }

        foreach ($this->permissions->findAllOrdered() as $perm) {
            if (!$perm instanceof Permission) {
                continue;
            }
            $key = $perm->get(PermissionColumn::KEY_NAME);
            if (!is_string($key) || $key === '' || isset($seenKeys[$key]) || isset($extMetaByPerm[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $parts = explode('.', $key);
            $prefix = $parts[0];
            $action = $parts[1] ?? 'manage';
            $catKey = match (true) {
                in_array($prefix, ['auth', 'user', 'role', 'security'], true) || in_array($action, ['access', 'assign'], true) => 'access',
                in_array($prefix, ['system', 'backup', 'seo', 'feed', 'performance'], true) || $action === 'settings' => 'system',
                in_array($prefix, ['moderation', 'report', 'appeal'], true) || $action === 'moderate' => 'moderation',
                in_array($prefix, ['content', 'media', 'menu', 'page', 'story'], true) || in_array($action, ['publish', 'upload', 'edit'], true) => 'content',
                default => 'community',
            };
            $catMeta = $this->categoryMeta($catKey, $categoriesMeta);
            $grouped[$catKey][] = $this->buildPermissionEntry($key, $catKey, $catMeta, $prefix, ucfirst($prefix), $catMeta['icon'], isset($grantedMap[$key]));
        }

        $categories = [];
        $flat = [];
        $totalGranted = 0;
        $activeCategoriesCount = 0;
        foreach (array_keys($categoriesMeta) as $catKey) {
            if (!is_string($catKey) || ($grouped[$catKey] ?? []) === []) {
                continue;
            }
            $meta = $this->categoryMeta($catKey, $categoriesMeta);
            $items = $grouped[$catKey];
            $grantedInCat = 0;
            foreach ($items as $it) {
                if (($it['granted'] ?? false) === true) {
                    $grantedInCat++;
                }
                $flat[] = $it;
            }
            if ($grantedInCat > 0) {
                $activeCategoriesCount++;
            }
            $totalGranted += $grantedInCat;
            $categories[$catKey] = ['key' => $catKey, 'title' => $meta['title'], 'subtitle' => $meta['subtitle'], 'description' => $meta['subtitle'], 'icon' => $meta['icon'], 'total_count' => count($items), 'granted_count' => $grantedInCat, 'permissions' => $items];
        }

        return ['categories' => $categories, 'permissions' => $flat, 'total_count' => count($flat), 'granted_count' => $totalGranted, 'categories_count' => count($categories), 'active_categories_count' => $activeCategoriesCount];
    }

    public function roleTitle(string $slug, string $nameKey): string
    {
        $slugKey = 'theme.admin.role_title_' . strtolower($slug);
        if ($this->translator->has($slugKey)) {
            return $this->translator->get($slugKey);
        }
        if ($nameKey !== '' && $nameKey !== 'common.status.ok') {
            return $this->translator->has($nameKey) ? $this->translator->get($nameKey) : $nameKey;
        }

        return ucwords(str_replace(['_', '-'], ' ', $slug));
    }

    public function roleDescription(string $slug): string
    {
        $descKey = 'theme.admin.role_desc_' . strtolower($slug);

        return $this->translator->has($descKey) ? $this->translator->get($descKey) : $this->translator->get('theme.admin.role_desc_custom');
    }

    private function categoryDefinitions(): array
    {
        return [
            'access' => ['title' => $this->translator->get('theme.admin.perm_cat_access_title'), 'subtitle' => $this->translator->get('theme.admin.perm_cat_access_desc'), 'icon' => AdminIcon::ROLES->value],
            'system' => ['title' => $this->translator->get('theme.admin.perm_cat_system_title'), 'subtitle' => $this->translator->get('theme.admin.perm_cat_system_desc'), 'icon' => AdminIcon::SYSTEM->value],
            'moderation' => ['title' => $this->translator->get('theme.admin.perm_cat_moderation_title'), 'subtitle' => $this->translator->get('theme.admin.perm_cat_moderation_desc'), 'icon' => AdminIcon::MODERATION->value],
            'content' => ['title' => $this->translator->get('theme.admin.perm_cat_content_title'), 'subtitle' => $this->translator->get('theme.admin.perm_cat_content_desc'), 'icon' => AdminIcon::CONTENT->value],
            'community' => ['title' => $this->translator->get('theme.admin.perm_cat_community_title'), 'subtitle' => $this->translator->get('theme.admin.perm_cat_community_desc'), 'icon' => AdminIcon::COMMUNITY->value],
        ];
    }

    private function categoryMeta(string $catKey, array $categoriesMeta): array
    {
        $raw = $categoriesMeta[$catKey] ?? null;
        if (!is_array($raw)) {
            return ['title' => $catKey, 'subtitle' => '', 'icon' => AdminIcon::ROLES->value];
        }

        return [
            'title' => is_string($raw['title'] ?? null) ? $raw['title'] : $catKey,
            'subtitle' => is_string($raw['subtitle'] ?? null) ? $raw['subtitle'] : '',
            'icon' => is_string($raw['icon'] ?? null) ? $raw['icon'] : AdminIcon::ROLES->value,
        ];
    }

    private function resolveCoreCategory(PermissionKey $key): string
    {
        return match ($key) {
            PermissionKey::ADMIN_ACCESS, PermissionKey::USER_VIEW, PermissionKey::USER_UPDATE, PermissionKey::USER_DELETE, PermissionKey::ROLE_ASSIGN, PermissionKey::ROLE_MANAGE => 'access',
            PermissionKey::EXTENSION_MANAGE, PermissionKey::THEME_MANAGE, PermissionKey::AUDIT_VIEW, PermissionKey::SYSTEM_MANAGE => 'system',
        };
    }

    private function resolveManifestCategory(string $slug, array $manifest): string
    {
        if (in_array($slug, ['auth', 'two-factor', 'twofactor'], true)) {
            return 'access';
        }
        $scope = is_string($manifest['scope'] ?? null) ? $manifest['scope'] : 'site';
        if ($scope === 'platform' || in_array($slug, ['backup', 'performance', 'seo', 'feed', 'franchise'], true)) {
            return 'system';
        }
        $perms = is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [];
        foreach ($perms as $p) {
            if (is_string($p) && str_ends_with($p, '.moderate')) {
                return 'moderation';
            }
        }
        if (in_array($slug, ['aimoderation', 'wordfilter', 'report'], true)) {
            return 'moderation';
        }
        foreach ($perms as $p) {
            if (is_string($p) && (str_ends_with($p, '.publish') || str_ends_with($p, '.upload') || str_ends_with($p, '.edit'))) {
                return 'content';
            }
        }
        if (in_array($slug, ['menu', 'media', 'announcement', 'socialstudio'], true)) {
            return 'content';
        }

        return 'community';
    }

    private function resolveModuleTitle(string $slug, array $manifest, ?AdminNavItem $navItem): string
    {
        $themeModKey = 'theme.permissions.module_' . str_replace('-', '_', $slug);
        if ($this->translator->has($themeModKey)) {
            return $this->translator->get($themeModKey);
        }
        if ($navItem instanceof AdminNavItem && $this->translator->has($navItem->resolvedLabelKey)) {
            return $this->translator->get($navItem->resolvedLabelKey);
        }
        $descKey = is_string($manifest['description_key'] ?? null) ? $manifest['description_key'] : '';
        if ($descKey !== '' && $this->translator->has($descKey)) {
            return $this->translator->get($descKey);
        }

        return ucwords(str_replace(['-', '_'], ' ', $slug));
    }

    private function buildPermissionEntry(string $key, string $catKey, array $catMeta, string $moduleSlug, string $moduleTitle, mixed $moduleIcon, bool $granted): array
    {
        $safeKey = str_replace(['.', '-'], '_', $key);
        $actionPart = explode('.', $key)[1] ?? 'manage';
        [$actionType, $actionIcon, $actionLabel] = $this->resolveActionMeta($actionPart);
        $actionLabelStr = is_string($actionLabel) ? $actionLabel : '';
        $catTitle = is_string($catMeta['title'] ?? null) ? $catMeta['title'] : $catKey;
        $catIcon = is_string($catMeta['icon'] ?? null) ? $catMeta['icon'] : AdminIcon::ROLES->value;
        $modIcon = is_string($moduleIcon) ? $moduleIcon : $catIcon;

        $titleKey = 'theme.permissions.' . $safeKey . '_title';
        $descKey = 'theme.permissions.' . $safeKey . '_desc';
        $title = $this->translator->has($titleKey) ? $this->translator->get($titleKey) : ($moduleTitle . ' — ' . $actionLabelStr);
        $desc = $this->translator->has($descKey) ? $this->translator->get($descKey) : $this->translator->get('theme.admin.perm_generic_desc', ['module' => $moduleTitle, 'key' => $key]);

        return [
            'key' => $key, 'safe_key' => $safeKey, 'title' => $title, 'description' => $desc, 'category' => $catKey,
            'category_title' => $catTitle, 'category_icon' => $catIcon, 'module_slug' => $moduleSlug,
            'module_title' => $moduleTitle, 'module_label' => $moduleTitle, 'module_icon' => $modIcon,
            'action_type' => $actionType, 'action_label' => $actionLabelStr, 'action_icon' => $actionIcon, 'granted' => $granted,
        ];
    }

    private function resolveActionMeta(string $action): array
    {
        return match ($action) {
            'view' => ['view', AdminIcon::ACTION_VIEW->value, $this->translator->get('theme.admin.perm_action_view')],
            'create', 'upload' => ['create', AdminIcon::ACTION_CREATE->value, $this->translator->get('theme.admin.perm_action_create')],
            'update', 'edit' => ['update', AdminIcon::ACTION_UPDATE->value, $this->translator->get('theme.admin.perm_action_update')],
            'delete' => ['delete', AdminIcon::ACTION_DELETE->value, $this->translator->get('theme.admin.perm_action_delete')],
            'publish' => ['publish', AdminIcon::ACTION_PUBLISH->value, $this->translator->get('theme.admin.perm_action_publish')],
            'moderate' => ['moderate', AdminIcon::ACTION_MODERATE->value, $this->translator->get('theme.admin.perm_action_moderate')],
            'settings' => ['settings', AdminIcon::ACTION_SETTINGS->value, $this->translator->get('theme.admin.perm_action_settings')],
            'access', 'assign' => ['security', AdminIcon::ACTION_SECURITY->value, $this->translator->get('theme.admin.perm_action_security')],
            default => ['manage', AdminIcon::ACTION_MANAGE->value, $this->translator->get('theme.admin.perm_action_manage')],
        };
    }
}
