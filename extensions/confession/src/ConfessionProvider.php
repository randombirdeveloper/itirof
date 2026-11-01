<?php

declare(strict_types=1);

namespace Extensions\Confession;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\SeederInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\RouteName;
use App\Extensions\AdminNavItem;
use App\Hooks\HookContext;
use App\Http\Routing\RouteDefinition;
use Extensions\Confession\Controllers\ConfessionActionController;
use Extensions\Confession\Controllers\ConfessionAdminController;
use Extensions\Confession\Controllers\ConfessionPageController;
use Extensions\Confession\Enums\ConfessionHook;
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionPermission;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Listeners\ConfessionComponentDataListener;
use Extensions\Confession\Listeners\ConfessionReportTargetListener;
use Extensions\Confession\Repositories\AppealRepository;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\AuthorRoleTranslationRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\CategoryTranslationRepository;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\ConfessionTagRepository;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Confession\Repositories\FaqTranslationRepository;
use Extensions\Confession\Repositories\KvkkMatrixRepository;
use Extensions\Confession\Repositories\KvkkMatrixTranslationRepository;
use Extensions\Confession\Repositories\ReactionRepository;
use Extensions\Confession\Repositories\SettingRepository;
use Extensions\Confession\Repositories\SettingTranslationRepository;
use Extensions\Confession\Repositories\TagRepository;
use Extensions\Confession\Scheduling\RefreshPopularConfessionsTask;
use Extensions\Confession\Seeders\ConfessionContentSeeder;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Confession\Seeders\ConfessionFaqAndLegalSeeder;
use Extensions\Confession\Seeders\ConfessionMenuAndLayoutSeeder;
use Extensions\Confession\Seeders\ConfessionTaxonomySeeder;
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CategoryOptionsSource;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionAdminService;
use Extensions\Confession\Services\ConfessionSeoService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\FaqGroupOptionsSource;
use Extensions\Confession\Services\FaqService;
use Extensions\Confession\Services\ReactionService;
use Extensions\Confession\Services\SettingService;
use Extensions\Confession\Services\StoryService;

