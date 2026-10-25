<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\AssignRolePermissionsRequest;
use App\DTO\Request\Admin\UpdateUserStatusRequest;
use App\Enums\HttpStatus;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Services\Admin\AdminAccessService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminAccessController
{
    public function __construct(
        private AdminAccessService $accessService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function users(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_USERS,
            $this->accessService->usersViewData(),
        );
    }

    public function updateUserStatus(UpdateUserStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->accessService->updateUserStatus($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function roles(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_ROLES,
            $this->accessService->rolesViewData(),
        );
    }

    public function updateRolePermissions(AssignRolePermissionsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->accessService->grantRolePermission($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function auditLogs(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_AUDIT_LOGS,
            $this->accessService->auditLogsViewData(),
        );
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
