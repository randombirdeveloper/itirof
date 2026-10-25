<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\ActivateThemeRequest;
use App\Enums\HttpStatus;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminThemeController
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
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
        $server = $httpRequest->getServerParams();
        $ip = is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null;
        $dto = $this->dashboardService->activateTheme($request, $ip);

        return $this->responder->respond($dto, HttpStatus::OK);
    }
}