final class ConfessionProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Confession';
    public const string VENDOR_NAMESPACE = 'vendor/confession';

    public function register(ContainerInterface $container): void
    {
        foreach ([
            SettingRepository::class, SettingTranslationRepository::class,
            CategoryRepository::class, CategoryTranslationRepository::class,
            AuthorRoleRepository::class, AuthorRoleTranslationRepository::class,
            TagRepository::class, ConfessionRepository::class, ConfessionTagRepository::class,
            CommentRepository::class, ReactionRepository::class, AppealRepository::class,
            FaqRepository::class, FaqTranslationRepository::class,
            KvkkMatrixRepository::class, KvkkMatrixTranslationRepository::class,
            SettingService::class, ConfessionService::class, ConfessionAdminService::class,
            StoryService::class, CommentService::class, ReactionService::class,
            AppealService::class, FaqService::class, ConfessionSeoService::class,
            CategoryOptionsSource::class, FaqGroupOptionsSource::class,
            ConfessionTaxonomySeeder::class, ConfessionContentSeeder::class,
            ConfessionFaqAndLegalSeeder::class, ConfessionMenuAndLayoutSeeder::class,
            ConfessionDatabaseSeeder::class, ConfessionComponentDataListener::class,
            ConfessionReportTargetListener::class, RefreshPopularConfessionsTask::class,
            ConfessionPageController::class, ConfessionActionController::class,
            ConfessionAdminController::class,
        ] as $class) {
            $container->singleton($class);
        }

        $container->tag(PropOptionsSourceInterface::class, [CategoryOptionsSource::class, FaqGroupOptionsSource::class]);
        $container->tag(SeederInterface::class, [ConfessionDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $catSource = $container->get(CategoryOptionsSource::class);
        $faqSource = $container->get(FaqGroupOptionsSource::class);

        if ($registry instanceof ThemeComponentRegistryInterface) {
            if ($catSource instanceof PropOptionsSourceInterface) {
                $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $catSource);
            }
            if ($faqSource instanceof PropOptionsSourceInterface) {
                $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $faqSource);
            }
        }

        if ($container->has(SchedulerInterface::class)) {
            $scheduler = $container->get(SchedulerInterface::class);
            $task = $container->get(RefreshPopularConfessionsTask::class);
            if ($scheduler instanceof SchedulerInterface && $task instanceof RefreshPopularConfessionsTask) {
                $scheduler->register($task);
            }
        }

        $hooks->addFilter(
            ConfessionHook::REPORT_TARGET_RESOLVE->value,
            static function (mixed $val, HookContext $ctx) use ($container): mixed {
                $listener = $container->get(ConfessionReportTargetListener::class);

                return $listener instanceof ConfessionReportTargetListener ? $listener->resolveTarget($val, $ctx) : $val;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            ConfessionHook::REPORT_TARGET_MODERATE->value,
            static function (mixed $val, HookContext $ctx) use ($container): mixed {
                $listener = $container->get(ConfessionReportTargetListener::class);

                return $listener instanceof ConfessionReportTargetListener ? $listener->moderateTarget($val, $ctx) : $val;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addAction(
            HookName::CONTENT_SCREEN_RESOLVED,
            static function (HookContext $ctx) use ($container): void {
                $listener = $container->get(ConfessionReportTargetListener::class);
                if ($listener instanceof ConfessionReportTargetListener) {
                    $listener->onScreenResolved($ctx);
                }
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(ConfessionRepository::class);
                $translator = $container->get(TranslatorInterface::class);
                if ($repo instanceof ConfessionRepository && $translator instanceof TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'confessions',
                        label: $translator->get(ConfessionLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: ConfessionIcon::ADMIN_NAV->value,
                        permission: ConfessionPermission::VIEW->value,
                        priority: 20,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            HookName::SEO_SITEMAP_ENTRIES,
            static function (mixed $val) use ($container): mixed {
                $service = $container->get(ConfessionSeoService::class);

                return $service instanceof ConfessionSeoService ? $service->provideSitemapEntries($val) : $val;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            HookName::FEED_ITEMS,
            static function (mixed $val) use ($container): mixed {
                $service = $container->get(ConfessionSeoService::class);

                return $service instanceof ConfessionSeoService ? $service->provideFeedItems($val) : $val;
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
                    key: 'ext.confession',
                    pageName: ConfessionRoute::ADMIN_INDEX,
                    routeName: ConfessionRoute::ADMIN_INDEX,
                    labelKey: ConfessionLang::ADMIN_NAV_LABEL->value,
                    iconClass: ConfessionIcon::ADMIN_NAV->value,
                    group: AdminNavGroup::COMMUNITY,
                    order: 30,
                    permission: ConfessionPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $router->add(new RouteDefinition(name: ConfessionRoute::ROOT->value, method: HttpMethod::GET, slugKey: '', controller: ConfessionPageController::class, action: 'home', group: MiddlewareGroup::WEB, localized: false, extensionNamespace: self::EXTENSION_NAMESPACE));
        $router->add(new RouteDefinition(name: ConfessionRoute::LOCALE_ROOT->value, method: HttpMethod::GET, slugKey: '', controller: ConfessionPageController::class, action: 'home', group: MiddlewareGroup::WEB, localized: true, extensionNamespace: self::EXTENSION_NAMESPACE));
        $router->add(new RouteDefinition(name: RouteName::HOME, method: HttpMethod::GET, slugKey: LangKey::ROUTE_HOME, controller: ConfessionPageController::class, action: 'home', group: MiddlewareGroup::WEB, localized: true, extensionNamespace: self::EXTENSION_NAMESPACE));
        $this->addRoute($router, ConfessionRoute::HOME, HttpMethod::GET, ConfessionLang::ROUTE_HOME, ConfessionPageController::class, 'home');
        $this->addRoute($router, ConfessionRoute::SUBMIT, HttpMethod::GET, ConfessionLang::ROUTE_SUBMIT, ConfessionPageController::class, 'submit');
        $this->addRoute($router, ConfessionRoute::DETAIL, HttpMethod::GET, ConfessionLang::ROUTE_DETAIL, ConfessionPageController::class, 'detail', ['slug' => '[a-z0-9-]+']);
        $this->addRoute($router, ConfessionRoute::BOOKMARKS, HttpMethod::GET, ConfessionLang::ROUTE_BOOKMARKS, ConfessionPageController::class, 'bookmarks');
        $this->addRoute($router, ConfessionRoute::APPEAL, HttpMethod::GET, ConfessionLang::ROUTE_APPEAL, ConfessionPageController::class, 'appeal');
        $this->addRoute($router, ConfessionRoute::KVKK, HttpMethod::GET, ConfessionLang::ROUTE_KVKK, ConfessionPageController::class, 'kvkk');
        $this->addRoute($router, ConfessionRoute::ACTION_STORE, HttpMethod::POST, ConfessionLang::ROUTE_ACTION_STORE, ConfessionActionController::class, 'storeConfession');
        $this->addRoute($router, ConfessionRoute::ACTION_COMMENT, HttpMethod::POST, ConfessionLang::ROUTE_ACTION_COMMENT, ConfessionActionController::class, 'storeComment', ['id' => '[0-9]+']);
        $this->addRoute($router, ConfessionRoute::ACTION_REACT, HttpMethod::POST, ConfessionLang::ROUTE_ACTION_REACT, ConfessionActionController::class, 'toggleReaction');
        $this->addRoute($router, ConfessionRoute::ACTION_APPEAL, HttpMethod::POST, ConfessionLang::ROUTE_ACTION_APPEAL, ConfessionActionController::class, 'storeAppeal');
        $this->addRoute($router, ConfessionRoute::ACTION_APPEAL_STATUS, HttpMethod::POST, ConfessionLang::ROUTE_ACTION_APPEAL_STATUS, ConfessionActionController::class, 'lookupAppeal');
        $this->addRoute($router, ConfessionRoute::ADMIN_INDEX, HttpMethod::GET, ConfessionLang::ROUTE_ADMIN_INDEX, ConfessionAdminController::class, 'index', [], ConfessionPermission::VIEW);
        $this->addRoute($router, ConfessionRoute::ADMIN_CONFESSION_STATUS, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_CONFESSION_STATUS, ConfessionAdminController::class, 'updateConfessionStatus', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_CONFESSION_DELETE, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_CONFESSION_DELETE, ConfessionAdminController::class, 'deleteConfession', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_COMMENT_STATUS, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_COMMENT_STATUS, ConfessionAdminController::class, 'updateCommentStatus', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_COMMENT_DELETE, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_COMMENT_DELETE, ConfessionAdminController::class, 'deleteComment', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_APPEAL_STATUS, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_APPEAL_STATUS, ConfessionAdminController::class, 'updateAppealStatus', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_APPEAL_DELETE, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_APPEAL_DELETE, ConfessionAdminController::class, 'deleteAppeal', [], ConfessionPermission::MODERATE);
        $this->addRoute($router, ConfessionRoute::ADMIN_SETTINGS_UPDATE, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_SETTINGS_UPDATE, ConfessionAdminController::class, 'updateSettings', [], ConfessionPermission::SETTINGS);
        $this->addRoute($router, ConfessionRoute::ADMIN_BULK_MODERATE, HttpMethod::POST, ConfessionLang::ROUTE_ADMIN_BULK_MODERATE, ConfessionAdminController::class, 'bulkModerate', [], ConfessionPermission::MODERATE);
    }

    private function addRoute(
        RouterInterface $router,
        ConfessionRoute $name,
        HttpMethod $method,
        ConfessionLang $slugKey,
        string $controller,
        string $action,
        array $constraints = [],
        ?ConfessionPermission $permission = null,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: $controller,
            action: $action,
            group: MiddlewareGroup::WEB,
            constraints: $constraints,
            localized: true,
            permission: $permission?->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: $permission !== null,
            pageName: $permission !== null ? ConfessionRoute::ADMIN_INDEX->value : $name->value,
        ));
    }
}
