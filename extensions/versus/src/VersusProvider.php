<?php

declare(strict_types=1);

namespace Extensions\Versus;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Versus\Controllers\VersusAdminController;
use Extensions\Versus\Controllers\VersusController;
use Extensions\Versus\Enums\VersusLang;
use Extensions\Versus\Enums\VersusPermission;
use Extensions\Versus\Enums\VersusRoute;
use Extensions\Versus\Repositories\VersusDuelRepository;
use Extensions\Versus\Repositories\VersusVoteRepository;
use Extensions\Versus\Seeders\VersusDatabaseSeeder;
use Extensions\Versus\Services\VersusService;

final class VersusProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Versus';
    public const string VENDOR_NAMESPACE = 'vendor/versus';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(VersusDuelRepository::class);
        $container->singleton(VersusVoteRepository::class);
        $container->singleton(VersusService::class);
        $container->singleton(VersusController::class);
        $container->singleton(VersusAdminController::class);
        $container->singleton(VersusDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [VersusDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $duels = $container->get(VersusDuelRepository::class);
                $votes = $container->get(VersusVoteRepository::class);
                $translator = $container->get(TranslatorInterface::class);
                if ($duels instanceof VersusDuelRepository && $votes instanceof VersusVoteRepository && $translator instanceof TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'versus_duels',
                        label: $translator->get(VersusLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $duels->count() + $votes->count(),
                        icon: VersusRoute::ADMIN_INDEX->icon(),
                        permission: VersusPermission::VIEW->value,
                        priority: 32,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            32,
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
                    key: 'ext.versus',
                    pageName: VersusRoute::ADMIN_INDEX,
                    routeName: VersusRoute::ADMIN_INDEX,
                    labelKey: VersusLang::ADMIN_NAV_LABEL->value,
                    iconClass: VersusRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 32,
                    permission: VersusPermission::VIEW,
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
            name: VersusRoute::INDEX->value,
            method: HttpMethod::GET,
            slugKey: VersusLang::ROUTE_INDEX->value,
            controller: VersusController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
        $router->add(new RouteDefinition(
            name: VersusRoute::VOTE->value,
            method: HttpMethod::POST,
            slugKey: VersusLang::ROUTE_VOTE->value,
            controller: VersusController::class,
            action: 'vote',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, VersusRoute::ADMIN_INDEX, HttpMethod::GET, VersusLang::ROUTE_ADMIN_INDEX, 'index', VersusPermission::VIEW);
        $this->addAdminRoute($router, VersusRoute::ADMIN_STORE, HttpMethod::POST, VersusLang::ROUTE_ADMIN_STORE, 'store', VersusPermission::MANAGE);
        $this->addAdminRoute($router, VersusRoute::ADMIN_UPDATE, HttpMethod::POST, VersusLang::ROUTE_ADMIN_UPDATE, 'update', VersusPermission::MANAGE);
        $this->addAdminRoute($router, VersusRoute::ADMIN_DELETE, HttpMethod::POST, VersusLang::ROUTE_ADMIN_DELETE, 'delete', VersusPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        VersusRoute $name,
        HttpMethod $method,
        VersusLang $slugKey,
        string $action,
        VersusPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: VersusAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: VersusRoute::ADMIN_INDEX->value,
        ));
    }
}
