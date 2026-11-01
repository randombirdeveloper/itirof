<?php

declare(strict_types=1);

namespace Extensions\Report\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Report\Entities\ReportEntry;
use Extensions\Report\Enums\ReportColumn;

final class ReportEntryRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ReportEntry::class;
    }

    public function findByCaseAndReporter(int $caseId, string $reporterHash): ?ReportEntry
    {
        $entity = $this->query()
            ->where(ReportColumn::CASE_ID, $caseId)
            ->where(ReportColumn::REPORTER_HASH, $reporterHash)
            ->first();

        return $entity instanceof ReportEntry ? $entity : null;
    }

    public function save(ReportEntry $entry): ReportEntry
    {
        return $entry->save();
    }

    public function deleteByCaseId(int $caseId): int
    {
        return $this->query()->where(ReportColumn::CASE_ID, $caseId)->delete();
    }
}
