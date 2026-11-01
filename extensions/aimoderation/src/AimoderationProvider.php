<?php

declare(strict_types=1);

namespace Extensions\Aimoderation;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Aimoderation\Controllers\AimoderationAdminController;
use Extensions\Aimoderation\Enums\AimoderationLang;
use Extensions\Aimoderation\Enums\AimoderationPermission;
use Extensions\Aimoderation\Enums\AimoderationRoute;
use Extensions\Aimoderation\Jobs\AimoderationScreenJob;
use Extensions\Aimoderation\Listeners\AimoderationScreenListener;
use Extensions\Aimoderation\Repositories\AimoderationSettingRepository;
use Extensions\Aimoderation\Repositories\AimoderationUsageRepository;
use Extensions\Aimoderation\Repositories\AimoderationVerdictRepository;
use Extensions\Aimoderation\Seeders\AimoderationDatabaseSeeder;
use Extensions\Aimoderation\Services\AimoderationService;
use Extensions\Aimoderation\Services\AiProviderClient;

final class AimoderationProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Aimoderation';
    public const string VENDOR_NAMESPACE = 'vendor/aimoderation';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(AimoderationSettingRepository::class);
        $container->singleton(AimoderationVerdictRepository::class);
        $container->singleton(AimoderationUsageRepository::class);
        $container->singleton(AiProviderClient::class);
        $container->singleton(AimoderationService::class);
        $container->singleton(AimoderationScreenJob::class);
        $container->singleton(AimoderationScreenListener::class);
        $container->singleton(AimoderationAdminController::class);
        $container->singleton(AimoderationDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [AimoderationDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(HookName::CONTENT_SCREEN, AimoderationScreenListener::class, 50, self::EXTENSION_NAMESPACE);
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $usage = $container->get(AimoderationUsageRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($usage instanceof AimoderationUsageRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new \App\DTO\Admin\DashboardWidget(
                        key: 'ai_moderation',
                        label: $translator->get(AimoderationLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $usage->getTodayRequestCount(gmdate('Y-m-d')),
                        icon: AimoderationRoute::ADMIN_INDEX->icon(),
                        permission: AimoderationPermission::VIEW->value,
                        priority: 40,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            40,
            self::EXTENSION_NAMESPACE,
        );

        if ($container->has(JobRegistryInterface::class)) {
            $jobs = $container->get(JobRegistryInterface::class);
            if ($jobs instanceof JobRegistryInterface) {
                $jobs->register(AimoderationScreenJob::JOB_KEY, AimoderationScreenJob::class, self::EXTENSION_NAMESPACE);
            }
        }

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.aimoderation',
                    pageName: AimoderationRoute::ADMIN_INDEX,
                    routeName: AimoderationRoute::ADMIN_INDEX,
                    labelKey: AimoderationLang::ADMIN_NAV_LABEL->value,
                    iconClass: AimoderationRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::MODERATION,
                    order: 29,
                    permission: AimoderationPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addAdminRoute($router, AimoderationRoute::ADMIN_INDEX, HttpMethod::GET, AimoderationLang::ROUTE_ADMIN_INDEX, 'index', AimoderationPermission::VIEW);
        $this->addAdminRoute($router, AimoderationRoute::ADMIN_SETTINGS, HttpMethod::POST, AimoderationLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', AimoderationPermission::SETTINGS);
        $this->addAdminRoute($router, AimoderationRoute::ADMIN_TEST, HttpMethod::POST, AimoderationLang::ROUTE_ADMIN_TEST, 'testSample', AimoderationPermission::SETTINGS);
        $this->addAdminRoute($router, AimoderationRoute::ADMIN_OVERRIDE, HttpMethod::POST, AimoderationLang::ROUTE_ADMIN_OVERRIDE, 'overrideVerdict', AimoderationPermission::SETTINGS);
    }

    private function addAdminRoute(
        RouterInterface $router,
        AimoderationRoute $name,
        HttpMethod $method,
        AimoderationLang $slugKey,
        string $action,
        AimoderationPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: AimoderationAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: AimoderationRoute::ADMIN_INDEX->value,
        ));
    }
}
