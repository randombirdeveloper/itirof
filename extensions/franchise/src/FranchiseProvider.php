<?php

declare(strict_types=1);

namespace Extensions\Franchise;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Contracts\SiteContextInterface;
use App\Database\SchemaBuilder;
use App\Enums\AdminNavGroup;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Franchise\Controllers\FranchiseActionController;
use Extensions\Franchise\Controllers\FranchiseAdminController;
use Extensions\Franchise\Controllers\FranchisePageController;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\Enums\FranchisePermission;
use Extensions\Franchise\Enums\FranchiseRoute;
use Extensions\Franchise\Enums\FranchiseTable;
use Extensions\Franchise\Listeners\FranchiseHeaderListener;
use Extensions\Franchise\Listeners\SiteResolveListener;
use Extensions\Franchise\Repositories\FranchiseApplicationRepository;
use Extensions\Franchise\Repositories\FranchiseSettingRepository;
use Extensions\Franchise\Repositories\FranchiseSiteRepository;
use Extensions\Franchise\Repositories\FranchiseTokenRepository;
use Extensions\Franchise\Seeders\FranchiseDatabaseSeeder;
use Extensions\Franchise\Services\FranchiseProvisioner;
use Extensions\Franchise\Services\FranchiseService;
use Extensions\Franchise\Services\SubdomainValidator;

