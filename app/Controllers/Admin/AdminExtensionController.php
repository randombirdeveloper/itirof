<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\ExtensionLifecycleActionRequest;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminExtensionController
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
            ViewName::ADMIN_EXTENSIONS,
            $this->dashboardService->extensionsViewData(),
        );
    }

    public function action(ExtensionLifecycleActionRequest $request, ?ServerRequestInterface $httpRequest = null): ResponseInterface
    {
        $dto = $this->dashboardService->executeExtensionAction($request);
        $target = $this->router->url(RouteName::ADMIN_EXTENSIONS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }
}
