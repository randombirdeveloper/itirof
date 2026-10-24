<?php

declare(strict_types=1);

namespace Extensions\Menu\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuRelation;

final class MenuItemRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MenuItem::class;
    }

    public function findById(int $id): ?MenuItem
    {
        $entity = $this->query()->find($id);

        return $entity instanceof MenuItem ? $entity : null;
    }

    public function findByMenuId(int $menuId): EntityCollection
    {
        return $this->query()
            ->where(MenuColumn::MENU_ID, $menuId)
            ->orderBy(MenuColumn::POSITION, SortDirection::ASC)
            ->findAll();
    }

    public function findByMenuIdWithTranslations(int $menuId): EntityCollection
    {
        return $this->query()
            ->where(MenuColumn::MENU_ID, $menuId)
            ->orderBy(MenuColumn::POSITION, SortDirection::ASC)
            ->with([MenuRelation::TRANSLATIONS])
            ->findAll();
    }

    public function reindexSiblings(array $siblings, ?int $parentId): void
    {
        foreach (array_values($siblings) as $pos => $sibling) {
            if ($sibling instanceof MenuItem && ($sibling->parentId() !== $parentId || $sibling->position() !== $pos)) {
                $sibling->update([
                    MenuColumn::PARENT_ID->value => $parentId,
                    MenuColumn::POSITION->value => $pos,
                ]);
            }
        }
    }

    public function save(MenuItem $item): MenuItem
    {
        return $item->save();
    }

    public function delete(MenuItem $item): bool
    {
        return $item->delete();
    }
}
