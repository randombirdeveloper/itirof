<?php

declare(strict_types=1);

namespace Extensions\Media;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Media\Controllers\MediaAdminController;
use Extensions\Media\Enums\MediaLang;
use Extensions\Media\Enums\MediaPermission;
use Extensions\Media\Enums\MediaRoute;
use Extensions\Media\Jobs\GenerateMediaVariantsJob;
use Extensions\Media\Repositories\MediaItemRepository;
use Extensions\Media\Repositories\MediaItemTranslationRepository;
use Extensions\Media\Repositories\MediaSettingRepository;
use Extensions\Media\Repositories\MediaVariantRepository;
use Extensions\Media\Seeders\MediaDatabaseSeeder;
use Extensions\Media\Services\MediaImageProcessor;
use Extensions\Media\Services\MediaOptionsSource;
use Extensions\Media\Services\MediaService;

final class MediaProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Media';
    public const string VENDOR_NAMESPACE = 'vendor/media';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(MediaItemRepository::class);
        $container->singleton(MediaItemTranslationRepository::class);
        $container->singleton(MediaVariantRepository::class);
        $container->singleton(MediaSettingRepository::class);
        $container->singleton(MediaImageProcessor::class);
        $container->singleton(MediaService::class);
        $container->singleton(MediaOptionsSource::class);
        $container->singleton(GenerateMediaVariantsJob::class);
        $container->singleton(MediaAdminController::class);
        $container->singleton(MediaDatabaseSeeder::class);

        $container->tag(PropOptionsSourceInterface::class, [MediaOptionsSource::class]);
        $container->tag(SeederInterface::class, [MediaDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        if ($container->has(ThemeComponentRegistryInterface::class)) {
            $registry = $container->get(ThemeComponentRegistryInterface::class);
            $source = $container->get(MediaOptionsSource::class);
            if ($registry instanceof ThemeComponentRegistryInterface && $source instanceof PropOptionsSourceInterface) {
                $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $source);
            }
        }

        if ($container->has(JobRegistryInterface::class)) {
            $jobs = $container->get(JobRegistryInterface::class);
            if ($jobs instanceof JobRegistryInterface) {
                $jobs->register(GenerateMediaVariantsJob::JOB_KEY, GenerateMediaVariantsJob::class, self::EXTENSION_NAMESPACE);
            }
        }

        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $repo = $container->get(MediaItemRepository::class);
                $translator = $container->get(\App\Contracts\TranslatorInterface::class);
                if ($repo instanceof MediaItemRepository && $translator instanceof \App\Contracts\TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'media',
                        label: $translator->get(MediaLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $repo->count(),
                        icon: MediaRoute::ADMIN_INDEX->icon(),
                        permission: MediaPermission::VIEW->value,
                        priority: 35,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            35,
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
                    key: 'ext.media',
                    pageName: MediaRoute::ADMIN_INDEX,
                    routeName: MediaRoute::ADMIN_INDEX,
                    labelKey: MediaLang::ADMIN_NAV_LABEL->value,
                    iconClass: MediaRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::CONTENT,
                    order: 24,
                    permission: MediaPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addAdminRoute($router, MediaRoute::ADMIN_INDEX, HttpMethod::GET, MediaLang::ROUTE_ADMIN_INDEX, 'index', MediaPermission::VIEW);
        $this->addAdminRoute($router, MediaRoute::ADMIN_UPLOAD, HttpMethod::POST, MediaLang::ROUTE_ADMIN_UPLOAD, 'upload', MediaPermission::UPLOAD);
        $this->addAdminRoute($router, MediaRoute::ADMIN_UPDATE, HttpMethod::POST, MediaLang::ROUTE_ADMIN_UPDATE, 'update', MediaPermission::UPLOAD);
        $this->addAdminRoute($router, MediaRoute::ADMIN_DELETE, HttpMethod::POST, MediaLang::ROUTE_ADMIN_DELETE, 'delete', MediaPermission::DELETE);
        $this->addAdminRoute($router, MediaRoute::ADMIN_SETTINGS, HttpMethod::POST, MediaLang::ROUTE_ADMIN_SETTINGS, 'updateSettings', MediaPermission::SETTINGS);
    }

    private function addAdminRoute(
        RouterInterface $router,
        MediaRoute $name,
        HttpMethod $method,
        MediaLang $slugKey,
        string $action,
        MediaPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: MediaAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: MediaRoute::ADMIN_INDEX->value,
        ));
    }
}

