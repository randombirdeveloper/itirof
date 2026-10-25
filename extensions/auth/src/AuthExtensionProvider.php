<?php

declare(strict_types=1);

namespace Extensions\Auth;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Http\Routing\RouteDefinition;
use Extensions\Auth\Controllers\AuthPortalController;
use Extensions\Auth\Enums\AuthLang;
use Extensions\Auth\Enums\AuthRoute;
use Extensions\Auth\Services\AuthPortalService;

final class AuthExtensionProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Auth';
    public const string VENDOR_NAMESPACE = 'vendor/auth';
    public const string COMPONENT_NAME = 'auth-card';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(AuthPortalService::class);
        $container->singleton(AuthPortalController::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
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
}
