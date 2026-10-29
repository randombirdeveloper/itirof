<?php

declare(strict_types=1);

namespace Extensions\Feed;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Database\SchemaBuilder;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Feed\Controllers\FeedAdminController;
use Extensions\Feed\Controllers\FeedController;
use Extensions\Feed\Controllers\OgImageController;
use Extensions\Feed\Enums\FeedIcon;
use Extensions\Feed\Enums\FeedLang;
use Extensions\Feed\Enums\FeedPermission;
use Extensions\Feed\Enums\FeedRoute;
use Extensions\Feed\Enums\FeedTable;
use Extensions\Feed\Listeners\FeedHeadLinkListener;
use Extensions\Feed\Listeners\FeedInvalidateListener;
use Extensions\Feed\Listeners\FeedMetaBuildListener;
use Extensions\Feed\Repositories\FeedSettingRepository;
use Extensions\Feed\Seeders\FeedDatabaseSeeder;
use Extensions\Feed\Services\FeedService;
use Extensions\Feed\Services\OgImageGenerator;

final class FeedProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Feed';
    public const string VENDOR_NAMESPACE = 'vendor/feed';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(FeedSettingRepository::class);
        $container->singleton(FeedService::class);
        $container->singleton(OgImageGenerator::class);
        $container->singleton(FeedHeadLinkListener::class);
        $container->singleton(FeedMetaBuildListener::class);
        $container->singleton(FeedInvalidateListener::class);
        $container->singleton(FeedController::class);
        $container->singleton(OgImageController::class);
        $container->singleton(FeedAdminController::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $schema = $container->has(SchemaBuilder::class) ? $container->get(SchemaBuilder::class) : null;
        if ($schema instanceof SchemaBuilder && $schema->hasTable(FeedTable::SETTINGS)) {
            $settingRepo = $container->get(FeedSettingRepository::class);
            if ($settingRepo instanceof FeedSettingRepository) {
                $seeder = new FeedDatabaseSeeder($settingRepo);
                $seeder->run();
            }
        }

        $headListener = $container->get(FeedHeadLinkListener::class);
        if ($headListener instanceof FeedHeadLinkListener) {
            $hooks->addFilter(HookName::HEAD_END, $headListener, 40, self::EXTENSION_NAMESPACE);
        }

        $metaListener = $container->get(FeedMetaBuildListener::class);
        if ($metaListener instanceof FeedMetaBuildListener) {
            $hooks->addFilter(HookName::SEO_META_BUILD, $metaListener, 50, self::EXTENSION_NAMESPACE);
        }

        $invalidateListener = $container->get(FeedInvalidateListener::class);
        if ($invalidateListener instanceof FeedInvalidateListener) {
            $hooks->addAction('content.changed', $invalidateListener, 50, self::EXTENSION_NAMESPACE);
        }

        $hooks->addFilter(
            'cache.warmup',
            static function (mixed $artifacts) use ($container): array {
                $list = is_array($artifacts) ? $artifacts : [];
                $feed = $container->get(FeedService::class);
                if ($feed instanceof FeedService) {
                    $feed->renderRss('en', fresh: true);
                    $feed->renderJson('en', fresh: true);
                    $list[] = 'feed.xml';
                    $list[] = 'feed.json';
                }

                return $list;
            },
            30,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addAction(
            'cache.clear',
            static function () use ($container): void {
                $feed = $container->get(FeedService::class);
                if ($feed instanceof FeedService) {
                    $feed->clearCache();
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
                    key: 'ext.feed',
                    pageName: FeedRoute::ADMIN_INDEX,
                    routeName: FeedRoute::ADMIN_INDEX,
                    labelKey: FeedLang::ADMIN_NAV_LABEL->value,
                    iconClass: FeedIcon::FEED->value,
                    group: AdminNavGroup::EXTENSIONS,
                    order: 33,
                    permission: FeedPermission::VIEW,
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
            name: FeedRoute::RSS->value,
            method: HttpMethod::GET,
            slugKey: FeedLang::ROUTE_RSS->value,
            controller: FeedController::class,
            action: 'rss',
            group: MiddlewareGroup::GLOBAL,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $router->add(new RouteDefinition(
            name: FeedRoute::JSON->value,
            method: HttpMethod::GET,
            slugKey: FeedLang::ROUTE_JSON->value,
            controller: FeedController::class,
            action: 'json',
            group: MiddlewareGroup::GLOBAL,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $router->add(new RouteDefinition(
            name: FeedRoute::OG_IMAGE->value,
            method: HttpMethod::GET,
            slugKey: FeedLang::ROUTE_OG_IMAGE->value,
            controller: OgImageController::class,
            action: 'render',
            group: MiddlewareGroup::GLOBAL,
            localized: false,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $router->add(new RouteDefinition(
            name: FeedRoute::ADMIN_INDEX->value,
            method: HttpMethod::GET,
            slugKey: FeedLang::ROUTE_ADMIN_INDEX->value,
            controller: FeedAdminController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            permission: FeedPermission::VIEW->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: FeedRoute::ADMIN_INDEX->value,
        ));

        $router->add(new RouteDefinition(
            name: FeedRoute::ADMIN_UPDATE->value,
            method: HttpMethod::POST,
            slugKey: FeedLang::ROUTE_ADMIN_UPDATE->value,
            controller: FeedAdminController::class,
            action: 'update',
            group: MiddlewareGroup::WEB,
            permission: FeedPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: FeedRoute::ADMIN_INDEX->value,
        ));
    }
}
