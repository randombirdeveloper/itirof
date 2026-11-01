<?php

declare(strict_types=1);

namespace Extensions\Wordfilter;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Wordfilter\Controllers\WordfilterAdminController;
use Extensions\Wordfilter\Enums\WordfilterLang;
use Extensions\Wordfilter\Enums\WordfilterPermission;
use Extensions\Wordfilter\Enums\WordfilterRoute;
use Extensions\Wordfilter\Listeners\WordfilterScreenListener;
use Extensions\Wordfilter\Repositories\WordfilterHitRepository;
use Extensions\Wordfilter\Repositories\WordfilterSettingRepository;
use Extensions\Wordfilter\Repositories\WordfilterTermRepository;
use Extensions\Wordfilter\Seeders\WordfilterDatabaseSeeder;
use Extensions\Wordfilter\Services\TermNormalizer;
use Extensions\Wordfilter\Services\WordfilterService;

final class WordfilterProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Wordfilter';
    public const string VENDOR_NAMESPACE = 'vendor/wordfilter';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(WordfilterTermRepository::class);
        $container->singleton(WordfilterSettingRepository::class);
        $container->singleton(WordfilterHitRepository::class);
        $container->singleton(TermNormalizer::class);
        $container->singleton(WordfilterService::class);
        $container->singleton(WordfilterScreenListener::class);
        $container->singleton(WordfilterAdminController::class);
        $container->singleton(WordfilterDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [WordfilterDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(HookName::CONTENT_SCREEN, WordfilterScreenListener::class, 10, self::EXTENSION_NAMESPACE);
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(WordfilterTermRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($repo instanceof WordfilterTermRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new \App\DTO\Admin\DashboardWidget(
                        key: 'wordfilter',
                        label: $translator->get(WordfilterLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: WordfilterRoute::ADMIN_INDEX->icon(),
                        permission: WordfilterPermission::VIEW->value,
                        priority: 45,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            45,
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
                    key: 'ext.wordfilter',
                    pageName: WordfilterRoute::ADMIN_INDEX,
                    routeName: WordfilterRoute::ADMIN_INDEX,
                    labelKey: WordfilterLang::ADMIN_NAV_LABEL->value,
                    iconClass: WordfilterRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::MODERATION,
                    order: 28,
                    permission: WordfilterPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_INDEX, HttpMethod::GET, WordfilterLang::ROUTE_ADMIN_INDEX, 'index', WordfilterPermission::VIEW);
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_STORE, HttpMethod::POST, WordfilterLang::ROUTE_ADMIN_STORE, 'store', WordfilterPermission::MANAGE);
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_UPDATE, HttpMethod::POST, WordfilterLang::ROUTE_ADMIN_UPDATE, 'update', WordfilterPermission::MANAGE);
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_TOGGLE, HttpMethod::POST, WordfilterLang::ROUTE_ADMIN_TOGGLE, 'toggle', WordfilterPermission::MANAGE);
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_DELETE, HttpMethod::POST, WordfilterLang::ROUTE_ADMIN_DELETE, 'delete', WordfilterPermission::MANAGE);
        $this->addAdminRoute($router, WordfilterRoute::ADMIN_SETTINGS, HttpMethod::POST, WordfilterLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', WordfilterPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        WordfilterRoute $name,
        HttpMethod $method,
        WordfilterLang $slugKey,
        string $action,
        WordfilterPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: WordfilterAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: WordfilterRoute::ADMIN_INDEX->value,
        ));
    }
}
