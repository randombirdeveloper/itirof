<?php

declare(strict_types=1);

namespace Extensions\Gamification;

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
use Extensions\Gamification\Controllers\GamificationAdminController;
use Extensions\Gamification\Controllers\GamificationController;
use Extensions\Gamification\Enums\GamificationLang;
use Extensions\Gamification\Enums\GamificationPermission;
use Extensions\Gamification\Enums\GamificationRoute;
use Extensions\Gamification\Listeners\GamificationKarmaListener;
use Extensions\Gamification\Repositories\GamificationBadgeRepository;
use Extensions\Gamification\Repositories\GamificationProfileRepository;
use Extensions\Gamification\Seeders\GamificationDatabaseSeeder;
use Extensions\Gamification\Services\GamificationService;

final class GamificationProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Gamification';
    public const string VENDOR_NAMESPACE = 'vendor/gamification';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(GamificationBadgeRepository::class);
        $container->singleton(GamificationProfileRepository::class);
        $container->singleton(GamificationService::class);
        $container->singleton(GamificationKarmaListener::class);
        $container->singleton(GamificationController::class);
        $container->singleton(GamificationAdminController::class);
        $container->singleton(GamificationDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [GamificationDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addAction('confession.created', GamificationKarmaListener::class, 50, self::EXTENSION_NAMESPACE);
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $badges = $container->get(GamificationBadgeRepository::class);
                $profiles = $container->get(GamificationProfileRepository::class);
                $translator = $container->get(TranslatorInterface::class);
                if ($badges instanceof GamificationBadgeRepository && $profiles instanceof GamificationProfileRepository && $translator instanceof TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'gamification_badges',
                        label: $translator->get(GamificationLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $badges->count() + $profiles->count(),
                        icon: GamificationRoute::ADMIN_INDEX->icon(),
                        permission: GamificationPermission::VIEW->value,
                        priority: 29,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            29,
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
                    key: 'ext.gamification',
                    pageName: GamificationRoute::ADMIN_INDEX,
                    routeName: GamificationRoute::ADMIN_INDEX,
                    labelKey: GamificationLang::ADMIN_NAV_LABEL->value,
                    iconClass: GamificationRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 29,
                    permission: GamificationPermission::VIEW,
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
            name: GamificationRoute::INDEX->value,
            method: HttpMethod::GET,
            slugKey: GamificationLang::ROUTE_INDEX->value,
            controller: GamificationController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, GamificationRoute::ADMIN_INDEX, HttpMethod::GET, GamificationLang::ROUTE_ADMIN_INDEX, 'index', GamificationPermission::VIEW);
        $this->addAdminRoute($router, GamificationRoute::ADMIN_STORE_BADGE, HttpMethod::POST, GamificationLang::ROUTE_ADMIN_STORE_BADGE, 'storeBadge', GamificationPermission::MANAGE);
        $this->addAdminRoute($router, GamificationRoute::ADMIN_UPDATE_BADGE, HttpMethod::POST, GamificationLang::ROUTE_ADMIN_UPDATE_BADGE, 'updateBadge', GamificationPermission::MANAGE);
        $this->addAdminRoute($router, GamificationRoute::ADMIN_DELETE_BADGE, HttpMethod::POST, GamificationLang::ROUTE_ADMIN_DELETE_BADGE, 'deleteBadge', GamificationPermission::MANAGE);
        $this->addAdminRoute($router, GamificationRoute::ADMIN_UPDATE_PROFILE, HttpMethod::POST, GamificationLang::ROUTE_ADMIN_UPDATE_PROFILE, 'updateProfile', GamificationPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        GamificationRoute $name,
        HttpMethod $method,
        GamificationLang $slugKey,
        string $action,
        GamificationPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: GamificationAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: GamificationRoute::ADMIN_INDEX->value,
        ));
    }
}
