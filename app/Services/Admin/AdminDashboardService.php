<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuditLogRepositoryInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Admin\DashboardWidget;
use App\DTO\Request\Admin\ActivateThemeRequest;
use App\DTO\Request\Admin\ExtensionLifecycleActionRequest;
use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\DTO\Response\AdminActionResponse;
use App\Entities\AuditLog;
use App\Entities\ExtensionRecord;
use App\Enums\AdminPageName;
use App\Enums\AuditLogColumn;
use App\Enums\CacheKey;
use App\Enums\Environment;
use App\Enums\ExtensionStatus;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Exceptions\ValidationException;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\AdminNavItem;
use App\Extensions\ExtensionManager;
use App\Extensions\ExtensionRegistrar;
use App\Extensions\ThemeManager;
use App\Hooks\HookDispatcher;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Repositories\AuditLogRepository;
use App\Repositories\ExtensionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;
use App\Services\ThemePreferenceService;

final readonly class AdminDashboardService
{
    public function __construct(
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private AuditLogRepositoryInterface $auditLogs = new AuditLogRepository(),
        private ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private ExtensionManager $extensionManager = new ExtensionManager(),
        private ThemeManager $themeManager = new ThemeManager(),
        private TranslatorInterface $translator = new Translator(),
        private AuditLoggerInterface $auditLogger = new AuditLogger(),
        private ?AuthServiceInterface $auth = null,
        private ThemePreferenceServiceInterface $themePreferences = new ThemePreferenceService(),
        private HookDispatcherInterface $hooks = new HookDispatcher(),
        private ?AuthorizerInterface $authorizer = null,
        private AdminNavigationRegistryInterface $adminNavigation = new AdminNavigationRegistry(),
        private RouterInterface $router = new Router(),
        private ?CacheStoreInterface $cache = null,
        private ?ConfigInterface $config = null,
    ) {}

    public function dashboardViewData(): array
    {
        $recent = [];
        foreach ($this->auditLogs->findRecent(10) as $log) {
            if ($log instanceof AuditLog && $log->id() !== null) {
                $recent[] = [
                    'id' => $log->id(),
                    'event' => is_string($log->get(AuditLogColumn::EVENT)) ? $log->get(AuditLogColumn::EVENT) : '',
                    'actor_id' => $log->get(AuditLogColumn::USER_ID),
                    'ip_address' => is_string($log->get(AuditLogColumn::IP_ADDRESS)) ? $log->get(AuditLogColumn::IP_ADDRESS) : '',
                    'created_at' => is_string($log->get(AuditLogColumn::CREATED_AT)) ? $log->get(AuditLogColumn::CREATED_AT) : '',
                ];
            }
        }

        return [
            'page_name' => AdminPageName::DASHBOARD->value,
            'page_title' => $this->translator->get(AdminPageName::DASHBOARD->label()),
            'page_subtitle' => $this->translator->get(LangKey::ADMIN_SUBTITLE),
            'page_icon' => AdminPageName::DASHBOARD->icon()->value,
            'active_theme' => $this->themeManager->activeTheme(),
            'active_admin_theme' => $this->themeManager->activeAdminTheme(),
            'stats' => $this->resolveStats(),
            'extension_widgets' => $this->resolveExtensionWidgets(),
            'recent_audits' => $recent,
        ];
    }

    private function resolveStats(): array
    {
        $isTesting = $this->config?->environment() === Environment::TESTING;
        if (!$isTesting && $this->cache !== null) {
            $cached = $this->cache->getScoped(CacheKey::SITE_SETTINGS, 'admin_dashboard_stats');
            if (is_array($cached)) {
                return $cached;
            }
        }

        $stats = [
            'users_count' => $this->users->count(),
            'roles_count' => $this->roles->count(),
            'extensions_count' => count($this->extensions->findAllAttached()),
            'audit_count' => $this->auditLogs->count(),
        ];

        if (!$isTesting && $this->cache !== null) {
            $this->cache->setScoped(CacheKey::SITE_SETTINGS, 'admin_dashboard_stats', $stats, 60);
        }

        return $stats;
    }

    private function resolveExtensionWidgets(): array
    {
        $actorId = $this->auth?->currentUser()?->id();
        $isTesting = $this->config?->environment() === Environment::TESTING;
        $cacheId = 'admin_dashboard_widgets_' . ($actorId ?? 0);

        if (!$isTesting && $this->cache !== null) {
            $cached = $this->cache->getScoped(CacheKey::SITE_SETTINGS, $cacheId);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $filtered = $this->hooks->filter(HookName::ADMIN_DASHBOARD_WIDGETS, []);
        if (!is_array($filtered)) {
            return [];
        }

        $widgets = [];
        foreach ($filtered as $item) {
            $row = $item instanceof DashboardWidget ? $item->toArray() : (is_array($item) ? $item : null);
            if ($row === null) {
                continue;
            }

            $permission = is_string($row['permission'] ?? null) ? trim($row['permission']) : '';
            if ($permission === '' || ($actorId !== null && $this->authorizer !== null && !$this->authorizer->can($actorId, $permission))) {
                continue;
            }

            $widgets[] = [
                'key' => is_string($row['key'] ?? null) ? $row['key'] : 'metric',
                'label' => is_string($row['label'] ?? null) ? $row['label'] : '',
                'value' => is_int($row['value'] ?? null) || is_string($row['value'] ?? null) ? $row['value'] : 0,
                'icon' => is_string($row['icon'] ?? null) ? $row['icon'] : AdminPageName::DASHBOARD->icon()->value,
                'tone' => is_string($row['tone'] ?? null) ? $row['tone'] : 'primary',
                'url' => is_string($row['url'] ?? null) ? $row['url'] : null,
                'priority' => is_int($row['priority'] ?? null) ? $row['priority'] : 100,
            ];
        }

        usort($widgets, static fn(array $a, array $b): int => ((int) $a['priority']) <=> ((int) $b['priority']));

        if (!$isTesting && $this->cache !== null) {
            $this->cache->setScoped(CacheKey::SITE_SETTINGS, $cacheId, $widgets, 60);
        }

        return $widgets;
    }

    public function extensionsViewData(): array
    {
        $manifests = $this->registrar->discoverManifests();
        $navByNamespace = [];
        foreach ($this->adminNavigation->all() as $item) {
            if ($item instanceof AdminNavItem && $item->extensionNamespace !== null && !isset($navByNamespace[$item->extensionNamespace])) {
                $navByNamespace[$item->extensionNamespace] = $item;
            }
        }
        $rows = [];

        foreach ($manifests as $slug => $manifest) {
            if (!is_string($slug) || !is_array($manifest)) {
                continue;
            }
            $name = is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug;
            $namespace = is_string($manifest['namespace'] ?? null) ? $manifest['namespace'] : '';
            $descKey = is_string($manifest['description_key'] ?? null) ? $manifest['description_key'] : '';
            $record = $this->extensions->findByName($name);
            $status = $record instanceof ExtensionRecord
                ? $record->status()
                : ($this->registrar->isAttached($slug) ? ExtensionStatus::ATTACHED : ExtensionStatus::AVAILABLE);
            $isAttached = $status === ExtensionStatus::ATTACHED || $this->registrar->isAttached($slug);
            $navItem = $namespace !== '' ? ($navByNamespace[$namespace] ?? null) : null;
            $manageUrl = ($isAttached && $navItem instanceof AdminNavItem && isset($this->router->routes()[$navItem->resolvedRouteName]))
                ? $this->router->url($navItem->resolvedRouteName)
                : null;
            $displayName = ($descKey !== '' && $this->translator->has($descKey)) ? $this->translator->get($descKey) : ucfirst($slug);
            $perms = is_array($manifest['permissions'] ?? null) ? array_filter($manifest['permissions'], 'is_string') : [];

            $rows[] = [
                'slug' => $slug,
                'name' => $name,
                'display_name' => $displayName,
                'version' => is_string($manifest['version'] ?? null) ? $manifest['version'] : '1.0.0',
                'status' => $status->value,
                'status_label' => $this->translator->get($status->label()),
                'installed' => $record instanceof ExtensionRecord || $isAttached,
                'attached' => $isAttached,
                'manage_url' => $manageUrl,
                'icon' => $navItem instanceof AdminNavItem ? $navItem->iconClass : AdminPageName::EXTENSIONS->icon()->value,
                'permissions_count' => count($perms),
            ];
        }

        return [
            'page_name' => AdminPageName::EXTENSIONS->value,
            'page_title' => $this->translator->get(AdminPageName::EXTENSIONS->label()),
            'page_icon' => AdminPageName::EXTENSIONS->icon()->value,
            'extensions' => $rows,
        ];
    }

    public function executeExtensionAction(ExtensionLifecycleActionRequest $dto): AdminActionResponse
    {
        match ($dto->operation) {
            'install' => $this->extensionManager->install($dto->slug),
            'attach' => $this->extensionManager->attach($dto->slug),
            'detach' => $this->extensionManager->detach($dto->slug),
            'uninstall' => $this->extensionManager->uninstall($dto->slug),
            'update' => $this->extensionManager->syncExtension($dto->slug),
            default => throw new ValidationException(['operation' => [LangKey::ERROR_VALIDATION->value]]),
        };

        return new AdminActionResponse('extension.' . $dto->operation, $dto->slug);
    }

    public function themesViewData(): array
    {
        $discovered = $this->themeManager->discoverThemes();
        $activeFrontend = $this->themeManager->activeTheme();
        $activeAdmin = $this->themeManager->activeAdminTheme();
        $rows = [];

        foreach ($discovered as $slug => $manifest) {
            if (!is_string($slug) || !is_array($manifest)) {
                continue;
            }
            $isAdminTheme = str_starts_with($slug, 'admin');
            $rows[] = [
                'slug' => $slug,
                'name' => is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug,
                'version' => is_string($manifest['version'] ?? null) ? $manifest['version'] : '1.0.0',
                'parent' => is_string($manifest['parent'] ?? null) ? $manifest['parent'] : null,
                'target' => $isAdminTheme ? 'admin' : 'frontend',
                'active' => $isAdminTheme ? ($slug === $activeAdmin) : ($slug === $activeFrontend),
            ];
        }

        return [
            'page_name' => AdminPageName::THEMES->value,
            'page_title' => $this->translator->get(AdminPageName::THEMES->label()),
            'page_icon' => AdminPageName::THEMES->icon()->value,
            'themes' => $rows,
            'theme_defaults' => $this->themePreferences->defaults(),
            'theme_options' => $this->themePreferences->optionsForAdmin(),
        ];
    }

    public function activateTheme(ActivateThemeRequest $dto, ?string $ip = null): AdminActionResponse
    {
        $dto->context === 'admin' || str_starts_with($dto->theme, 'admin')
            ? $this->themeManager->activateAdmin($dto->theme)
            : $this->themeManager->activate($dto->theme);

        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->auth?->currentUser()?->id(),
            ['action' => 'theme.activate', 'theme' => $dto->theme, 'context' => $dto->context],
            $ip,
        );

        return new AdminActionResponse('theme.activate', $dto->theme);
    }

    public function updateThemeSettings(UpdateThemeSettingsRequest $dto, ?string $ip = null): AdminActionResponse
    {
        return $this->themePreferences->updateDefaults($dto, $ip);
    }
}
