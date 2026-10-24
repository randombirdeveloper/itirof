<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Pagebuilder\Entities\LayoutVersion;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;

final class LayoutVersionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return LayoutVersion::class;
    }

    public function findById(int $id): ?LayoutVersion
    {
        $entity = $this->query()->find($id);

        return $entity instanceof LayoutVersion ? $entity : null;
    }

    public function findForLayout(int $layoutId, int $versionId): ?LayoutVersion
    {
        $entity = $this->query()
            ->where(PagebuilderColumn::ID, $versionId)
            ->where(PagebuilderColumn::LAYOUT_ID, $layoutId)
            ->first();

        return $entity instanceof LayoutVersion ? $entity : null;
    }

    public function findByLayoutOrdered(int $layoutId): EntityCollection
    {
        return $this->query()
            ->where(PagebuilderColumn::LAYOUT_ID, $layoutId)
            ->orderBy(PagebuilderColumn::VERSION_NO, SortDirection::DESC)
            ->findAll();
    }

    public function nextVersionNumber(int $layoutId): int
    {
        $latest = $this->query()
            ->where(PagebuilderColumn::LAYOUT_ID, $layoutId)
            ->orderBy(PagebuilderColumn::VERSION_NO, SortDirection::DESC)
            ->first();

        if ($latest instanceof LayoutVersion) {
            return $latest->versionNo() + 1;
        }

        return 1;
    }

    public function save(LayoutVersion $version): LayoutVersion
    {
        return $version->save();
    }
}
