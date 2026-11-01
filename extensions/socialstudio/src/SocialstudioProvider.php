<?php

declare(strict_types=1);

namespace Extensions\Socialstudio;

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
use Extensions\Socialstudio\Controllers\SocialstudioAdminController;
use Extensions\Socialstudio\Controllers\SocialstudioController;
use Extensions\Socialstudio\Enums\SocialstudioLang;
use Extensions\Socialstudio\Enums\SocialstudioPermission;
use Extensions\Socialstudio\Enums\SocialstudioRoute;
use Extensions\Socialstudio\Repositories\SocialstudioExportRepository;
use Extensions\Socialstudio\Repositories\SocialstudioTemplateRepository;
use Extensions\Socialstudio\Seeders\SocialstudioDatabaseSeeder;
use Extensions\Socialstudio\Services\SocialstudioService;

final class SocialstudioProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Socialstudio';
    public const string VENDOR_NAMESPACE = 'vendor/socialstudio';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(SocialstudioTemplateRepository::class);
        $container->singleton(SocialstudioExportRepository::class);
        $container->singleton(SocialstudioService::class);
        $container->singleton(SocialstudioController::class);
        $container->singleton(SocialstudioAdminController::class);
        $container->singleton(SocialstudioDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [SocialstudioDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $templates = $container->get(SocialstudioTemplateRepository::class);
                $exports = $container->get(SocialstudioExportRepository::class);
                $translator = $container->get(TranslatorInterface::class);
                if ($templates instanceof SocialstudioTemplateRepository && $exports instanceof SocialstudioExportRepository && $translator instanceof TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'socialstudio_templates',
                        label: $translator->get(SocialstudioLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $templates->count() + $exports->count(),
                        icon: SocialstudioRoute::ADMIN_INDEX->icon(),
                        permission: SocialstudioPermission::VIEW->value,
                        priority: 31,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            31,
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
                    key: 'ext.socialstudio',
                    pageName: SocialstudioRoute::ADMIN_INDEX,
                    routeName: SocialstudioRoute::ADMIN_INDEX,
                    labelKey: SocialstudioLang::ADMIN_NAV_LABEL->value,
                    iconClass: SocialstudioRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 31,
                    permission: SocialstudioPermission::VIEW,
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
            name: SocialstudioRoute::CARD->value,
            method: HttpMethod::GET,
            slugKey: SocialstudioLang::ROUTE_CARD->value,
            controller: SocialstudioController::class,
            action: 'card',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, SocialstudioRoute::ADMIN_INDEX, HttpMethod::GET, SocialstudioLang::ROUTE_ADMIN_INDEX, 'index', SocialstudioPermission::VIEW);
        $this->addAdminRoute($router, SocialstudioRoute::ADMIN_STORE, HttpMethod::POST, SocialstudioLang::ROUTE_ADMIN_STORE, 'store', SocialstudioPermission::MANAGE);
        $this->addAdminRoute($router, SocialstudioRoute::ADMIN_UPDATE, HttpMethod::POST, SocialstudioLang::ROUTE_ADMIN_UPDATE, 'update', SocialstudioPermission::MANAGE);
        $this->addAdminRoute($router, SocialstudioRoute::ADMIN_DELETE, HttpMethod::POST, SocialstudioLang::ROUTE_ADMIN_DELETE, 'delete', SocialstudioPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        SocialstudioRoute $name,
        HttpMethod $method,
        SocialstudioLang $slugKey,
        string $action,
        SocialstudioPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: SocialstudioAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SocialstudioRoute::ADMIN_INDEX->value,
        ));
    }
}
