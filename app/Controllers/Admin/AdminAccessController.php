<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\AssignRolePermissionsRequest;
use App\DTO\Request\Admin\UpdateUserStatusRequest;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\Services\Admin\AdminAccessService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminAccessController
{
    public function __construct(
        private AdminAccessService $accessService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private ?SessionInterface $session = null,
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
        $target = $this->router->url(RouteName::ADMIN_USERS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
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
        $target = $this->router->url(RouteName::ADMIN_ROLES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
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
        $attr = $request->getAttribute('client_ip');
        if (is_string($attr) && $attr !== '') {
            return $attr;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