final class FranchiseProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Franchise';
    public const string VENDOR_NAMESPACE = 'vendor/franchise';

    public function register(ContainerInterface $container): void
    {
        if ($container->has(SiteContextInterface::class)) {
            $ctx = $container->get(SiteContextInterface::class);
            if ($ctx instanceof SiteContextInterface) {
                $ctx->pinGlobalTable(
                    FranchiseTable::SITES,
                    FranchiseTable::APPLICATIONS,
                    FranchiseTable::TOKENS,
                    FranchiseTable::SETTINGS,
                );
            }
        }

        $container->singleton(FranchiseSiteRepository::class);
        $container->singleton(FranchiseApplicationRepository::class);
        $container->singleton(FranchiseTokenRepository::class);
        $container->singleton(FranchiseSettingRepository::class);
        $container->singleton(SubdomainValidator::class);
        $container->singleton(FranchiseProvisioner::class);
        $container->singleton(FranchiseService::class);
        $container->singleton(SiteResolveListener::class);
        $container->singleton(FranchiseHeaderListener::class);
        $container->singleton(FranchisePageController::class);
        $container->singleton(FranchiseActionController::class);
        $container->singleton(FranchiseAdminController::class);
        $container->singleton(FranchiseDatabaseSeeder::class);
        $container->tag(SeederInterface::class, [FranchiseDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $this->ensureDefaultSettings($container);

        $hooks->addFilter(
            \App\Enums\HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(FranchiseSiteRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($repo instanceof FranchiseSiteRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new \App\DTO\Admin\DashboardWidget(
                        key: 'franchises',
                        label: $translator->get(FranchiseLang::ADMIN_NAV->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: FranchiseRoute::ADMIN_INDEX->icon(),
                        permission: FranchisePermission::VIEW->value,
                        priority: 50,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            50,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addFilter(
            \App\Enums\HookName::SEO_SITEMAP_ENTRIES,
            static function (mixed $payload) use ($container): mixed {
                if (!is_array($payload) || !class_exists(\Extensions\Seo\DTO\SitemapEntry::class)) {
                    return $payload;
                }
                $siteUrl = is_string($payload['site_url'] ?? null) ? rtrim($payload['site_url'], '/') : '';
                $entries = isset($payload['entries']) && is_array($payload['entries']) ? $payload['entries'] : [];
                $service = $container->get(FranchiseService::class);
                if ($service instanceof FranchiseService) {
                    $sites = $service->listSites(activeOnly: true);
                    foreach ($sites as $site) {
                        if (!is_array($site)) {
                            continue;
                        }
                        $url = is_string($site['url'] ?? null) ? $site['url'] : '';
                        if ($url !== '') {
                            $entries[] = new \Extensions\Seo\DTO\SitemapEntry(
                                loc: $url,
                                lastmod: date('Y-m-d'),
                                changefreq: \Extensions\Seo\Enums\SeoChangeFreq::DAILY,
                                priority: 0.9,
                            );
                        }
                    }
                    if ($siteUrl !== '') {
                        foreach (\App\Enums\Locale::cases() as $loc) {
                            $entries[] = new \Extensions\Seo\DTO\SitemapEntry(
                                loc: $siteUrl . '/' . $loc->value . '/communities',
                                lastmod: date('Y-m-d'),
                                changefreq: \Extensions\Seo\Enums\SeoChangeFreq::WEEKLY,
                                priority: 0.8,
                            );
                        }
                    }
                }
                $payload['entries'] = $entries;

                return $payload;
            },
            40,
            self::EXTENSION_NAMESPACE,
        );

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $nav = $container->get(AdminNavigationRegistryInterface::class);
            if ($nav instanceof AdminNavigationRegistryInterface) {
                $nav->register(new AdminNavItem(
                    key: 'ext.franchise',
                    pageName: FranchiseRoute::ADMIN_INDEX,
                    routeName: FranchiseRoute::ADMIN_INDEX,
                    labelKey: FranchiseLang::ADMIN_NAV->value,
                    iconClass: FranchiseRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::EXTENSIONS,
                    order: 65,
                    permission: FranchisePermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function ensureDefaultSettings(ContainerInterface $container): void
    {
        if (!$container->has(SchemaBuilder::class)) {
            return;
        }
        $schema = $container->get(SchemaBuilder::class);
        if (!$schema instanceof SchemaBuilder || !$schema->hasTable(FranchiseTable::SETTINGS)) {
            return;
        }
        $seeder = $container->get(FranchiseDatabaseSeeder::class);
        if ($seeder instanceof FranchiseDatabaseSeeder) {
            $seeder->run();
        }
    }

    private function registerRoutes(RouterInterface $router): void
    {
        $router->add(new RouteDefinition(
            name: FranchiseRoute::DIRECTORY->value,
            method: HttpMethod::GET,
            slugKey: FranchiseLang::ROUTE_DIRECTORY->value,
            controller: FranchisePageController::class,
            action: 'directory',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            pageName: FranchiseRoute::DIRECTORY->value,
        ));
        $router->add(new RouteDefinition(
            name: FranchiseRoute::APPLY->value,
            method: HttpMethod::POST,
            slugKey: FranchiseLang::ROUTE_APPLY->value,
            controller: FranchiseActionController::class,
            action: 'apply',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
        $router->add(new RouteDefinition(
            name: FranchiseRoute::SSO_CONSUME->value,
            method: HttpMethod::GET,
            slugKey: FranchiseLang::ROUTE_SSO_CONSUME->value,
            controller: FranchiseActionController::class,
            action: 'consumeSso',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, FranchiseRoute::ADMIN_INDEX, HttpMethod::GET, FranchiseLang::ROUTE_ADMIN_INDEX, 'index', FranchisePermission::VIEW);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_SETUP, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_SETUP, 'saveSetup', FranchisePermission::SETTINGS);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_SITE_STORE, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_SITE_STORE, 'storeSite', FranchisePermission::MANAGE);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_SITE_UPDATE, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_SITE_UPDATE, 'updateSite', FranchisePermission::MANAGE);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_SITE_STATUS, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_SITE_STATUS, 'updateStatus', FranchisePermission::MANAGE);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_APPLICATION_REVIEW, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_APPLICATION_REVIEW, 'reviewApplication', FranchisePermission::MANAGE);
        $this->addAdminRoute($router, FranchiseRoute::ADMIN_SSO, HttpMethod::POST, FranchiseLang::ROUTE_ADMIN_SSO, 'generateSso', FranchisePermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        FranchiseRoute $name,
        HttpMethod $method,
        FranchiseLang $slugKey,
        string $action,
        FranchisePermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: FranchiseAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: FranchiseRoute::ADMIN_INDEX->value,
        ));
    }
}
