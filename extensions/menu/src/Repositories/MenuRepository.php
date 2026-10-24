<?php

declare(strict_types=1);

namespace Extensions\Menu\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Enums\MenuColumn;

final class MenuRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Menu::class;
    }

    public function findById(int $id): ?Menu
    {
        $entity = $this->query()->find($id);

        return $entity instanceof Menu ? $entity : null;
    }

    public function findBySlug(string $slug): ?Menu
    {
        $entity = $this->query()->where(MenuColumn::SLUG, $slug)->first();

        return $entity instanceof Menu ? $entity : null;
    }

    public function existsBySlug(string $slug, ?int $excludeId = null): bool
    {
        $found = $this->findBySlug($slug);
        if ($found === null) {
            return false;
        }

        return $excludeId === null || $found->id() !== $excludeId;
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()->orderBy(MenuColumn::SLUG, SortDirection::ASC)->findAll();
    }

    public function save(Menu $menu): Menu
    {
        return $menu->save();
    }

    public function delete(Menu $menu): bool
    {
        return $menu->delete();
    }
}
