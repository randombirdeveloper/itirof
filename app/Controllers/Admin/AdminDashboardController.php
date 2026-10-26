<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RedirectGuardInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Exceptions\AuthenticationException;
use App\Http\Message\Response;
use App\Http\Routing\Router;
use App\Security\RedirectGuard;
use App\Services\Admin\AdminAuthService;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminDashboardController
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private AdminAuthService $authService,
        private ViewRendererInterface $view,
        private RouterInterface $router = new Router(),
        private RedirectGuardInterface $redirectGuard = new RedirectGuard(),
    ) {}

    public function root(ServerRequestInterface $request): ResponseInterface
    {
        $routeLocale = $request->getAttribute('route_locale');
        $locale = $routeLocale instanceof Locale
            ? $routeLocale
            : (is_string($routeLocale) ? Locale::tryFrom($routeLocale) : null);
        $routes = $this->router->routes();

        if ($this->authService->isAuthenticatedAdmin()) {
            if (!isset($routes[RouteName::ADMIN_DASHBOARD->value])) {
                throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
            }
            $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_DASHBOARD, [], $locale));

            return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
        }

        if (!isset($routes[RouteName::ADMIN_LOGIN->value])) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $target = $this->redirectGuard->validateTarget($this->router->url(RouteName::ADMIN_LOGIN, [], $locale));

        return new Response(HttpStatus::FOUND->value, ['Location' => $target]);
    }

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_DASHBOARD,
            $this->dashboardService->dashboardViewData(),
        );
    }
}
