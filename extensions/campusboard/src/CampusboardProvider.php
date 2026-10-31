<?php

declare(strict_types=1);

namespace Extensions\Campusboard;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Campusboard\Controllers\CampusboardAdminController;
use Extensions\Campusboard\Controllers\CampusboardController;
use Extensions\Campusboard\Enums\CampusboardLang;
use Extensions\Campusboard\Enums\CampusboardPermission;
use Extensions\Campusboard\Enums\CampusboardRoute;
use Extensions\Campusboard\Repositories\CampusboardListingRepository;
use Extensions\Campusboard\Repositories\CampusboardResponseRepository;
use Extensions\Campusboard\Seeders\CampusboardDatabaseSeeder;
use Extensions\Campusboard\Services\CampusboardService;

final class CampusboardProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Campusboard';
    public const string VENDOR_NAMESPACE = 'vendor/campusboard';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(CampusboardListingRepository::class);
        $container->singleton(CampusboardResponseRepository::class);
        $container->singleton(CampusboardService::class);
        $container->singleton(CampusboardController::class);
        $container->singleton(CampusboardAdminController::class);
        $container->singleton(CampusboardDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [CampusboardDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.campusboard',
                    pageName: CampusboardRoute::ADMIN_INDEX,
                    routeName: CampusboardRoute::ADMIN_INDEX,
                    labelKey: CampusboardLang::ADMIN_NAV_LABEL->value,
                    iconClass: CampusboardRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::CONTENT,
                    order: 30,
                    permission: CampusboardPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $router->add(new RouteDefinition(
            name: CampusboardRoute::INDEX->value,
            method: HttpMethod::GET,
            slugKey: CampusboardLang::ROUTE_INDEX->value,
            controller: CampusboardController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
        $router->add(new RouteDefinition(
            name: CampusboardRoute::STORE->value,
            method: HttpMethod::POST,
            slugKey: CampusboardLang::ROUTE_STORE->value,
            controller: CampusboardController::class,
            action: 'store',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, CampusboardRoute::ADMIN_INDEX, HttpMethod::GET, CampusboardLang::ROUTE_ADMIN_INDEX, 'index', CampusboardPermission::VIEW);
        $this->addAdminRoute($router, CampusboardRoute::ADMIN_RESOLVE, HttpMethod::POST, CampusboardLang::ROUTE_ADMIN_RESOLVE, 'resolve', CampusboardPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        CampusboardRoute $name,
        HttpMethod $method,
        CampusboardLang $slugKey,
        string $action,
        CampusboardPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: CampusboardAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: CampusboardRoute::ADMIN_INDEX->value,
        ));
    }
}
