<?php

declare(strict_types=1);

namespace Extensions\Announcement;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Announcement\Controllers\AnnouncementAdminController;
use Extensions\Announcement\Enums\AnnouncementLang;
use Extensions\Announcement\Enums\AnnouncementPermission;
use Extensions\Announcement\Enums\AnnouncementRoute;
use Extensions\Announcement\Enums\AnnouncementVariant;
use Extensions\Announcement\Listeners\AnnouncementComponentDataListener;
use Extensions\Announcement\Repositories\AnnouncementRepository;
use Extensions\Announcement\Repositories\AnnouncementTranslationRepository;
use Extensions\Announcement\Seeders\AnnouncementDatabaseSeeder;
use Extensions\Announcement\Services\AnnouncementAdminService;
use Extensions\Announcement\Services\AnnouncementOptionsSource;
use Extensions\Announcement\Services\AnnouncementService;

final class AnnouncementProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Announcement';
    public const string VENDOR_NAMESPACE = 'vendor/announcement';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(AnnouncementRepository::class);
        $container->singleton(AnnouncementTranslationRepository::class);
        $container->singleton(AnnouncementService::class);
        $container->singleton(AnnouncementAdminService::class);
        $container->singleton(AnnouncementOptionsSource::class);
        $container->singleton(AnnouncementComponentDataListener::class);
        $container->singleton(AnnouncementAdminController::class);
        $container->singleton(AnnouncementDatabaseSeeder::class);

        $container->tag(PropOptionsSourceInterface::class, [AnnouncementOptionsSource::class]);
        $container->tag(\App\Contracts\SeederInterface::class, [AnnouncementDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $optionsSource = $container->get(AnnouncementOptionsSource::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $optionsSource instanceof AnnouncementOptionsSource) {
            $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $optionsSource);
        }

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.announcement',
                    pageName: AnnouncementRoute::ADMIN_INDEX,
                    routeName: AnnouncementRoute::ADMIN_INDEX,
                    labelKey: AnnouncementLang::ADMIN_NAV_LABEL->value,
                    iconClass: AnnouncementVariant::PRIMARY->defaultIcon(),
                    group: AdminNavGroup::CONTENT,
                    order: 26,
                    permission: AnnouncementPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addAdminRoute($router, AnnouncementRoute::ADMIN_INDEX, HttpMethod::GET, AnnouncementLang::ROUTE_ADMIN_INDEX, 'index', AnnouncementPermission::VIEW);
        $this->addAdminRoute($router, AnnouncementRoute::ADMIN_STORE, HttpMethod::POST, AnnouncementLang::ROUTE_ADMIN_STORE, 'store', AnnouncementPermission::MANAGE);
        $this->addAdminRoute($router, AnnouncementRoute::ADMIN_STATUS, HttpMethod::POST, AnnouncementLang::ROUTE_ADMIN_STATUS, 'updateStatus', AnnouncementPermission::MANAGE);
        $this->addAdminRoute($router, AnnouncementRoute::ADMIN_DELETE, HttpMethod::POST, AnnouncementLang::ROUTE_ADMIN_DELETE, 'delete', AnnouncementPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        AnnouncementRoute $name,
        HttpMethod $method,
        AnnouncementLang $slugKey,
        string $action,
        AnnouncementPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: AnnouncementAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: AnnouncementRoute::ADMIN_INDEX->value,
        ));
    }
}
