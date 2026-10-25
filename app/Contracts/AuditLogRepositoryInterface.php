<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\AuditLog;
use App\Entities\EntityCollection;

interface AuditLogRepositoryInterface
{
    public function save(AuditLog $log): AuditLog;

    public function findRecent(int $limit = 20): EntityCollection;

    public function count(): int;
}
