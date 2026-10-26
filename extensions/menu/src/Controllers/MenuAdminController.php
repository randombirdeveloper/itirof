<?php

declare(strict_types=1);

namespace Extensions\Menu\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Menu\DTO\Request\DeleteMenuItemRequest;
use Extensions\Menu\DTO\Request\DeleteMenuRequest;
use Extensions\Menu\DTO\Request\MoveMenuItemRequest;
use Extensions\Menu\DTO\Request\RenameMenuRequest;
use Extensions\Menu\DTO\Request\ShowMenuRequest;
use Extensions\Menu\DTO\Request\StoreMenuItemRequest;
use Extensions\Menu\DTO\Request\StoreMenuRequest;
use Extensions\Menu\DTO\Request\UpdateMenuItemRequest;
use Extensions\Menu\Enums\MenuRoute;
use Extensions\Menu\Services\MenuAdminService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class MenuAdminController
{
    public const string INDEX_VIEW = 'admin/index.twig';
    public const string EDIT_VIEW = 'admin/edit.twig';

    public function __construct(
        private MenuAdminService $adminService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
        private ?RouterInterface $router = null,
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(self::INDEX_VIEW, $this->adminService->listMenusViewData());
    }

    public function edit(ShowMenuRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(self::EDIT_VIEW, $this->adminService->editMenuViewData($request->id));
    }

    public function store(StoreMenuRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->createMenu($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(MenuRoute::ADMIN_INDEX->value),
            $this->session,
            $dto->action,
        );
    }

    public function rename(RenameMenuRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->renameMenu($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MenuRoute::ADMIN_EDIT->value, ['id' => $request->id]),
            $this->session,
            $dto->action,
        );
    }

    public function delete(DeleteMenuRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->deleteMenu($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MenuRoute::ADMIN_INDEX->value),
            $this->session,
            $dto->action,
        );
    }

    public function storeItem(StoreMenuItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->storeItem($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(MenuRoute::ADMIN_EDIT->value, ['id' => $request->id]),
            $this->session,
            $dto->action,
        );
    }

    public function updateItem(UpdateMenuItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->updateItem($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MenuRoute::ADMIN_EDIT->value, ['id' => $request->id]),
            $this->session,
            $dto->action,
        );
    }

    public function moveItem(MoveMenuItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->moveItem($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MenuRoute::ADMIN_EDIT->value, ['id' => $request->id]),
            $this->session,
            $dto->action,
        );
    }

    public function deleteItem(DeleteMenuItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->adminService->deleteItem($request, $this->clientIp($httpRequest));

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MenuRoute::ADMIN_EDIT->value, ['id' => $request->id]),
            $this->session,
            $dto->action,
        );
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params);
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
