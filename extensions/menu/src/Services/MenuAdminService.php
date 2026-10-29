<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\NotFoundException;
use Extensions\Menu\DTO\Request\DeleteMenuItemRequest;
use Extensions\Menu\DTO\Request\DeleteMenuRequest;
use Extensions\Menu\DTO\Request\MoveMenuItemRequest;
use Extensions\Menu\DTO\Request\RenameMenuRequest;
use Extensions\Menu\DTO\Request\StoreMenuItemRequest;
use Extensions\Menu\DTO\Request\StoreMenuRequest;
use Extensions\Menu\DTO\Request\UpdateMenuItemRequest;
use Extensions\Menu\DTO\Response\MenuAdminActionResponse;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuMoveDirection;
use Extensions\Menu\Enums\MenuRoute;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Repositories\MenuRepository;

final readonly class MenuAdminService
{
    public function __construct(
        private MenuRepository $menus,
        private MenuTreeService $treeService,
        private MenuRenderer $renderer,
        private AuditLoggerInterface $auditLogger,
        private AuthServiceInterface $auth,
    ) {}

    public function listMenusViewData(): array
    {
        $rows = [];
        foreach ($this->menus->findAllOrdered() as $menu) {
            if ($menu instanceof Menu && $menu->id() !== null) {
                $rows[] = [
                    'id' => $menu->id(),
                    'slug' => $menu->slug(),
                ];
            }
        }

        return [
            'page_name' => MenuRoute::ADMIN_INDEX->value,
            'menus' => $rows,
        ];
    }

    public function editMenuViewData(int $menuId): array
    {
        $menu = $this->menus->findById($menuId);
        if ($menu === null || $menu->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['menu' => MenuLang::ERROR_NOT_FOUND->value]);
        }

        return [
            'page_name' => MenuRoute::ADMIN_INDEX->value,
            'menu' => [
                'id' => $menu->id(),
                'slug' => $menu->slug(),
            ],
            'items' => $this->renderer->buildTreeForSlug($menu->slug()),
            'locales' => [Locale::EN->value, Locale::TR->value],
            'target_types' => array_map(static fn(MenuTargetType $t): string => $t->value, MenuTargetType::cases()),
            'directions' => array_map(static fn(MenuMoveDirection $d): string => $d->value, MenuMoveDirection::cases()),
        ];
    }

    public function createMenu(StoreMenuRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $menu = $this->treeService->createMenu($dto->slug);
        $menuId = $menu->id() ?? 0;
        $this->renderer->clearTreeCache($menu->slug());
        $this->audit('menu.create', ['menu_id' => $menuId, 'slug' => $menu->slug()], $ip);

        return new MenuAdminActionResponse('menu.create', $menuId, $menu->slug());
    }

    public function renameMenu(RenameMenuRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $menu = $this->treeService->renameMenu($dto->id, $dto->slug);
        $this->renderer->clearTreeCache();
        $this->audit('menu.rename', ['menu_id' => $dto->id, 'slug' => $menu->slug()], $ip);

        return new MenuAdminActionResponse('menu.rename', $dto->id, $menu->slug());
    }

    public function deleteMenu(DeleteMenuRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $this->treeService->deleteMenu($dto->id);
        $this->renderer->clearTreeCache();
        $this->audit('menu.delete', ['menu_id' => $dto->id], $ip);

        return new MenuAdminActionResponse('menu.delete', $dto->id);
    }

    public function storeItem(StoreMenuItemRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $item = $this->treeService->createItem($dto->id, $dto->parent_id, $dto->target_type, $dto->target_value, $dto->labels);
        $itemId = $item->id();
        $this->renderer->clearTreeCache();
        $this->audit('menu.item.create', ['menu_id' => $dto->id, 'item_id' => $itemId], $ip);

        return new MenuAdminActionResponse('menu.item.create', $dto->id, '', $itemId);
    }

    public function updateItem(UpdateMenuItemRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $this->treeService->updateItem($dto->id, $dto->item_id, $dto->target_type, $dto->target_value, $dto->labels);
        $this->renderer->clearTreeCache();
        $this->audit('menu.item.update', ['menu_id' => $dto->id, 'item_id' => $dto->item_id], $ip);

        return new MenuAdminActionResponse('menu.item.update', $dto->id, '', $dto->item_id);
    }

    public function moveItem(MoveMenuItemRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $this->treeService->moveDirection($dto->id, $dto->item_id, $dto->direction);
        $this->renderer->clearTreeCache();
        $this->audit('menu.item.move', ['menu_id' => $dto->id, 'item_id' => $dto->item_id, 'direction' => $dto->direction->value], $ip);

        return new MenuAdminActionResponse('menu.item.move', $dto->id, '', $dto->item_id);
    }

    public function deleteItem(DeleteMenuItemRequest $dto, ?string $ip = null): MenuAdminActionResponse
    {
        $this->treeService->deleteSubtree($dto->id, $dto->item_id);
        $this->renderer->clearTreeCache();
        $this->audit('menu.item.delete', ['menu_id' => $dto->id, 'item_id' => $dto->item_id], $ip);

        return new MenuAdminActionResponse('menu.item.delete', $dto->id, '', $dto->item_id);
    }

    private function audit(string $action, array $details, ?string $ip): void
    {
        $userId = $this->auth->currentUser()?->id();
        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            array_merge(['extension' => 'vendor/menu', 'action' => $action], $details),
            $ip,
        );
    }
}
