<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\AuditLog;

interface AuditLogRepositoryInterface
{
    public function save(AuditLog $log): AuditLog;
}
