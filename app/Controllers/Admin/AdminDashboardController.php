<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\ViewRendererInterface;
use App\Enums\ViewName;
use App\Services\Admin\AdminDashboardService;
use Psr\Http\Message\ResponseInterface;

final readonly class AdminDashboardController
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private ViewRendererInterface $view,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_DASHBOARD,
            $this->dashboardService->dashboardViewData(),
        );
    }
}
