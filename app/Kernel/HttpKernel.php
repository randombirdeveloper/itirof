<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Contracts\ContainerInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RouterInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Http\MiddlewareRegistry;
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
        $dispatcher = new class ($this) implements RequestHandlerInterface {
            public function __construct(private readonly HttpKernel $kernel) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->kernel->dispatchRoute($request);
            }
        };

        return $this->middlewareRegistry->buildPipeline($dispatcher)->handle($request);
    }

    public function dispatchRoute(ServerRequestInterface $request): ResponseInterface
    {
        $method = HttpMethod::tryFrom(strtoupper($request->getMethod())) ?? HttpMethod::GET;
        $match = $this->router->match($method, $request->getUri()->getPath());

        $resolvedLocale = $request->getAttribute('locale');
        $routeParams = $match->parameters;
        if (!isset($routeParams['locale'])) {
            if (is_string($resolvedLocale) && $resolvedLocale !== '') {
                $routeParams['locale'] = $resolvedLocale;
            } elseif ($match->route->localized) {
                $routeParams['locale'] = $match->locale->value;
            }
        }

        $request = $request
            ->withAttribute('route_match', $match)
            ->withAttribute('route_params', $routeParams)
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
            if (str_starts_with($typeName, 'App\\DTO\\Request\\')) {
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
