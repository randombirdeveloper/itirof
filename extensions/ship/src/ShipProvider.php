<?php

declare(strict_types=1);

namespace Extensions\Ship;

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
use App\Hooks\HookContext;
use App\Http\Routing\RouteDefinition;
use Extensions\Ship\Controllers\ShipActionController;
use Extensions\Ship\Controllers\ShipAdminController;
use Extensions\Ship\Controllers\ShipPageController;
use Extensions\Ship\Enums\ShipHook;
use Extensions\Ship\Enums\ShipLang;
use Extensions\Ship\Enums\ShipPermission;
use Extensions\Ship\Enums\ShipRoute;
use Extensions\Ship\Listeners\ShipComponentDataListener;
use Extensions\Ship\Listeners\ShipReportTargetListener;
use Extensions\Ship\Repositories\ShipNameRepository;
use Extensions\Ship\Repositories\ShipPairRepository;
use Extensions\Ship\Repositories\ShipSettingRepository;
use Extensions\Ship\Repositories\ShipVoteRepository;
use Extensions\Ship\Seeders\ShipDatabaseSeeder;
use Extensions\Ship\Services\ShipService;

final class ShipProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Ship';
    public const string VENDOR_NAMESPACE = 'vendor/ship';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(ShipNameRepository::class);
        $container->singleton(ShipPairRepository::class);
        $container->singleton(ShipVoteRepository::class);
        $container->singleton(ShipSettingRepository::class);
        $container->singleton(ShipService::class);
        $container->singleton(ShipComponentDataListener::class);
        $container->singleton(ShipReportTargetListener::class);
        $container->singleton(ShipPageController::class);
        $container->singleton(ShipActionController::class);
        $container->singleton(ShipAdminController::class);
        $container->singleton(ShipDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [ShipDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            ShipHook::REPORT_TARGET_RESOLVE->value,
            static function (mixed $val, HookContext $ctx) use ($container): mixed {
                $listener = $container->get(ShipReportTargetListener::class);

                return $listener instanceof ShipReportTargetListener ? $listener->resolveTarget($val, $ctx) : $val;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            ShipHook::REPORT_TARGET_MODERATE->value,
            static function (mixed $val, HookContext $ctx) use ($container): mixed {
                $listener = $container->get(ShipReportTargetListener::class);

                return $listener instanceof ShipReportTargetListener ? $listener->moderateTarget($val, $ctx) : $val;
            },
            20,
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
                    key: 'ext.ship',
                    pageName: ShipRoute::ADMIN_INDEX,
                    routeName: ShipRoute::ADMIN_INDEX,
                    labelKey: ShipLang::ADMIN_NAV_LABEL->value,
                    iconClass: ShipRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 24,
                    permission: ShipPermission::VIEW,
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
            name: ShipRoute::INDEX->value,
            method: HttpMethod::GET,
            slugKey: ShipLang::ROUTE_INDEX->value,
            controller: ShipPageController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            pageName: ShipRoute::INDEX->value,
        ));
        $router->add(new RouteDefinition(
            name: ShipRoute::CREATE->value,
            method: HttpMethod::POST,
            slugKey: ShipLang::ROUTE_CREATE->value,
            controller: ShipActionController::class,
            action: 'create',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
        $router->add(new RouteDefinition(
            name: ShipRoute::VOTE->value,
            method: HttpMethod::POST,
            slugKey: ShipLang::ROUTE_VOTE->value,
            controller: ShipActionController::class,
            action: 'vote',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, ShipRoute::ADMIN_INDEX, HttpMethod::GET, ShipLang::ROUTE_ADMIN_INDEX, 'index', ShipPermission::VIEW);
        $this->addAdminRoute($router, ShipRoute::ADMIN_STATUS, HttpMethod::POST, ShipLang::ROUTE_ADMIN_STATUS, 'updateStatus', ShipPermission::MODERATE);
        $this->addAdminRoute($router, ShipRoute::ADMIN_PAIR_DELETE, HttpMethod::POST, ShipLang::ROUTE_ADMIN_PAIR_DELETE, 'deletePair', ShipPermission::MODERATE);
        $this->addAdminRoute($router, ShipRoute::ADMIN_NAME_STORE, HttpMethod::POST, ShipLang::ROUTE_ADMIN_NAME_STORE, 'storeName', ShipPermission::SETTINGS);
        $this->addAdminRoute($router, ShipRoute::ADMIN_NAME_UPDATE, HttpMethod::POST, ShipLang::ROUTE_ADMIN_NAME_UPDATE, 'updateName', ShipPermission::SETTINGS);
        $this->addAdminRoute($router, ShipRoute::ADMIN_NAME_DELETE, HttpMethod::POST, ShipLang::ROUTE_ADMIN_NAME_DELETE, 'deleteName', ShipPermission::SETTINGS);
        $this->addAdminRoute($router, ShipRoute::ADMIN_NAME_TOGGLE, HttpMethod::POST, ShipLang::ROUTE_ADMIN_NAME_TOGGLE, 'toggleName', ShipPermission::SETTINGS);
        $this->addAdminRoute($router, ShipRoute::ADMIN_SETTINGS, HttpMethod::POST, ShipLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', ShipPermission::SETTINGS);
    }

    private function addAdminRoute(
        RouterInterface $router,
        ShipRoute $name,
        HttpMethod $method,
        ShipLang $slugKey,
        string $action,
        ShipPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: ShipAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: ShipRoute::ADMIN_INDEX->value,
        ));
    }
}
