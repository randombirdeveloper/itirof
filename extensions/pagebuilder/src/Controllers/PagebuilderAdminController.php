<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Controllers;

use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Pagebuilder\DTO\Request\AddNodeRequest;
use Extensions\Pagebuilder\DTO\Request\DeleteNodeRequest;
use Extensions\Pagebuilder\DTO\Request\MoveNodeRequest;
use Extensions\Pagebuilder\DTO\Request\PublishLayoutRequest;
use Extensions\Pagebuilder\DTO\Request\RollbackLayoutRequest;
use Extensions\Pagebuilder\DTO\Request\SaveDraftRequest;
use Extensions\Pagebuilder\DTO\Request\ShowLayoutRequest;
use Extensions\Pagebuilder\DTO\Request\StoreSlotRequest;
use Extensions\Pagebuilder\DTO\Request\UpdateNodePropsRequest;
use Extensions\Pagebuilder\Services\LayoutEditorService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PagebuilderAdminController
{
    public const string INDEX_VIEW = 'admin/pagebuilder_index.twig';
    public const string EDITOR_VIEW = 'admin/pagebuilder_editor.twig';
    public const string VERSIONS_VIEW = 'admin/pagebuilder_versions.twig';
    public const string PREVIEW_VIEW = 'admin/pagebuilder_preview.twig';

    public function __construct(
        private LayoutEditorService $editorService,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        return $this->view->renderResponse(self::INDEX_VIEW, $this->editorService->listLayoutsViewData());
    }

    public function editor(ShowLayoutRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(self::EDITOR_VIEW, $this->editorService->editorViewData($request->id));
    }

    public function versions(ShowLayoutRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(self::VERSIONS_VIEW, $this->editorService->versionsViewData($request->id));
    }

    public function preview(ShowLayoutRequest $request): ResponseInterface
    {
        return $this->view->renderResponse(self::PREVIEW_VIEW, $this->editorService->previewViewData($request->id));
    }

    public function store(StoreSlotRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->createSlot($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function addNode(AddNodeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->addNode($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function updateNodeProps(UpdateNodePropsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->updateNodeProps($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function moveNode(MoveNodeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->moveNode($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function deleteNode(DeleteNodeRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->deleteNode($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function saveDraft(SaveDraftRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->saveDraft($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function publish(PublishLayoutRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->publish($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function rollback(RollbackLayoutRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $dto = $this->editorService->rollback($request, $this->clientIp($httpRequest));

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
