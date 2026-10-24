<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Pagebuilder\Entities\Layout;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;

final class LayoutRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Layout::class;
    }

    public function findById(int $id): ?Layout
    {
        $entity = $this->query()->find($id);

        return $entity instanceof Layout ? $entity : null;
    }

    public function findBySlot(string $slot): ?Layout
    {
        $entity = $this->query()->where(PagebuilderColumn::SLOT, $slot)->first();

        return $entity instanceof Layout ? $entity : null;
    }

    public function existsBySlot(string $slot, ?int $excludeId = null): bool
    {
        $found = $this->findBySlot($slot);
        if ($found === null) {
            return false;
        }

        return $excludeId === null || $found->id() !== $excludeId;
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()->orderBy(PagebuilderColumn::SLOT, SortDirection::ASC)->findAll();
    }

    public function save(Layout $layout): Layout
    {
        return $layout->save();
    }

    public function delete(Layout $layout): bool
    {
        return $layout->delete();
    }
}
