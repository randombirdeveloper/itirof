<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ServiceProviderInterface;
use App\Controllers\Admin\AdminAccessController;
use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminExtensionController;
use App\Controllers\Admin\AdminSettingsController;
use App\Controllers\Admin\AdminThemeController;
use App\Controllers\AuthController;
use App\Controllers\InstallController;
use App\Controllers\SystemController;
use App\Controllers\UserController;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\AdminPageName;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Enums\RouteParam;
use App\Http\JsonResponder;
use App\Http\Message\HttpFactory;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\Kernel\HttpKernel;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class HttpServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(HttpFactory::class);
        $container->singleton(ResponseFactoryInterface::class, HttpFactory::class);
        $container->singleton(ServerRequestFactoryInterface::class, HttpFactory::class);
        $container->singleton(StreamFactoryInterface::class, HttpFactory::class);
        $container->singleton(UploadedFileFactoryInterface::class, HttpFactory::class);
        $container->singleton(UriFactoryInterface::class, HttpFactory::class);

        $container->singleton(JsonResponder::class);
        $container->singleton(RequestDtoFactory::class);

        $container->singleton(Router::class, static function (ContainerInterface $c): Router {
            $config = $c->get(ConfigInterface::class);
            $fileConfig = $c->get(FileConfig::class);
            $fileLoader = $c->get(FileLoaderInterface::class);

            return new Router(
                $config instanceof ConfigInterface ? $config : new \App\Config\ConfigRepository(),
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                $fileLoader instanceof FileLoaderInterface ? $fileLoader : new \App\Config\FileLoader(),
            );
        });
        $container->singleton(RouterInterface::class, Router::class);

        $container->singleton(MiddlewareRegistry::class, static function (ContainerInterface $c): MiddlewareRegistry {
            $config = $c->get(ConfigInterface::class);
            $fileConfig = $c->get(FileConfig::class);

            return new MiddlewareRegistry(
                $c,
                $config instanceof ConfigInterface ? $config : new \App\Config\ConfigRepository(),
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                true,
            );
        });

        $container->singleton(HttpKernel::class);
        $container->singleton(HttpKernelInterface::class, HttpKernel::class);
    }

    public function boot(ContainerInterface $container): void
    {
        $router = $container->get(RouterInterface::class);
        if (!$router instanceof RouterInterface) {
            return;
        }

        $router->add(new RouteDefinition(RouteName::HEALTH, HttpMethod::GET, LangKey::ROUTE_HEALTH, SystemController::class, 'health', MiddlewareGroup::API, localized: false));
        $router->add(new RouteDefinition(RouteName::ABOUT, HttpMethod::GET, LangKey::ROUTE_ABOUT, SystemController::class, 'home', MiddlewareGroup::WEB, localized: true));
        $router->add(new RouteDefinition(RouteName::INSTALL, HttpMethod::GET, LangKey::ROUTE_INSTALL, InstallController::class, 'index', MiddlewareGroup::WEB, localized: true));
        $router->add(new RouteDefinition(RouteName::INSTALL_RUN, HttpMethod::POST, LangKey::ROUTE_INSTALL_RUN, InstallController::class, 'run', MiddlewareGroup::WEB, localized: true));
        $router->add(new RouteDefinition(RouteName::USER_PROFILE, HttpMethod::GET, LangKey::ROUTE_USER_PROFILE, UserController::class, 'show', MiddlewareGroup::WEB, [RouteParam::ID->value => '[0-9]+'], localized: true));
        $router->add(new RouteDefinition(RouteName::AUTH_REGISTER, HttpMethod::POST, LangKey::ROUTE_AUTH_REGISTER, AuthController::class, 'register', MiddlewareGroup::WEB, localized: true));
        $router->add(new RouteDefinition(RouteName::AUTH_LOGIN, HttpMethod::POST, LangKey::ROUTE_AUTH_LOGIN, AuthController::class, 'login', MiddlewareGroup::WEB, localized: true));
        $router->add(new RouteDefinition(RouteName::AUTH_LOGOUT, HttpMethod::POST, LangKey::ROUTE_AUTH_LOGOUT, AuthController::class, 'logout', MiddlewareGroup::WEB, localized: true));

        $this->registerAdminRoutes($router);
    }

    private function registerAdminRoutes(RouterInterface $router): void
    {
        $router->add(new RouteDefinition(
            name: RouteName::ADMIN,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ADMIN,
            controller: AdminDashboardController::class,
            action: 'root',
            group: MiddlewareGroup::WEB,
            localized: true,
            isAdmin: false,
        ));

        $routes = [
            [RouteName::ADMIN_LOGIN, HttpMethod::GET, LangKey::ROUTE_ADMIN_LOGIN, AdminAuthController::class, 'showLogin', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_LOGIN_ACTION, HttpMethod::POST, LangKey::ROUTE_ADMIN_LOGIN_ACTION, AdminAuthController::class, 'login', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_FORGOT_PASSWORD, HttpMethod::GET, LangKey::ROUTE_ADMIN_FORGOT_PASSWORD, AdminAuthController::class, 'showForgotPassword', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_FORGOT_PASSWORD_ACTION, HttpMethod::POST, LangKey::ROUTE_ADMIN_FORGOT_PASSWORD_ACTION, AdminAuthController::class, 'requestPasswordReset', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_RESET_PASSWORD, HttpMethod::GET, LangKey::ROUTE_ADMIN_RESET_PASSWORD, AdminAuthController::class, 'showResetPassword', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_RESET_PASSWORD_ACTION, HttpMethod::POST, LangKey::ROUTE_ADMIN_RESET_PASSWORD_ACTION, AdminAuthController::class, 'confirmPasswordReset', null, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_LOGOUT, HttpMethod::POST, LangKey::ROUTE_ADMIN_LOGOUT, AdminAuthController::class, 'logout', PermissionKey::ADMIN_ACCESS->value, AdminPageName::LOGIN->value, []],
            [RouteName::ADMIN_SESSION_PING, HttpMethod::GET, LangKey::ROUTE_ADMIN_SESSION_PING, AdminAuthController::class, 'ping', PermissionKey::ADMIN_ACCESS->value, AdminPageName::DASHBOARD->value, []],
            [RouteName::ADMIN_DASHBOARD, HttpMethod::GET, LangKey::ROUTE_ADMIN_DASHBOARD, AdminDashboardController::class, 'index', PermissionKey::ADMIN_ACCESS->value, AdminPageName::DASHBOARD->value, []],
            [RouteName::ADMIN_EXTENSIONS, HttpMethod::GET, LangKey::ROUTE_ADMIN_EXTENSIONS, AdminExtensionController::class, 'index', PermissionKey::EXTENSION_MANAGE->value, AdminPageName::EXTENSIONS->value, []],
            [RouteName::ADMIN_EXTENSION_ACTION, HttpMethod::POST, LangKey::ROUTE_ADMIN_EXTENSION_ACTION, AdminExtensionController::class, 'action', PermissionKey::EXTENSION_MANAGE->value, AdminPageName::EXTENSIONS->value, []],
            [RouteName::ADMIN_THEMES, HttpMethod::GET, LangKey::ROUTE_ADMIN_THEMES, AdminThemeController::class, 'index', PermissionKey::THEME_MANAGE->value, AdminPageName::THEMES->value, []],
            [RouteName::ADMIN_THEME_ACTIVATE, HttpMethod::POST, LangKey::ROUTE_ADMIN_THEME_ACTIVATE, AdminThemeController::class, 'activate', PermissionKey::THEME_MANAGE->value, AdminPageName::THEMES->value, []],
            [RouteName::ADMIN_THEME_SETTINGS, HttpMethod::POST, LangKey::ROUTE_ADMIN_THEME_SETTINGS, AdminThemeController::class, 'updateSettings', PermissionKey::THEME_MANAGE->value, AdminPageName::THEMES->value, []],
            [RouteName::ADMIN_USERS, HttpMethod::GET, LangKey::ROUTE_ADMIN_USERS, AdminAccessController::class, 'users', PermissionKey::USER_VIEW->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_USER_CREATE, HttpMethod::GET, LangKey::ROUTE_ADMIN_USER_CREATE, AdminAccessController::class, 'createUser', PermissionKey::USER_UPDATE->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_USER_STORE, HttpMethod::POST, LangKey::ROUTE_ADMIN_USER_STORE, AdminAccessController::class, 'storeUser', PermissionKey::USER_UPDATE->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_USER_EDIT, HttpMethod::GET, LangKey::ROUTE_ADMIN_USER_EDIT, AdminAccessController::class, 'editUser', PermissionKey::USER_UPDATE->value, AdminPageName::USERS->value, [RouteParam::ID->value => '[0-9]+']],
            [RouteName::ADMIN_USER_UPDATE, HttpMethod::POST, LangKey::ROUTE_ADMIN_USER_UPDATE, AdminAccessController::class, 'updateUser', PermissionKey::USER_UPDATE->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_USER_DELETE, HttpMethod::POST, LangKey::ROUTE_ADMIN_USER_DELETE, AdminAccessController::class, 'deleteUser', PermissionKey::USER_DELETE->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_USER_STATUS, HttpMethod::POST, LangKey::ROUTE_ADMIN_USER_STATUS, AdminAccessController::class, 'updateUserStatus', PermissionKey::USER_UPDATE->value, AdminPageName::USERS->value, []],
            [RouteName::ADMIN_ROLES, HttpMethod::GET, LangKey::ROUTE_ADMIN_ROLES, AdminAccessController::class, 'roles', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_ROLE_CREATE, HttpMethod::GET, LangKey::ROUTE_ADMIN_ROLE_CREATE, AdminAccessController::class, 'createRole', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_ROLE_STORE, HttpMethod::POST, LangKey::ROUTE_ADMIN_ROLE_STORE, AdminAccessController::class, 'storeRole', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_ROLE_EDIT, HttpMethod::GET, LangKey::ROUTE_ADMIN_ROLE_EDIT, AdminAccessController::class, 'editRole', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, [RouteParam::ID->value => '[0-9]+']],
            [RouteName::ADMIN_ROLE_UPDATE, HttpMethod::POST, LangKey::ROUTE_ADMIN_ROLE_UPDATE, AdminAccessController::class, 'updateRole', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_ROLE_DELETE, HttpMethod::POST, LangKey::ROUTE_ADMIN_ROLE_DELETE, AdminAccessController::class, 'deleteRole', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_ROLE_PERMISSIONS, HttpMethod::POST, LangKey::ROUTE_ADMIN_ROLE_PERMISSIONS, AdminAccessController::class, 'updateRolePermissions', PermissionKey::ROLE_MANAGE->value, AdminPageName::ROLES->value, []],
            [RouteName::ADMIN_AUDIT_LOGS, HttpMethod::GET, LangKey::ROUTE_ADMIN_AUDIT_LOGS, AdminAccessController::class, 'auditLogs', PermissionKey::AUDIT_VIEW->value, AdminPageName::AUDIT_LOGS->value, []],
            [RouteName::ADMIN_SETTINGS, HttpMethod::GET, LangKey::ROUTE_ADMIN_SETTINGS, AdminSettingsController::class, 'index', PermissionKey::SYSTEM_MANAGE->value, AdminPageName::SETTINGS->value, []],
            [RouteName::ADMIN_SETTINGS_UPDATE, HttpMethod::POST, LangKey::ROUTE_ADMIN_SETTINGS_UPDATE, AdminSettingsController::class, 'update', PermissionKey::SYSTEM_MANAGE->value, AdminPageName::SETTINGS->value, []],
        ];

        foreach ($routes as [$name, $method, $slugKey, $controller, $action, $permission, $pageName, $constraints]) {
            $router->add(new RouteDefinition(
                name: $name,
                method: $method,
                slugKey: $slugKey,
                controller: $controller,
                action: $action,
                group: MiddlewareGroup::WEB,
                constraints: $constraints,
                localized: true,
                permission: $permission,
                isAdmin: true,
                pageName: $pageName,
            ));
        }
    }
}
