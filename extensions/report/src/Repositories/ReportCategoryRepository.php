<?php

declare(strict_types=1);

namespace Extensions\Report\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Report\Entities\ReportCategory;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportRelation;

final class ReportCategoryRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ReportCategory::class;
    }

    public function findById(int $id): ?ReportCategory
    {
        $entity = $this->query()->with([ReportRelation::TRANSLATIONS])->find($id);

        return $entity instanceof ReportCategory ? $entity : null;
    }

    public function findBySlug(string $slug): ?ReportCategory
    {
        $entity = $this->query()
            ->where(ReportColumn::SLUG, $slug)
            ->with([ReportRelation::TRANSLATIONS])
            ->first();

        return $entity instanceof ReportCategory ? $entity : null;
    }

    public function findActiveWithTranslations(): EntityCollection
    {
        return $this->query()
            ->where(ReportColumn::IS_ACTIVE, 1)
            ->orderBy(ReportColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(ReportColumn::ID, SortDirection::ASC)
            ->with([ReportRelation::TRANSLATIONS])
            ->findAll();
    }

    public function findAllWithTranslations(): EntityCollection
    {
        return $this->query()
            ->orderBy(ReportColumn::SORT_ORDER, SortDirection::ASC)
            ->orderBy(ReportColumn::ID, SortDirection::ASC)
            ->with([ReportRelation::TRANSLATIONS])
            ->findAll();
    }

    public function save(ReportCategory $category): ReportCategory
    {
        return $category->save();
    }

    public function deleteById(int $id): void
    {
        $this->query()->where(ReportColumn::ID, $id)->delete();
    }
}
