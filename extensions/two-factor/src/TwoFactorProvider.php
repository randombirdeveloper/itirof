<?php

declare(strict_types=1);

namespace Extensions\TwoFactor;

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
use Extensions\TwoFactor\Controllers\TwoFactorAdminController;
use Extensions\TwoFactor\Controllers\TwoFactorController;
use Extensions\TwoFactor\Enums\TwoFactorLang;
use Extensions\TwoFactor\Enums\TwoFactorPermission;
use Extensions\TwoFactor\Enums\TwoFactorRoute;
use Extensions\TwoFactor\Repositories\TwoFactorRecoveryCodeRepository;
use Extensions\TwoFactor\Repositories\TwoFactorSecretRepository;
use Extensions\TwoFactor\Repositories\TwoFactorSettingRepository;
use Extensions\TwoFactor\Seeders\TwoFactorDatabaseSeeder;
use Extensions\TwoFactor\Services\TotpCipher;
use Extensions\TwoFactor\Services\TwoFactorChallengeListener;
use Extensions\TwoFactor\Services\TwoFactorService;

final class TwoFactorProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\TwoFactor';
    public const string VENDOR_NAMESPACE = 'vendor/two-factor';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(TwoFactorSecretRepository::class);
        $container->singleton(TwoFactorRecoveryCodeRepository::class);
        $container->singleton(TwoFactorSettingRepository::class);
        $container->singleton(TotpCipher::class);
        $container->singleton(TwoFactorService::class);
        $container->singleton(TwoFactorChallengeListener::class);
        $container->singleton(TwoFactorController::class);
        $container->singleton(TwoFactorAdminController::class);
        $container->singleton(TwoFactorDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [TwoFactorDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            HookName::AUTH_CHALLENGE,
            TwoFactorChallengeListener::class,
            20,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $service = $container->get(TwoFactorService::class);
                $translator = $container->has(TranslatorInterface::class) ? $container->get(TranslatorInterface::class) : null;
                if ($service instanceof TwoFactorService) {
                    $label = $translator instanceof TranslatorInterface
                        ? $translator->get(TwoFactorLang::WIDGET_ENROLLED->value, [], null, self::VENDOR_NAMESPACE)
                        : TwoFactorLang::WIDGET_ENROLLED->value;
                    $list[] = new DashboardWidget(
                        key: 'twofactor.enrolled',
                        label: $label,
                        value: $service->countEnrolled(),
                        icon: TwoFactorRoute::ADMIN_INDEX->icon(),
                        permission: TwoFactorPermission::VIEW->value,
                        priority: 52,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            52,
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
                    key: 'ext.twofactor',
                    pageName: TwoFactorRoute::ADMIN_INDEX,
                    routeName: TwoFactorRoute::ADMIN_INDEX,
                    labelKey: TwoFactorLang::ADMIN_NAV->value,
                    iconClass: TwoFactorRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::ACCESS,
                    order: 35,
                    permission: TwoFactorPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addUserRoute($router, TwoFactorRoute::CHALLENGE, HttpMethod::GET, TwoFactorLang::ROUTE_CHALLENGE, 'challenge');
        $this->addUserRoute($router, TwoFactorRoute::VERIFY, HttpMethod::POST, TwoFactorLang::ROUTE_VERIFY, 'verify');
        $this->addUserRoute($router, TwoFactorRoute::ENROLL, HttpMethod::POST, TwoFactorLang::ROUTE_ENROLL, 'enroll');
        $this->addUserRoute($router, TwoFactorRoute::DISABLE, HttpMethod::POST, TwoFactorLang::ROUTE_DISABLE, 'disable');

        $this->addAdminRoute($router, TwoFactorRoute::ADMIN_INDEX, HttpMethod::GET, TwoFactorLang::ROUTE_ADMIN_INDEX, 'index', TwoFactorPermission::VIEW);
        $this->addAdminRoute($router, TwoFactorRoute::ADMIN_SETTINGS, HttpMethod::POST, TwoFactorLang::ROUTE_ADMIN_SETTINGS, 'saveSettings', TwoFactorPermission::MANAGE);
        $this->addAdminRoute($router, TwoFactorRoute::ADMIN_RESET_USER, HttpMethod::POST, TwoFactorLang::ROUTE_ADMIN_RESET_USER, 'resetUser', TwoFactorPermission::MANAGE);
    }

    private function addUserRoute(RouterInterface $router, TwoFactorRoute $name, HttpMethod $method, TwoFactorLang $slugKey, string $action): void
    {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: TwoFactorController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
    }

    private function addAdminRoute(
        RouterInterface $router,
        TwoFactorRoute $name,
        HttpMethod $method,
        TwoFactorLang $slugKey,
        string $action,
        TwoFactorPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: TwoFactorAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: TwoFactorRoute::ADMIN_INDEX->value,
        ));
    }
}
