<?php

declare(strict_types=1);

namespace Extensions\Backup;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\SeederInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Backup\Controllers\BackupAdminController;
use Extensions\Backup\Enums\BackupLang;
use Extensions\Backup\Enums\BackupPermission;
use Extensions\Backup\Enums\BackupRoute;
use Extensions\Backup\Repositories\BackupArchiveRepository;
use Extensions\Backup\Repositories\BackupSettingRepository;
use Extensions\Backup\Seeders\BackupDatabaseSeeder;
use Extensions\Backup\Services\BackupService;
use Extensions\Backup\Services\ScheduledBackupTask;

final class BackupProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Backup';
    public const string VENDOR_NAMESPACE = 'vendor/backup';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(BackupArchiveRepository::class);
        $container->singleton(BackupSettingRepository::class);
        $container->singleton(BackupService::class);
        $container->singleton(ScheduledBackupTask::class);
        $container->singleton(BackupAdminController::class);
        $container->singleton(BackupDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [BackupDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        if ($container->has(SchedulerInterface::class)) {
            $scheduler = $container->get(SchedulerInterface::class);
            if ($scheduler instanceof SchedulerInterface) {
                $scheduler->register(ScheduledBackupTask::class, self::EXTENSION_NAMESPACE);
            }
        }

        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $service = $container->get(BackupService::class);
                $translator = $container->has(TranslatorInterface::class) ? $container->get(TranslatorInterface::class) : null;
                if ($service instanceof BackupService) {
                    $label = $translator instanceof TranslatorInterface
                        ? $translator->get(BackupLang::WIDGET_ARCHIVES->value, [], null, self::VENDOR_NAMESPACE)
                        : BackupLang::WIDGET_ARCHIVES->value;
                    $list[] = new DashboardWidget(
                        key: 'backup.archives',
                        label: $label,
                        value: $service->countArchives(),
                        icon: BackupRoute::ADMIN_INDEX->icon(),
                        permission: BackupPermission::VIEW->value,
                        priority: 58,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            58,
            self::EXTENSION_NAMESPACE,
        );

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.backup',
                    pageName: BackupRoute::ADMIN_INDEX,
                    routeName: BackupRoute::ADMIN_INDEX,
                    labelKey: BackupLang::ADMIN_NAV->value,
                    iconClass: BackupRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::EXTENSIONS,
                    order: 42,
                    permission: BackupPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        if ($container->has(SchedulerInterface::class)) {
            $scheduler = $container->get(SchedulerInterface::class);
            if ($scheduler instanceof SchedulerInterface) {
                $scheduler->removeByExtension(self::EXTENSION_NAMESPACE);
            }
        }
    }

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addAdminRoute($router, BackupRoute::ADMIN_INDEX, HttpMethod::GET, BackupLang::ROUTE_ADMIN_INDEX, 'index', BackupPermission::VIEW);
        $this->addAdminRoute($router, BackupRoute::ADMIN_CREATE, HttpMethod::POST, BackupLang::ROUTE_ADMIN_CREATE, 'create', BackupPermission::CREATE);
        $this->addAdminRoute($router, BackupRoute::ADMIN_DELETE, HttpMethod::POST, BackupLang::ROUTE_ADMIN_DELETE, 'delete', BackupPermission::DELETE);
        $this->addAdminRoute($router, BackupRoute::ADMIN_SETTINGS, HttpMethod::POST, BackupLang::ROUTE_ADMIN_SETTINGS, 'saveSettings', BackupPermission::SETTINGS);
    }

    private function addAdminRoute(
        RouterInterface $router,
        BackupRoute $name,
        HttpMethod $method,
        BackupLang $slugKey,
        string $action,
        BackupPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: BackupAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: BackupRoute::ADMIN_INDEX->value,
        ));
    }
}
