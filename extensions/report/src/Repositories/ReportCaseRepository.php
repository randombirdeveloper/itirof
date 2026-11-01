<?php

declare(strict_types=1);

namespace Extensions\Report\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Report\Entities\ReportCase;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportRelation;

final class ReportCaseRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ReportCase::class;
    }

    public function findById(int $id): ?ReportCase
    {
        $entity = $this->query()->with([ReportRelation::ENTRIES])->find($id);

        return $entity instanceof ReportCase ? $entity : null;
    }

    public function findByTarget(string $targetType, int $targetId): ?ReportCase
    {
        $entity = $this->query()
            ->where(ReportColumn::TARGET_TYPE, $targetType)
            ->where(ReportColumn::TARGET_ID, $targetId)
            ->with([ReportRelation::ENTRIES])
            ->first();

        return $entity instanceof ReportCase ? $entity : null;
    }

    public function findAllOrdered(int $limit = 60): EntityCollection
    {
        return $this->query()
            ->orderBy(ReportColumn::MAX_SEVERITY, SortDirection::DESC)
            ->orderBy(ReportColumn::REPORT_COUNT, SortDirection::DESC)
            ->orderBy(ReportColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->with([ReportRelation::ENTRIES])
            ->findAll();
    }

    public function save(ReportCase $case): ReportCase
    {
        return $case->save();
    }

    public function deleteById(int $id): bool
    {
        return $this->query()->where(ReportColumn::ID, $id)->delete() > 0;
    }
}
