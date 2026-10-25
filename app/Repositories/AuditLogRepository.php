<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\AuditLogRepositoryInterface;
use App\Entities\AuditLog;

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
}
