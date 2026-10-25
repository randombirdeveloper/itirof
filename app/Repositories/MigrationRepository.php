<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\MigrationRecord;
use App\Enums\MigrationColumn;
use App\Enums\SortDirection;

final class MigrationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MigrationRecord::class;
    }

    public function record(string $migration, string $ranAt): MigrationRecord
    {
        return (new MigrationRecord([
            MigrationColumn::MIGRATION->value => $migration,
            MigrationColumn::RAN_AT->value => $ranAt,
        ]))->save();
    }

    public function deleteByName(string $migration): int
    {
        return $this->query()
            ->where(MigrationColumn::MIGRATION, $migration)
            ->forceDelete();
    }

    public function getRanNamesOrdered(): array
    {
        $records = $this->query()
            ->orderBy(MigrationColumn::ID, SortDirection::ASC)
            ->findAll();

        $names = [];
        foreach ($records as $record) {
            if ($record instanceof MigrationRecord && $record->migration() !== '') {
                $names[] = $record->migration();
            }
        }

        return $names;
    }
}
