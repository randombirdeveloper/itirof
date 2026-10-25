<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\AuditLogColumn;
use App\Enums\LangKey;
use App\Enums\TableName;
use App\Enums\UserColumn;
use App\Exceptions\DatabaseException;

#[Table(TableName::AUDIT_LOGS)]
#[Fillable(
    AuditLogColumn::USER_ID,
    AuditLogColumn::EVENT,
    AuditLogColumn::CONTEXT_JSON,
    AuditLogColumn::IP_ADDRESS,
)]
#[Hidden(AuditLogColumn::IP_ADDRESS)]
final class AuditLog extends BaseEntity
{
    public function user(): Relation
    {
        return $this->belongsTo(User::class, AuditLogColumn::USER_ID, UserColumn::ID);
    }

    public function delete(): bool
    {
        throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
    }

    public function forceDelete(): bool
    {
        throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
    }
}
