<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\ExtensionLifecycleActionRequest;
use App\Enums\HttpStatus;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;

final readonly class AdminExtensionController
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_EXTENSIONS,
            $this->dashboardService->extensionsViewData(),
        );
    }

    public function action(ExtensionLifecycleActionRequest $request): ResponseInterface
    {
        $dto = $this->dashboardService->executeExtensionAction($request);

        return $this->responder->respond($dto, HttpStatus::OK);
    }
}
