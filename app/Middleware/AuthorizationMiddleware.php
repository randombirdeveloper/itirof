<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\AuthorizerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\RouterInterface;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Exceptions\AuthenticationException;
use App\Http\Routing\RouteMatch;
use App\Http\Routing\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

#[MiddlewareMeta(name: MiddlewareName::AUTHORIZATION, priority: 80, group: MiddlewareGroup::GLOBAL)]
final readonly class AuthorizationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private AuthorizerInterface $authorizer,
        private RouterInterface $router = new Router(),
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $requiredPermission = $request->getAttribute('required_permission');

        if (!is_string($requiredPermission) || $requiredPermission === '') {
            $match = $request->getAttribute('route_match');
            if (!$match instanceof RouteMatch) {
                $method = HttpMethod::tryFrom(strtoupper($request->getMethod())) ?? HttpMethod::GET;
                try {
                    $match = $this->router->match($method, $request->getUri()->getPath());
                } catch (Throwable $exception) {
                    $this->errorHandler?->report($exception);
                    $match = null;
                }
            }
            $requiredPermission = $match?->route->permission;
            $routeName = $match?->route->routeName ?? '';
            $isPublicAdminAuth = in_array($routeName, [RouteName::ADMIN_LOGIN->value, RouteName::ADMIN_LOGIN_ACTION->value], true);
            if ((!is_string($requiredPermission) || $requiredPermission === '') && $match?->route->isAdmin === true && !$isPublicAdminAuth) {
                $requiredPermission = PermissionKey::ADMIN_ACCESS->value;
            }
        }

        if (is_string($requiredPermission) && $requiredPermission !== '') {
            $userId = $request->getAttribute('user_id');
            if (!is_numeric($userId) || (int) $userId <= 0) {
                throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
            }

            $this->authorizer->assertCan((int) $userId, $requiredPermission);
        }

        return $handler->handle($request);
    }
}
