<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\AuthServiceInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\Locale;
use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use Extensions\Pagebuilder\DTO\Request\AddNodeRequest;
use Extensions\Pagebuilder\DTO\Request\DeleteNodeRequest;
use Extensions\Pagebuilder\DTO\Request\MoveNodeRequest;
use Extensions\Pagebuilder\DTO\Request\PublishLayoutRequest;
use Extensions\Pagebuilder\DTO\Request\RollbackLayoutRequest;
use Extensions\Pagebuilder\DTO\Request\SaveDraftRequest;
use Extensions\Pagebuilder\DTO\Request\StoreSlotRequest;
use Extensions\Pagebuilder\DTO\Request\UpdateNodePropsRequest;
use Extensions\Pagebuilder\DTO\Response\PagebuilderActionResponse;
use Extensions\Pagebuilder\Entities\Layout;
use Extensions\Pagebuilder\Entities\LayoutVersion;
use Extensions\Pagebuilder\Enums\PagebuilderRoute;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;

final readonly class LayoutEditorService
{
    public function __construct(
        private LayoutRepository $layouts,
        private LayoutVersionRepository $versions,
        private LayoutService $layoutService,
        private NodeTreeMover $mover,
        private NodeTreeValidator $validator,
        private LayoutRenderer $renderer,
        private MissingComponentReporter $missingReporter,
        private ThemeComponentRegistryInterface $registry,
        private AuthServiceInterface $auth,
    ) {}

    public function listLayoutsViewData(): array
    {
        $rows = [];
        foreach ($this->layouts->findAllOrdered() as $layout) {
            if ($layout instanceof Layout && $layout->id() !== null) {
                $slot = $layout->slot();
                $rows[] = [
                    'id' => $layout->id(),
                    'slot' => $slot,
                    'slot_key' => 'ext.pagebuilder.slots.' . str_replace(['.', '-'], '_', $slot),
                    'slot_fallback' => ucwords(str_replace(['.', '_', '-'], ' · ', $slot)),
                    'version' => $layout->version(),
                    'published_version_id' => $layout->publishedVersionId(),
                ];
            }
        }

        return [
            'page_name' => PagebuilderRoute::ADMIN_INDEX->value,
            'layouts' => $rows,
        ];
    }

    public function editorViewData(int $layoutId): array
    {
        $layout = $this->layoutService->requireLayout($layoutId);
        $tree = $this->layoutService->decodeDraftTree($layout);
        $palette = $this->buildPaletteViewModels();
        $paletteByName = [];
        foreach ($palette as $comp) {
            if (is_array($comp) && isset($comp['name']) && is_string($comp['name'])) {
                $paletteByName[$comp['name']] = $comp;
            }
        }
        $slot = $layout->slot();

        return [
            'page_name' => PagebuilderRoute::ADMIN_INDEX->value,
            'layout' => [
                'id' => $layout->id() ?? 0,
                'slot' => $slot,
                'slot_key' => 'ext.pagebuilder.slots.' . str_replace(['.', '-'], '_', $slot),
                'slot_fallback' => ucwords(str_replace(['.', '_', '-'], ' · ', $slot)),
                'version' => $layout->version(),
                'published_version_id' => $layout->publishedVersionId(),
                'draft_tree_json' => $layout->draftTree(),
            ],
            'tree' => $tree,
            'palette' => $palette,
            'components_by_name' => $paletteByName,
            'container_nodes' => $this->mover->collectContainerNodes($tree, $paletteByName),
            'missing_types' => $this->missingReporter->missingComponentTypes($tree),
            'locales' => [Locale::EN->value, Locale::TR->value],
        ];
    }

    public function versionsViewData(int $layoutId): array
    {
        $layout = $this->layoutService->requireLayout($layoutId);
        $rows = [];
        foreach ($this->versions->findByLayoutOrdered($layoutId) as $version) {
            if ($version instanceof LayoutVersion && $version->id() !== null) {
                $rows[] = [
                    'id' => $version->id(),
                    'version_no' => $version->versionNo(),
                    'note' => $version->note(),
                    'created_by' => $version->createdBy(),
                ];
            }
        }
        $slot = $layout->slot();

        return [
            'page_name' => PagebuilderRoute::ADMIN_INDEX->value,
            'layout' => [
                'id' => $layout->id() ?? 0,
                'slot' => $slot,
                'slot_key' => 'ext.pagebuilder.slots.' . str_replace(['.', '-'], '_', $slot),
                'slot_fallback' => ucwords(str_replace(['.', '_', '-'], ' · ', $slot)),
                'version' => $layout->version(),
                'published_version_id' => $layout->publishedVersionId(),
            ],
            'versions' => $rows,
        ];
    }

    public function previewViewData(int $layoutId): array
    {
        $layout = $this->layoutService->requireLayout($layoutId);
        $html = $this->renderer->renderDraftLayout($layoutId);
        $slot = $layout->slot();

        return [
            'page_name' => PagebuilderRoute::ADMIN_INDEX->value,
            'layout' => [
                'id' => $layout->id() ?? 0,
                'slot' => $slot,
                'slot_key' => 'ext.pagebuilder.slots.' . str_replace(['.', '-'], '_', $slot),
                'slot_fallback' => ucwords(str_replace(['.', '_', '-'], ' · ', $slot)),
                'version' => $layout->version(),
            ],
            'rendered_html' => new \Twig\Markup($html, 'UTF-8'),
        ];
    }

    public function createSlot(StoreSlotRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $layout = $this->layoutService->createSlot($dto->slot, $this->currentUserId(), $ip);

        return $this->responseFor('layout.create_slot', $layout);
    }

    public function addNode(AddNodeRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $layout = $this->layoutService->requireLayout($dto->id);
        $tree = $this->layoutService->decodeDraftTree($layout);
        $newNodeId = NodeTreeMover::generateNodeId();
        $parent = ($dto->parent !== null && $dto->parent !== '') ? $dto->parent : null;
        $updatedTree = $this->mover->insertNode($tree, $dto->type, $dto->props, $parent, $dto->index, $newNodeId);
        $saved = $this->layoutService->saveDraft($dto->id, $updatedTree, $dto->version, $this->currentUserId(), $ip);

        return $this->responseFor('node.add', $saved, $newNodeId);
    }

    public function updateNodeProps(UpdateNodePropsRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $layout = $this->layoutService->requireLayout($dto->id);
        $tree = $this->layoutService->decodeDraftTree($layout);
        $updatedTree = $this->mover->updateNodeProps($tree, $dto->nodeId, $dto->props);
        $saved = $this->layoutService->saveDraft($dto->id, $updatedTree, $dto->version, $this->currentUserId(), $ip);

        return $this->responseFor('node.update', $saved, $dto->nodeId);
    }

    public function moveNode(MoveNodeRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $layout = $this->layoutService->requireLayout($dto->id);
        $tree = $this->layoutService->decodeDraftTree($layout);
        $parent = ($dto->parent !== null && $dto->parent !== '') ? $dto->parent : null;
        $updatedTree = $this->mover->moveNode($tree, $dto->node, $parent, $dto->index);
        $saved = $this->layoutService->saveDraft($dto->id, $updatedTree, $dto->version, $this->currentUserId(), $ip);

        return $this->responseFor('node.move', $saved, $dto->node);
    }

    public function deleteNode(DeleteNodeRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $layout = $this->layoutService->requireLayout($dto->id);
        $tree = $this->layoutService->decodeDraftTree($layout);
        $updatedTree = $this->mover->deleteNode($tree, $dto->nodeId);
        $saved = $this->layoutService->saveDraft($dto->id, $updatedTree, $dto->version, $this->currentUserId(), $ip);

        return $this->responseFor('node.delete', $saved, $dto->nodeId);
    }

    public function saveDraft(SaveDraftRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $tree = ($dto->tree_json !== null && $dto->tree_json !== '')
            ? $this->validator->validateAndNormalizeJson($dto->tree_json)
            : $dto->tree;

        $saved = $this->layoutService->saveDraft($dto->id, $tree, $dto->version, $this->currentUserId(), $ip);

        return $this->responseFor('layout.save_draft', $saved);
    }

    public function publish(PublishLayoutRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $version = $this->layoutService->publish($dto->id, $dto->note, $this->currentUserId() ?? 0, $ip);
        $layout = $this->layoutService->requireLayout($dto->id);

        return new PagebuilderActionResponse(
            'layout.publish',
            $dto->id,
            $layout->slot(),
            $layout->version(),
            null,
            $version->id(),
        );
    }

    public function rollback(RollbackLayoutRequest $dto, ?string $ip = null): PagebuilderActionResponse
    {
        $saved = $this->layoutService->rollback($dto->id, $dto->version_id, $this->currentUserId(), $ip);

        return $this->responseFor('layout.rollback', $saved);
    }

    private function responseFor(string $action, Layout $layout, ?string $nodeId = null): PagebuilderActionResponse
    {
        return new PagebuilderActionResponse(
            $action,
            $layout->id() ?? 0,
            $layout->slot(),
            $layout->version(),
            $nodeId,
            $layout->publishedVersionId(),
            $layout->draftTree(),
        );
    }

    private function buildPaletteViewModels(): array
    {
        $items = [];
        foreach ($this->registry->all() as $definition) {
            if (!$definition instanceof ComponentDefinition) {
                continue;
            }
            $props = [];
            foreach ($definition->props as $propDef) {
                if (!$propDef instanceof PropDefinition) {
                    continue;
                }
                $choices = ($propDef->type === PropType::CHOICE && $propDef->source !== null)
                    ? $this->registry->optionsFor($propDef->source)
                    : [];
                $props[] = [
                    'name' => $propDef->name,
                    'type' => $propDef->type->value,
                    'label' => $propDef->label,
                    'required' => $propDef->required,
                    'default' => $propDef->default,
                    'options' => $propDef->options,
                    'choices' => $choices,
                    'translatable' => $propDef->translatable,
                    'max' => $propDef->max,
                ];
            }
            $items[] = [
                'name' => $definition->name,
                'label' => $definition->label,
                'accepts' => $definition->accepts,
                'props' => $props,
            ];
        }

        return $items;
    }

    private function currentUserId(): ?int
    {
        return $this->auth->currentUser()?->id();
    }
}
