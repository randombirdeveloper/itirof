<?php

declare(strict_types=1);

namespace Extensions\Auth;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Auth\Controllers\AuthPortalController;
use Extensions\Auth\Enums\AuthLang;
use Extensions\Auth\Enums\AuthPermission;
use Extensions\Auth\Enums\AuthRoute;
use Extensions\Auth\Listeners\AuthAccessGateListener;
use Extensions\Auth\Repositories\AuthSettingRepository;
use Extensions\Auth\Services\AuthPortalService;

final class AuthExtensionProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Auth';
    public const string VENDOR_NAMESPACE = 'vendor/auth';
    public const string COMPONENT_NAME = 'auth-card';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(AuthSettingRepository::class);
        $container->singleton(AuthPortalService::class);
        $container->singleton(AuthAccessGateListener::class);
        $container->singleton(AuthPortalController::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(HookName::AUTH_BEFORE_REGISTER, AuthAccessGateListener::class, 10, self::EXTENSION_NAMESPACE);
        $hooks->addFilter(HookName::AUTH_BEFORE_LOGIN, AuthAccessGateListener::class, 10, self::EXTENSION_NAMESPACE);

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.auth',
                    pageName: AuthRoute::ADMIN_INDEX,
                    routeName: AuthRoute::ADMIN_INDEX,
                    labelKey: AuthLang::ADMIN_NAV_LABEL->value,
                    iconClass: AuthRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::ACCESS,
                    order: 25,
                    permission: AuthPermission::MANAGE,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $this->addRoute($router, AuthRoute::LOGIN_PAGE, HttpMethod::GET, AuthLang::ROUTE_LOGIN, 'showLogin');
        $this->addRoute($router, AuthRoute::REGISTER_PAGE, HttpMethod::GET, AuthLang::ROUTE_REGISTER, 'showRegister');
        $this->addRoute($router, AuthRoute::FORGOT_PAGE, HttpMethod::GET, AuthLang::ROUTE_FORGOT, 'showForgotPassword');
        $this->addRoute($router, AuthRoute::ACTION_LOGIN, HttpMethod::POST, AuthLang::ROUTE_ACTION_LOGIN, 'login');
        $this->addRoute($router, AuthRoute::ACTION_REGISTER, HttpMethod::POST, AuthLang::ROUTE_ACTION_REGISTER, 'register');
        $this->addRoute($router, AuthRoute::ACTION_LOGOUT, HttpMethod::POST, AuthLang::ROUTE_ACTION_LOGOUT, 'logout');
        $this->addRoute($router, AuthRoute::ACTION_PASSWORD_RESET_LINK, HttpMethod::POST, AuthLang::ROUTE_ACTION_PASSWORD_RESET_LINK, 'requestPasswordReset');
        $this->addRoute($router, AuthRoute::ACTION_PASSWORD_RESET_CONFIRM, HttpMethod::POST, AuthLang::ROUTE_ACTION_PASSWORD_RESET_CONFIRM, 'confirmPasswordReset');
        $this->addRoute($router, AuthRoute::ACTION_VERIFY_EMAIL, HttpMethod::POST, AuthLang::ROUTE_ACTION_VERIFY_EMAIL, 'verifyEmail');
        $this->addAdminRoute($router, AuthRoute::ADMIN_INDEX, HttpMethod::GET, AuthLang::ROUTE_ADMIN_INDEX, 'adminIndex');
        $this->addAdminRoute($router, AuthRoute::ADMIN_SETTINGS, HttpMethod::POST, AuthLang::ROUTE_ADMIN_SETTINGS, 'updateSettings');
    }

    private function addRoute(
        RouterInterface $router,
        AuthRoute $name,
        HttpMethod $method,
        AuthLang $slugKey,
        string $action,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: AuthPortalController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
    }

    private function addAdminRoute(
        RouterInterface $router,
        AuthRoute $name,
        HttpMethod $method,
        AuthLang $slugKey,
        string $action,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: AuthPortalController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: AuthPermission::MANAGE->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: AuthRoute::ADMIN_INDEX->value,
        ));
    }
}
