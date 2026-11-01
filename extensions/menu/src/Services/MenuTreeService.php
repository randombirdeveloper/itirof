<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuMoveDirection;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Repositories\MenuRepository;

final readonly class MenuTreeService
{
    private const string SLUG_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,63}$/';
    public const int MAX_DEPTH = 5;

    public function __construct(
        private MenuRepository $menus,
        private MenuItemRepository $items,
        private MenuItemTranslationRepository $translations,
        private MenuTargetValidator $targetValidator,
    ) {}

    public function createMenu(string $slug): Menu
    {
        $this->assertValidSlug($slug, null);

        return $this->menus->save(new Menu([MenuColumn::SLUG->value => $slug]));
    }

    public function seedMenuIfAbsent(string $slug, array $items): void
    {
        if ($this->menus->findBySlug($slug) !== null) {
            return;
        }
        $menuId = $this->menus->save(new Menu([MenuColumn::SLUG->value => $slug]))->id();
        if ($menuId === null) {
            return;
        }
        foreach ($items as $position => $itemData) {
            if (!is_array($itemData)) {
                continue;
            }
            $item = $this->items->save(new MenuItem([
                MenuColumn::MENU_ID->value => $menuId,
                MenuColumn::PARENT_ID->value => null,
                MenuColumn::POSITION->value => (int) $position,
                MenuColumn::TARGET_TYPE->value => MenuTargetType::ROUTE,
                MenuColumn::TARGET_VALUE->value => is_string($itemData['target'] ?? null) ? $itemData['target'] : '',
            ]));
            $this->saveLabels($item->id() ?? 0, is_array($itemData['labels'] ?? null) ? $itemData['labels'] : []);
        }
    }

    public function renameMenu(int $menuId, string $slug): Menu
    {
        $menu = $this->requireMenu($menuId);
        $this->assertValidSlug($slug, $menuId);

        return $this->menus->save($menu->fill([MenuColumn::SLUG->value => $slug]));
    }

    public function deleteMenu(int $menuId): void
    {
        $this->menus->transaction(function () use ($menuId): void {
            $menu = $this->requireMenu($menuId);
            $state = $this->stateFor($menuId);
            $this->translations->deleteByItemIds($state->ids());
            foreach ($state->all() as $item) {
                if ($item instanceof MenuItem) {
                    $this->items->delete($item);
                }
            }
            $this->menus->delete($menu);
        });
    }

    public function createItem(int $menuId, ?int $parentId, MenuTargetType $targetType, string $targetValue, array $labels): MenuItem
    {
        $validatedTarget = $this->targetValidator->validate($targetType, $targetValue);

        $result = $this->menus->transaction(function () use ($menuId, $parentId, $targetType, $validatedTarget, $labels): MenuItem {
            $this->requireMenu($menuId);
            $state = $this->stateFor($menuId);
            if ($parentId !== null) {
                $state->require($parentId, 'parent_id');
                if ($state->depthOf($parentId) >= self::MAX_DEPTH) {
                    throw new ValidationException(['parent_id' => MenuLang::ERROR_MAX_DEPTH->value]);
                }
            }

            $item = $this->items->save(new MenuItem([
                MenuColumn::MENU_ID->value => $menuId,
                MenuColumn::PARENT_ID->value => $parentId,
                MenuColumn::POSITION->value => $state->siblingCount($parentId),
                MenuColumn::TARGET_TYPE->value => $targetType,
                MenuColumn::TARGET_VALUE->value => $validatedTarget,
            ]));
            $this->saveLabels($item->id() ?? 0, $labels);

            return $item;
        });

        return $result instanceof MenuItem ? $result : new MenuItem();
    }

    public function updateItem(int $menuId, int $itemId, MenuTargetType $targetType, string $targetValue, array $labels): MenuItem
    {
        $validatedTarget = $this->targetValidator->validate($targetType, $targetValue);

        $result = $this->menus->transaction(function () use ($menuId, $itemId, $targetType, $validatedTarget, $labels): MenuItem {
            $item = $this->requireMenuItem($menuId, $itemId);
            $updated = $this->items->save($item->fill([
                MenuColumn::TARGET_TYPE->value => $targetType,
                MenuColumn::TARGET_VALUE->value => $validatedTarget,
            ]));
            $this->saveLabels($itemId, $labels);

            return $updated;
        });

        return $result instanceof MenuItem ? $result : new MenuItem();
    }

    public function moveItem(int $menuId, int $itemId, ?int $newParentId, int $newPosition): void
    {
        $this->menus->transaction(function () use ($menuId, $itemId, $newParentId, $newPosition): void {
            $state = $this->stateFor($menuId);
            $moving = $state->require($itemId);
            $state->assertValidMoveTarget($itemId, $newParentId, self::MAX_DEPTH);

            $oldParentId = $moving->parentId();
            if ($oldParentId !== $newParentId) {
                $this->items->reindexSiblings($state->siblingsOf($oldParentId, $itemId), $oldParentId);
            }

            $targetSiblings = $state->siblingsOf($newParentId, $itemId);
            array_splice($targetSiblings, max(0, min($newPosition, count($targetSiblings))), 0, [$moving]);
            $this->items->reindexSiblings($targetSiblings, $newParentId);
        });
    }

    public function moveDirection(int $menuId, int $itemId, MenuMoveDirection $direction): void
    {
        $state = $this->stateFor($menuId);
        $item = $state->require($itemId);
        $parentId = $item->parentId();
        $index = $state->indexOf($parentId, $itemId);
        $siblingCount = $state->siblingCount($parentId);

        if ($direction === MenuMoveDirection::UP || $direction === MenuMoveDirection::DOWN) {
            $targetIndex = $direction === MenuMoveDirection::UP ? $index - 1 : $index + 1;
            if ($targetIndex < 0 || $targetIndex >= $siblingCount) {
                throw new ValidationException(['direction' => MenuLang::ERROR_INVALID_MOVE->value]);
            }
            $this->moveItem($menuId, $itemId, $parentId, $targetIndex);

            return;
        }

        if ($direction === MenuMoveDirection::IN) {
            $prevSibling = $index > 0 ? $state->siblingAt($parentId, $index - 1) : null;
            if ($prevSibling === null || $prevSibling->id() === null) {
                throw new ValidationException(['direction' => MenuLang::ERROR_INVALID_MOVE->value]);
            }
            $prevId = $prevSibling->id();
            $this->moveItem($menuId, $itemId, $prevId, $state->siblingCount($prevId));

            return;
        }

        $parent = $parentId !== null ? $state->find($parentId) : null;
        if ($parentId === null || $parent === null) {
            throw new ValidationException(['direction' => MenuLang::ERROR_INVALID_MOVE->value]);
        }
        $grandParentId = $parent->parentId();
        $this->moveItem($menuId, $itemId, $grandParentId, $state->indexOf($grandParentId, $parentId) + 1);
    }

    public function deleteSubtree(int $menuId, int $itemId): void
    {
        $this->menus->transaction(function () use ($menuId, $itemId): void {
            $state = $this->stateFor($menuId);
            $item = $state->require($itemId);
            $parentId = $item->parentId();
            $toDelete = array_merge([$itemId], $state->descendantIdsOf($itemId));
            $this->translations->deleteByItemIds($toDelete);
            foreach ($toDelete as $id) {
                if (is_int($id)) {
                    $target = $state->find($id);
                    if ($target !== null) {
                        $this->items->delete($target);
                    }
                    $state->remove($id);
                }
            }
            $this->items->reindexSiblings($state->siblingsOf($parentId), $parentId);
        });
    }

    private function stateFor(int $menuId): MenuTreeState
    {
        return new MenuTreeState($this->items->findByMenuId($menuId));
    }

    private function assertValidSlug(string $slug, ?int $excludeId): void
    {
        if (preg_match(self::SLUG_PATTERN, $slug) !== 1) {
            throw new ValidationException(['slug' => MenuLang::ERROR_INVALID_SLUG->value]);
        }
        if ($this->menus->existsBySlug($slug, $excludeId)) {
            throw new ValidationException(['slug' => MenuLang::ERROR_DUPLICATE_SLUG->value]);
        }
    }

    private function requireMenu(int $menuId): Menu
    {
        return $this->menus->findById($menuId)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['menu' => MenuLang::ERROR_NOT_FOUND->value]);
    }

    private function requireMenuItem(int $menuId, int $itemId): MenuItem
    {
        $item = $this->items->findById($itemId);
        if ($item === null || $item->menuId() !== $menuId) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['item_id' => MenuLang::ERROR_NOT_FOUND->value]);
        }

        return $item;
    }

    private function saveLabels(int $itemId, array $labels): void
    {
        $fallback = '';
        foreach ($labels as $locale => $label) {
            if (is_string($locale) && \App\Enums\Locale::tryFrom($locale) !== null && is_string($label) && trim($label) !== '') {
                $fallback = mb_substr(trim($label), 0, 120);
                break;
            }
        }
        foreach (\App\Enums\Locale::cases() as $locCase) {
            $raw = $labels[$locCase->value] ?? '';
            $clean = is_string($raw) && trim($raw) !== '' ? mb_substr(trim($raw), 0, 120) : $fallback;
            if ($clean !== '') {
                $this->translations->upsert($itemId, $locCase->value, $clean);
            }
        }
    }
}
