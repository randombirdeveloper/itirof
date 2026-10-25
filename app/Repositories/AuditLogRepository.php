<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\AuditLogRepositoryInterface;
use App\Entities\AuditLog;
use App\Entities\EntityCollection;
use App\Enums\AuditLogColumn;
use App\Enums\SortDirection;

final class AuditLogRepository extends BaseRepository implements AuditLogRepositoryInterface
{
    protected function entityClass(): string
    {
        return AuditLog::class;
    }

    public function save(AuditLog $log): AuditLog
    {
        return $log->save();
    }

    public function findRecent(int $limit = 20): EntityCollection
    {
        return $this->query()
            ->orderBy(AuditLogColumn::ID, SortDirection::DESC)
            ->limit($limit)
            ->findAll();
    }
}
