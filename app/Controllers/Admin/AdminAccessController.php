<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\AssignRolePermissionsRequest;
use App\DTO\Request\Admin\DeleteRoleRequest;
use App\DTO\Request\Admin\DeleteUserRequest;
use App\DTO\Request\Admin\SaveRoleRequest;
use App\DTO\Request\Admin\SaveUserRequest;
use App\DTO\Request\Admin\UpdateUserStatusRequest;
use App\DTO\Request\ShowUserRequest;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\Services\Admin\AdminAccessService;
use App\Services\Admin\AdminRoleManagementService;
use App\Services\Admin\AdminUserManagementService;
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
        private AdminRoleManagementService $roleManagement = new AdminRoleManagementService(),
        private AdminUserManagementService $userManagement = new AdminUserManagementService(),
    ) {}

    public function users(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_USERS,
            $this->accessService->usersViewData(),
        );
    }

    public function createUser(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_USER_FORM,
            $this->userManagement->userFormViewData(null),
        );
    }

    public function editUser(ShowUserRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_USER_FORM,
            $this->userManagement->userFormViewData($request->id),
        );
    }

    public function storeUser(SaveUserRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->userManagement->saveUser($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_USERS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function updateUser(SaveUserRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->userManagement->saveUser($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_USERS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function deleteUser(DeleteUserRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->userManagement->deleteUser($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_USERS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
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

    public function createRole(): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_ROLE_FORM,
            $this->roleManagement->roleFormViewData(null),
        );
    }

    public function editRole(ShowUserRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(
            ViewName::ADMIN_ROLE_FORM,
            $this->roleManagement->roleFormViewData($request->id),
        );
    }

    public function storeRole(SaveRoleRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->roleManagement->saveRole($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_ROLES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function updateRole(SaveRoleRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->roleManagement->saveRole($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_ROLES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function deleteRole(DeleteRoleRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->roleManagement->deleteRole($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_ROLES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function updateRolePermissions(AssignRolePermissionsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->accessService->grantRolePermission($request, $this->clientIp($httpRequest));
        $target = $this->router->url(RouteName::ADMIN_ROLES);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    public function auditLogs(?ServerRequestInterface $request = null): ResponseInterface
    {
        $query = $request?->getQueryParams() ?? [];
        $q = is_string($query['q'] ?? null) ? trim($query['q']) : '';
        $event = is_string($query['event'] ?? null) ? trim($query['event']) : 'all';

        return $this->view->renderResponse(
            ViewName::ADMIN_AUDIT_LOGS,
            $this->accessService->auditLogsViewData($q, $event),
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
