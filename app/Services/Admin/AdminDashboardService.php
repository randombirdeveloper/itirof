<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuditLogRepositoryInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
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
    ) {}

    public function dashboardViewData(): array
    {
        $recent = [];
        foreach ($this->auditLogs->findRecent(10) as $log) {
            if ($log instanceof AuditLog && $log->id() !== null) {
                $rawEvent = $log->get(AuditLogColumn::EVENT);
                $rawIp = $log->get(AuditLogColumn::IP_ADDRESS);
                $rawCreated = $log->get(AuditLogColumn::CREATED_AT);
                $recent[] = [
                    'id' => $log->id(),
                    'event' => is_string($rawEvent) ? $rawEvent : '',
                    'actor_id' => $log->get(AuditLogColumn::USER_ID),
                    'ip_address' => is_string($rawIp) ? $rawIp : '',
                    'created_at' => is_string($rawCreated) ? $rawCreated : '',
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
            'stats' => [
                'users_count' => $this->users->count(),
                'roles_count' => $this->roles->count(),
                'extensions_count' => count($this->extensions->findAllAttached()),
                'audit_count' => $this->auditLogs->count(),
            ],
            'extension_widgets' => $this->resolveExtensionWidgets(),
            'recent_audits' => $recent,
        ];
    }

    private function resolveExtensionWidgets(): array
    {
        $filtered = $this->hooks->filter(HookName::ADMIN_DASHBOARD_WIDGETS, []);
        if (!is_array($filtered)) {
            return [];
        }

        $actorId = $this->auth?->currentUser()?->id();
        $widgets = [];

        foreach ($filtered as $item) {
            if ($item instanceof DashboardWidget) {
                $row = $item->toArray();
            } elseif (is_array($item)) {
                $row = $item;
            } else {
                continue;
            }

            $permission = is_string($row['permission'] ?? null) ? trim($row['permission']) : '';
            if ($permission === '') {
                continue;
            }
            if ($actorId !== null && $this->authorizer !== null && !$this->authorizer->can($actorId, $permission)) {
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
            $version = is_string($manifest['version'] ?? null) ? $manifest['version'] : '1.0.0';
            $namespace = is_string($manifest['namespace'] ?? null) ? $manifest['namespace'] : '';
            $descKey = is_string($manifest['description_key'] ?? null) ? $manifest['description_key'] : '';
            $perms = is_array($manifest['permissions'] ?? null) ? array_values(array_filter($manifest['permissions'], 'is_string')) : [];
            $record = $this->extensions->findByName($name);
            $status = $record instanceof ExtensionRecord
                ? $record->status()
                : ($this->registrar->isAttached($slug) ? ExtensionStatus::ATTACHED : ExtensionStatus::AVAILABLE);
            $isAttached = $status === ExtensionStatus::ATTACHED || $this->registrar->isAttached($slug);
            $isInstalled = $record instanceof ExtensionRecord || $isAttached;

            $navItem = $namespace !== '' ? ($navByNamespace[$namespace] ?? null) : null;
            $manageUrl = ($isAttached && $navItem instanceof AdminNavItem && isset($this->router->routes()[$navItem->resolvedRouteName]))
                ? $this->router->url($navItem->resolvedRouteName)
                : null;
            $displayName = ($descKey !== '' && $this->translator->has($descKey))
                ? $this->translator->get($descKey)
                : ucfirst($slug);

            $rows[] = [
                'slug' => $slug,
                'name' => $name,
                'display_name' => $displayName,
                'version' => $version,
                'status' => $status->value,
                'status_label' => $this->translator->get($status->label()),
                'installed' => $isInstalled,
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
        $slug = $dto->slug;
        match ($dto->operation) {
            'install' => $this->extensionManager->install($slug),
            'attach' => $this->extensionManager->attach($slug),
            'detach' => $this->extensionManager->detach($slug),
            'uninstall' => $this->extensionManager->uninstall($slug),
            'update' => $this->extensionManager->syncExtension($slug),
            default => throw new ValidationException(['operation' => [LangKey::ERROR_VALIDATION->value]]),
        };

        return new AdminActionResponse('extension.' . $dto->operation, $slug);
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
            $name = is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug;
            $version = is_string($manifest['version'] ?? null) ? $manifest['version'] : '1.0.0';
            $parent = is_string($manifest['parent'] ?? null) ? $manifest['parent'] : null;
            $isAdminTheme = str_starts_with($slug, 'admin');
            $target = $isAdminTheme ? 'admin' : 'frontend';
            $isActive = $isAdminTheme ? ($slug === $activeAdmin) : ($slug === $activeFrontend);

            $rows[] = [
                'slug' => $slug,
                'name' => $name,
                'version' => $version,
                'parent' => $parent,
                'target' => $target,
                'active' => $isActive,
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
        if ($dto->context === 'admin' || str_starts_with($dto->theme, 'admin')) {
            $this->themeManager->activateAdmin($dto->theme);
        } else {
            $this->themeManager->activate($dto->theme);
        }

        $actorId = $this->auth?->currentUser()?->id();
        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $actorId,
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
