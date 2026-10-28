<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\EntityCollection;
use App\Entities\FailedJob;
use App\Enums\FailedJobColumn;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;

final class FailedJobRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FailedJob::class;
    }

    public function save(FailedJob $job): FailedJob
    {
        return $job->save();
    }

    public function findByJobId(string $jobId): ?FailedJob
    {
        $entity = $this->query()
            ->where(FailedJobColumn::JOB_ID, $jobId)
            ->first();

        return $entity instanceof FailedJob ? $entity : null;
    }

    public function listRecent(int $limit = 50): EntityCollection
    {
        return $this->query()
            ->orderBy(FailedJobColumn::ID, SortDirection::DESC)
            ->limit(max(1, min(200, $limit)))
            ->findAll();
    }

    public function deleteByJobId(string $jobId): int
    {
        return $this->query()
            ->where(FailedJobColumn::JOB_ID, $jobId)
            ->forceDelete();
    }

    public function pruneBefore(string $thresholdAtom): int
    {
        return $this->query()
            ->where(FailedJobColumn::FAILED_AT, $thresholdAtom, SqlOperator::LTE)
            ->forceDelete();
    }
}
