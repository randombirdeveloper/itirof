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
use App\Controllers\AuthController;
use App\Controllers\SystemController;
use App\Controllers\UserController;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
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

        $router->add(new RouteDefinition(
            name: RouteName::HEALTH,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_HEALTH,
            controller: SystemController::class,
            action: 'health',
            group: MiddlewareGroup::API,
            localized: false,
        ));

        $router->add(new RouteDefinition(
            name: RouteName::ABOUT,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ABOUT,
            controller: SystemController::class,
            action: 'health',
            group: MiddlewareGroup::WEB,
            localized: true,
        ));

        $router->add(new RouteDefinition(
            name: RouteName::USER_PROFILE,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_USER_PROFILE,
            controller: UserController::class,
            action: 'show',
            group: MiddlewareGroup::WEB,
            constraints: [RouteParam::ID->value => '[0-9]+'],
            localized: true,
        ));

        $router->add(new RouteDefinition(
            name: RouteName::AUTH_REGISTER,
            method: HttpMethod::POST,
            slugKey: LangKey::ROUTE_AUTH_REGISTER,
            controller: AuthController::class,
            action: 'register',
            group: MiddlewareGroup::WEB,
            localized: true,
        ));

        $router->add(new RouteDefinition(
            name: RouteName::AUTH_LOGIN,
            method: HttpMethod::POST,
            slugKey: LangKey::ROUTE_AUTH_LOGIN,
            controller: AuthController::class,
            action: 'login',
            group: MiddlewareGroup::WEB,
            localized: true,
        ));

        $router->add(new RouteDefinition(
            name: RouteName::AUTH_LOGOUT,
            method: HttpMethod::POST,
            slugKey: LangKey::ROUTE_AUTH_LOGOUT,
            controller: AuthController::class,
            action: 'logout',
            group: MiddlewareGroup::WEB,
            localized: true,
        ));
    }
}
