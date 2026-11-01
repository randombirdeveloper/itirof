<?php

declare(strict_types=1);

namespace Extensions\Seo;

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
use Extensions\Seo\Controllers\RobotsController;
use Extensions\Seo\Controllers\SeoAdminController;
use Extensions\Seo\Controllers\SitemapController;
use Extensions\Seo\Enums\SeoLang;
use Extensions\Seo\Enums\SeoPermission;
use Extensions\Seo\Enums\SeoRoute;
use Extensions\Seo\Listeners\SeoMetaBuildListener;
use Extensions\Seo\Listeners\SeoRedirectListener;
use Extensions\Seo\Repositories\SeoMetaRuleRepository;
use Extensions\Seo\Repositories\SeoRedirectRepository;
use Extensions\Seo\Repositories\SeoSettingRepository;
use Extensions\Seo\Seeders\SeoDatabaseSeeder;
use Extensions\Seo\Services\RobotsService;
use Extensions\Seo\Services\SitemapService;

final class SeoProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Seo';
    public const string VENDOR_NAMESPACE = 'vendor/seo';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(SeoSettingRepository::class);
        $container->singleton(SeoMetaRuleRepository::class);
        $container->singleton(SeoRedirectRepository::class);
        $container->singleton(SitemapService::class);
        $container->singleton(RobotsService::class);
        $container->singleton(SeoRedirectListener::class);
        $container->singleton(SeoMetaBuildListener::class);
        $container->singleton(SitemapController::class);
        $container->singleton(RobotsController::class);
        $container->singleton(SeoAdminController::class);
        $container->singleton(SeoDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [SeoDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $rulesRepo = $container->get(SeoMetaRuleRepository::class);
                $redirectRepo = $container->get(SeoRedirectRepository::class);
                $translator = $container->get(TranslatorInterface::class);

                if ($rulesRepo instanceof SeoMetaRuleRepository && $redirectRepo instanceof SeoRedirectRepository && $translator instanceof TranslatorInterface) {
                    $totalRules = $rulesRepo->count();
                    $totalRedirects = $redirectRepo->count();
                    $list[] = new DashboardWidget(
                        key: 'seo_rules',
                        label: $translator->get(SeoLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $totalRules + $totalRedirects,
                        icon: SeoRoute::ADMIN_INDEX->icon(),
                        permission: SeoPermission::VIEW->value,
                        priority: 40,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            40,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addFilter(
            'cache.warmup',
            static function (mixed $artifacts) use ($container): array {
                $list = is_array($artifacts) ? $artifacts : [];
                $sitemap = $container->get(SitemapService::class);
                if ($sitemap instanceof SitemapService) {
                    $sitemap->generate(fresh: true);
                    $list[] = 'sitemap.xml';
                }

                return $list;
            },
            30,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addAction(
            'cache.clear',
            static function () use ($container): void {
                $cache = $container->get(\App\Contracts\CacheStoreInterface::class);
                if ($cache instanceof \App\Contracts\CacheStoreInterface) {
                    $cache->delete('seo_sitemap_xml');
                }
            },
            30,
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
                    key: 'ext.seo',
                    pageName: SeoRoute::ADMIN_INDEX,
                    routeName: SeoRoute::ADMIN_INDEX,
                    labelKey: SeoLang::ADMIN_NAV_LABEL->value,
                    iconClass: SeoRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::CONTENT,
                    order: 35,
                    permission: SeoPermission::VIEW,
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
            name: SeoRoute::SITEMAP->value,
            method: HttpMethod::GET,
            slugKey: 'sitemap.xml',
            controller: SitemapController::class,
            action: 'index',
            group: MiddlewareGroup::GLOBAL,
            localized: false,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ROBOTS->value,
            method: HttpMethod::GET,
            slugKey: 'robots.txt',
            controller: RobotsController::class,
            action: 'index',
            group: MiddlewareGroup::GLOBAL,
            localized: false,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_INDEX->value,
            method: HttpMethod::GET,
            slugKey: SeoLang::ROUTE_ADMIN_INDEX->value,
            controller: SeoAdminController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::VIEW->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_RULES_STORE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_RULES_STORE->value,
            controller: SeoAdminController::class,
            action: 'storeRule',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_RULES_UPDATE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_RULES_UPDATE->value,
            controller: SeoAdminController::class,
            action: 'updateRule',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_RULES_DELETE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_RULES_DELETE->value,
            controller: SeoAdminController::class,
            action: 'deleteRule',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_REDIRECTS_STORE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_REDIRECTS_STORE->value,
            controller: SeoAdminController::class,
            action: 'storeRedirect',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_REDIRECTS_UPDATE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_REDIRECTS_UPDATE->value,
            controller: SeoAdminController::class,
            action: 'updateRedirect',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_REDIRECTS_DELETE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_REDIRECTS_DELETE->value,
            controller: SeoAdminController::class,
            action: 'deleteRedirect',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: SeoRoute::ADMIN_SETTINGS_UPDATE->value,
            method: HttpMethod::POST,
            slugKey: SeoLang::ROUTE_ADMIN_SETTINGS_UPDATE->value,
            controller: SeoAdminController::class,
            action: 'updateSettings',
            group: MiddlewareGroup::WEB,
            permission: SeoPermission::SETTINGS->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: SeoRoute::ADMIN_INDEX->value,
        ));
    }
}
