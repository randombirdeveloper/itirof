<?php

declare(strict_types=1);

namespace Extensions\Notification;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Notification\Controllers\NotificationAdminController;
use Extensions\Notification\Controllers\NotificationController;
use Extensions\Notification\Enums\NotificationLang;
use Extensions\Notification\Enums\NotificationPermission;
use Extensions\Notification\Enums\NotificationRoute;
use Extensions\Notification\Listeners\NotificationDispatchListener;
use Extensions\Notification\Listeners\NotificationHeaderListener;
use Extensions\Notification\Repositories\NotificationItemRepository;
use Extensions\Notification\Repositories\NotificationPreferenceRepository;
use Extensions\Notification\Repositories\NotificationSettingRepository;
use Extensions\Notification\Seeders\NotificationDatabaseSeeder;
use Extensions\Notification\Services\NotificationService;

final class NotificationProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Notification';
    public const string VENDOR_NAMESPACE = 'vendor/notification';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(NotificationItemRepository::class);
        $container->singleton(NotificationPreferenceRepository::class);
        $container->singleton(NotificationSettingRepository::class);
        $container->singleton(NotificationService::class);
        $container->singleton(NotificationDispatchListener::class);
        $container->singleton(NotificationHeaderListener::class);
        $container->singleton(NotificationController::class);
        $container->singleton(NotificationAdminController::class);
        $container->singleton(NotificationDatabaseSeeder::class);
        $container->singleton(\Extensions\Notification\Jobs\BroadcastNotificationJob::class);

        $container->tag(SeederInterface::class, [NotificationDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addAction(HookName::NOTIFICATION_DISPATCH, NotificationDispatchListener::class, 20, self::EXTENSION_NAMESPACE);
        $hooks->addAction(HookName::HEADER_AFTER, NotificationHeaderListener::class, 20, self::EXTENSION_NAMESPACE);

        if ($container->has(\App\Contracts\JobRegistryInterface::class)) {
            $jobs = $container->get(\App\Contracts\JobRegistryInterface::class);
            if ($jobs instanceof \App\Contracts\JobRegistryInterface) {
                $jobs->register(\Extensions\Notification\Jobs\BroadcastNotificationJob::class::JOB_KEY, \Extensions\Notification\Jobs\BroadcastNotificationJob::class, self::EXTENSION_NAMESPACE);
            }
        }

        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(NotificationItemRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($repo instanceof NotificationItemRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'notifications',
                        label: $translator->get(NotificationLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: NotificationRoute::ADMIN_INDEX->icon(),
                        permission: NotificationPermission::VIEW->value,
                        priority: 55,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            55,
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
                    key: 'ext.notification',
                    pageName: NotificationRoute::ADMIN_INDEX,
                    routeName: NotificationRoute::ADMIN_INDEX,
                    labelKey: NotificationLang::ADMIN_NAV_LABEL->value,
                    iconClass: NotificationRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::MODERATION,
                    order: 27,
                    permission: NotificationPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addUserRoute($router, NotificationRoute::FEED, HttpMethod::GET, NotificationLang::ROUTE_FEED, 'feed');
        $this->addUserRoute($router, NotificationRoute::READ, HttpMethod::POST, NotificationLang::ROUTE_READ, 'markRead');
        $this->addUserRoute($router, NotificationRoute::READ_ALL, HttpMethod::POST, NotificationLang::ROUTE_READ_ALL, 'markAllRead');
        $this->addUserRoute($router, NotificationRoute::PREFERENCES, HttpMethod::POST, NotificationLang::ROUTE_PREFERENCES, 'updatePreferences');

        $this->addAdminRoute($router, NotificationRoute::ADMIN_INDEX, HttpMethod::GET, NotificationLang::ROUTE_ADMIN_INDEX, 'index', NotificationPermission::VIEW);
        $this->addAdminRoute($router, NotificationRoute::ADMIN_BROADCAST, HttpMethod::POST, NotificationLang::ROUTE_ADMIN_BROADCAST, 'broadcast', NotificationPermission::MANAGE);
        $this->addAdminRoute($router, NotificationRoute::ADMIN_SETTINGS, HttpMethod::POST, NotificationLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', NotificationPermission::MANAGE);
        $this->addAdminRoute($router, NotificationRoute::ADMIN_DELETE, HttpMethod::POST, NotificationLang::ROUTE_ADMIN_DELETE, 'delete', NotificationPermission::MANAGE);
    }

    private function addUserRoute(RouterInterface $router, NotificationRoute $name, HttpMethod $method, NotificationLang $slugKey, string $action): void
    {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: NotificationController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
    }

    private function addAdminRoute(
        RouterInterface $router,
        NotificationRoute $name,
        HttpMethod $method,
        NotificationLang $slugKey,
        string $action,
        NotificationPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: NotificationAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: NotificationRoute::ADMIN_INDEX->value,
        ));
    }
}
