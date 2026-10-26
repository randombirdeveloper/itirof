<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\ActivateThemeRequest;
use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminThemeController
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_THEMES,
            $this->dashboardService->themesViewData(),
        );
    }

    public function activate(ActivateThemeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->dashboardService->activateTheme($request, $this->resolveClientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_THEMES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function updateSettings(UpdateThemeSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->dashboardService->updateThemeSettings($request, $this->resolveClientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_THEMES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    private function resolveClientIp(ServerRequestInterface $httpRequest): ?string
    {
        $attr = $httpRequest->getAttribute('client_ip');
        $server = $httpRequest->getServerParams();

        return is_string($attr) && $attr !== '' ? $attr : (is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null);
    }
}
