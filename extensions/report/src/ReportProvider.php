<?php

declare(strict_types=1);

namespace Extensions\Report;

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
use Extensions\Report\Controllers\ReportActionController;
use Extensions\Report\Controllers\ReportAdminController;
use Extensions\Report\Enums\ReportLang;
use Extensions\Report\Enums\ReportPermission;
use Extensions\Report\Enums\ReportRoute;
use Extensions\Report\Listeners\ReportActionHookListener;
use Extensions\Report\Listeners\ReportModalHookListener;
use Extensions\Report\Repositories\ReportCaseRepository;
use Extensions\Report\Repositories\ReportCategoryRepository;
use Extensions\Report\Repositories\ReportCategoryTranslationRepository;
use Extensions\Report\Repositories\ReportEntryRepository;
use Extensions\Report\Repositories\ReportSettingRepository;
use Extensions\Report\Seeders\ReportDatabaseSeeder;
use Extensions\Report\Services\ReportService;

final class ReportProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Report';
    public const string VENDOR_NAMESPACE = 'vendor/report';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(ReportCategoryRepository::class);
        $container->singleton(ReportCategoryTranslationRepository::class);
        $container->singleton(ReportCaseRepository::class);
        $container->singleton(ReportEntryRepository::class);
        $container->singleton(ReportSettingRepository::class);
        $container->singleton(ReportService::class);
        $container->singleton(ReportActionHookListener::class);
        $container->singleton(ReportModalHookListener::class);
        $container->singleton(ReportActionController::class);
        $container->singleton(ReportAdminController::class);
        $container->singleton(ReportDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [ReportDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addAction('confession.card.actions', ReportActionHookListener::class, 30, self::EXTENSION_NAMESPACE);
        $hooks->addAction('confession.detail.actions', ReportActionHookListener::class, 30, self::EXTENSION_NAMESPACE);
        $hooks->addAction('confession.comment.actions', ReportActionHookListener::class, 30, self::EXTENSION_NAMESPACE);
        $hooks->addAction('ship.card.actions', ReportActionHookListener::class, 30, self::EXTENSION_NAMESPACE);
        $hooks->addAction(HookName::BODY_END, ReportModalHookListener::class, 30, self::EXTENSION_NAMESPACE);
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(ReportCaseRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($repo instanceof ReportCaseRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new \App\DTO\Admin\DashboardWidget(
                        key: 'reports',
                        label: $translator->get(ReportLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: ReportRoute::ADMIN_INDEX->icon(),
                        permission: ReportPermission::VIEW->value,
                        priority: 30,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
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
                    key: 'ext.report',
                    pageName: ReportRoute::ADMIN_INDEX,
                    routeName: ReportRoute::ADMIN_INDEX,
                    labelKey: ReportLang::ADMIN_NAV_LABEL->value,
                    iconClass: ReportRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::MODERATION,
                    order: 26,
                    permission: ReportPermission::VIEW,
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
            name: ReportRoute::SUBMIT->value,
            method: HttpMethod::POST,
            slugKey: ReportLang::ROUTE_SUBMIT->value,
            controller: ReportActionController::class,
            action: 'submit',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, ReportRoute::ADMIN_INDEX, HttpMethod::GET, ReportLang::ROUTE_ADMIN_INDEX, 'index', ReportPermission::VIEW);
        $this->addAdminRoute($router, ReportRoute::ADMIN_RESOLVE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_RESOLVE, 'resolve', ReportPermission::MODERATE);
        $this->addAdminRoute($router, ReportRoute::ADMIN_CASE_DELETE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_CASE_DELETE, 'deleteCase', ReportPermission::MODERATE);
        $this->addAdminRoute($router, ReportRoute::ADMIN_CATEGORY_STORE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_CATEGORY_STORE, 'storeCategory', ReportPermission::SETTINGS);
        $this->addAdminRoute($router, ReportRoute::ADMIN_CATEGORY_UPDATE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_CATEGORY_UPDATE, 'updateCategory', ReportPermission::SETTINGS);
        $this->addAdminRoute($router, ReportRoute::ADMIN_CATEGORY_TOGGLE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_CATEGORY_TOGGLE, 'toggleCategory', ReportPermission::SETTINGS);
        $this->addAdminRoute($router, ReportRoute::ADMIN_CATEGORY_DELETE, HttpMethod::POST, ReportLang::ROUTE_ADMIN_CATEGORY_DELETE, 'deleteCategory', ReportPermission::SETTINGS);
        $this->addAdminRoute($router, ReportRoute::ADMIN_SETTINGS, HttpMethod::POST, ReportLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', ReportPermission::SETTINGS);
    }

    private function addAdminRoute(
        RouterInterface $router,
        ReportRoute $name,
        HttpMethod $method,
        ReportLang $slugKey,
        string $action,
        ReportPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: ReportAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: ReportRoute::ADMIN_INDEX->value,
        ));
    }
}
