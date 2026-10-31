<?php

declare(strict_types=1);

namespace Extensions\Performance;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Http\Routing\RouteDefinition;
use Extensions\Performance\Controllers\PerformanceAdminController;
use Extensions\Performance\Controllers\WebVitalsActionController;
use Extensions\Performance\Enums\PerformanceLang;
use Extensions\Performance\Enums\PerformancePermission;
use Extensions\Performance\Enums\PerformanceRoute;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Listeners\PerformanceBeaconScriptListener;
use Extensions\Performance\Listeners\PerformanceDashboardWidgetListener;
use Extensions\Performance\Listeners\PerformanceInvalidateListener;
use Extensions\Performance\Listeners\PerformanceSpeculationRulesListener;
use Extensions\Performance\Middleware\PageCacheMiddleware;
use Extensions\Performance\Repositories\PerformanceSettingRepository;
use Extensions\Performance\Repositories\WebVitalsMetricRepository;
use Extensions\Performance\Seeders\PerformanceDatabaseSeeder;
use Extensions\Performance\Services\PageCacheService;
use Extensions\Performance\Services\SpeculationRulesService;
use Extensions\Performance\Services\WebVitalsService;

final class PerformanceProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Performance';
    public const string VENDOR_NAMESPACE = 'vendor/performance';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(PerformanceSettingRepository::class);
        $container->singleton(WebVitalsMetricRepository::class);
        $container->singleton(PageCacheService::class);
        $container->singleton(SpeculationRulesService::class);
        $container->singleton(WebVitalsService::class);
        $container->singleton(PageCacheMiddleware::class);
        $container->singleton(PerformanceInvalidateListener::class);
        $container->singleton(PerformanceSpeculationRulesListener::class);
        $container->singleton(PerformanceBeaconScriptListener::class);
        $container->singleton(PerformanceDashboardWidgetListener::class);
        $container->singleton(PerformanceAdminController::class);
        $container->singleton(WebVitalsActionController::class);
        $container->singleton(PerformanceDatabaseSeeder::class);
        $container->tag(SeederInterface::class, [PerformanceDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            'cache.warmup',
            static function (mixed $artifacts) use ($container): array {
                $list = is_array($artifacts) ? $artifacts : [];
                if ($container->has(HttpKernelInterface::class) && $container->has(RouterInterface::class) && $container->has(ConfigInterface::class)) {
                    $kernel = $container->get(HttpKernelInterface::class);
                    $router = $container->get(RouterInterface::class);
                    $config = $container->get(ConfigInterface::class);
                    if ($kernel instanceof HttpKernelInterface && $router instanceof RouterInterface && $config instanceof ConfigInterface) {
                        $baseUrl = rtrim($config->getString(ConfigKey::APP_URL), '/');
                        $host = (string) (parse_url($baseUrl, PHP_URL_HOST) ?: 'localhost');
                        foreach (['/en/confessions', '/tr/itiraflar'] as $warmPath) {
                            if ($router->matchOrNull(HttpMethod::GET, $warmPath) !== null) {
                                $kernel->handle(new ServerRequest(
                                    HttpMethod::GET->value,
                                    new Uri($baseUrl . $warmPath),
                                    ['Host' => $host],
                                ));
                            }
                        }
                        $list[] = 'page_cache';
                    }
                }

                return $list;
            },
            40,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $settingsRepo = $container->get(PerformanceSettingRepository::class);
                $translator = $container->get(TranslatorInterface::class);

                if ($settingsRepo instanceof PerformanceSettingRepository && $translator instanceof TranslatorInterface) {
                    $settings = $settingsRepo->getMap();
                    $hits = $settingsRepo->num($settings, PerformanceSettingKey::CACHE_HITS->value, 0);
                    $misses = $settingsRepo->num($settings, PerformanceSettingKey::CACHE_MISSES->value, 0);
                    $total = $hits + $misses;
                    $ratio = $total > 0 ? (int) round(($hits / $total) * 100) : 0;

                    $list[] = new DashboardWidget(
                        key: 'performance_cache_ratio',
                        label: $translator->get(PerformanceLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $ratio . '%',
                        icon: PerformanceRoute::ADMIN_INDEX->icon(),
                        permission: PerformancePermission::VIEW->value,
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
                    key: 'ext.performance',
                    pageName: PerformanceRoute::ADMIN_INDEX,
                    routeName: PerformanceRoute::ADMIN_INDEX,
                    labelKey: PerformanceLang::ADMIN_NAV_LABEL->value,
                    iconClass: PerformanceRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::EXTENSIONS,
                    order: 32,
                    permission: PerformancePermission::VIEW,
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
            name: PerformanceRoute::ADMIN_INDEX->value,
            method: HttpMethod::GET,
            slugKey: PerformanceLang::ROUTE_ADMIN_INDEX->value,
            controller: PerformanceAdminController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            permission: PerformancePermission::VIEW->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: PerformanceRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: PerformanceRoute::ADMIN_PURGE->value,
            method: HttpMethod::POST,
            slugKey: PerformanceLang::ROUTE_ADMIN_PURGE->value,
            controller: PerformanceAdminController::class,
            action: 'purgeCache',
            group: MiddlewareGroup::WEB,
            permission: PerformancePermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: PerformanceRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: PerformanceRoute::ADMIN_SETTINGS->value,
            method: HttpMethod::POST,
            slugKey: PerformanceLang::ROUTE_ADMIN_SETTINGS->value,
            controller: PerformanceAdminController::class,
            action: 'updateSettings',
            group: MiddlewareGroup::WEB,
            permission: PerformancePermission::SETTINGS->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: PerformanceRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: PerformanceRoute::ACTIONS_BEACON->value,
            method: HttpMethod::POST,
            slugKey: PerformanceLang::ROUTE_ACTIONS_BEACON->value,
            controller: WebVitalsActionController::class,
            action: 'record',
            group: MiddlewareGroup::API,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
    }
}
