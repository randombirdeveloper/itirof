<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Contracts\AssetLoaderInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\RouteMatch;
use App\View\NavigationMatcher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionMethod;
use ReflectionNamedType;

final readonly class HttpKernel implements HttpKernelInterface
{
    public function __construct(
        private ContainerInterface $container,
        private RouterInterface $router,
        private MiddlewareRegistry $middlewareRegistry,
        private RequestDtoFactory $dtoFactory,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->container->has(ThemePreferenceServiceInterface::class)) {
            $themePrefs = $this->container->get(ThemePreferenceServiceInterface::class);
            if ($themePrefs instanceof ThemePreferenceServiceInterface) {
                $themePrefs->setRequestCookies($request->getCookieParams());
            }
        }

        if ($this->container->has(NavigationMatcher::class)) {
            $matcher = $this->container->get(NavigationMatcher::class);
            if ($matcher instanceof NavigationMatcher) {
                $matcher->setCurrentPath($request->getUri()->getPath());
            }
        }

        $earlyResponse = $this->resolveSiteForRequest($request);
        if ($earlyResponse instanceof ResponseInterface) {
            return $earlyResponse;
        }

        $method = HttpMethod::tryFrom(strtoupper($request->getMethod()));
        $match = $method !== null ? $this->router->matchOrNull($method, $request->getUri()->getPath()) : null;
        if ($match instanceof RouteMatch) {
            $request = $request
                ->withAttribute('route_match', $match)
                ->withAttribute('route_params', $match->parameters)
                ->withAttribute('route_locale', $match->locale);
        }

        $dispatcher = new class ($this) implements RequestHandlerInterface {
            public function __construct(private readonly HttpKernel $kernel) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->kernel->dispatchRoute($request);
            }
        };

        return $this->middlewareRegistry->buildPipeline($dispatcher, $match?->route->group)->handle($request);
    }

    private function resolveSiteForRequest(ServerRequestInterface $request): ?ResponseInterface
    {
        $uriHost = $request->getUri()->getHost();
        $headerHost = $request->getHeaderLine('Host');
        $rawHost = $uriHost !== '' ? $uriHost : $headerHost;
        $host = strtolower((string) preg_replace('/:\d+$/', '', trim($rawHost)));
        $host = $host !== '' ? $host : 'localhost';

        $siteContext = $this->container->has(SiteContextInterface::class)
            ? $this->container->get(SiteContextInterface::class)
            : null;
        if ($siteContext instanceof SiteContextInterface) {
            $siteContext->resetToPrimary($host);
        }

        if (!$this->container->has(HookDispatcherInterface::class)) {
            return null;
        }
        $hooks = $this->container->get(HookDispatcherInterface::class);
        if (!$hooks instanceof HookDispatcherInterface) {
            return null;
        }

        $result = $hooks->filter(HookName::SITE_RESOLVE, [
            'host' => $host,
            'request' => $request,
            'site_context' => $siteContext,
        ]);

        if (is_array($result) && ($result['abort_response'] ?? null) instanceof ResponseInterface) {
            return $result['abort_response'];
        }

        return null;
    }

    public function dispatchRoute(ServerRequestInterface $request): ResponseInterface
    {
        $method = HttpMethod::tryFrom(strtoupper($request->getMethod()));
        if ($method === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $existingMatch = $request->getAttribute('route_match');
        $match = $existingMatch instanceof RouteMatch
            ? $existingMatch
            : $this->router->match($method, $request->getUri()->getPath());

        if ($this->container->has(AssetLoaderInterface::class)) {
            $assets = $this->container->get(AssetLoaderInterface::class);
            if ($assets instanceof AssetLoaderInterface) {
                $assets->enableCondition('admin', $match->route->isAdmin);
            }
        }

        $request = $request
            ->withAttribute('route_match', $match)
            ->withAttribute('route_params', $match->parameters)
            ->withAttribute('route_locale', $match->locale);

        $controller = $this->container->get($match->route->controller);
        $action = $match->route->action;

        if (!is_object($controller) || !method_exists($controller, $action)) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $reflection = new ReflectionMethod($controller, $action);
        $arguments = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();
            if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
                continue;
            }
            $typeName = $type->getName();
            if ($typeName === ServerRequestInterface::class || is_subclass_of($typeName, ServerRequestInterface::class)) {
                $arguments[$parameter->getName()] = $request;
                continue;
            }
            if (
                str_starts_with($typeName, 'App\\DTO\\Request\\')
                || str_contains($typeName, '\\DTO\\Request\\')
                || (str_contains($typeName, '\\DTO\\') && str_ends_with($typeName, 'Request'))
            ) {
                $arguments[$parameter->getName()] = $this->dtoFactory->fromRequest($typeName, $request);
            }
        }

        $response = $this->container->call([$controller, $action], $arguments);
        if (!$response instanceof ResponseInterface) {
            throw new NotFoundException(LangKey::ERROR_INTERNAL);
        }

        return $response;
    }
}
