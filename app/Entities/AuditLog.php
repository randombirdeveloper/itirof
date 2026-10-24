<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Table;
use App\Enums\PivotColumn;
use App\Enums\TableName;
use App\Enums\UserColumn;

#[Table(TableName::AUDIT_LOGS)]
#[Fillable(PivotColumn::USER_ID, 'event', 'context_json', 'ip_address')]
final class AuditLog extends BaseEntity
{
    public function user(): Relation
    {
        return $this->belongsTo(User::class, PivotColumn::USER_ID, UserColumn::ID);
    }
}
